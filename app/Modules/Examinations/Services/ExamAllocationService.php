<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamCommittee;
use App\Modules\Examinations\Models\ExamCommitteeRoom;
use App\Modules\Examinations\Models\ExamInvigilatorAssignment;
use App\Modules\Examinations\Models\ExamParticipation;
use App\Modules\Examinations\Models\ExamSeatAllocation;
use App\Modules\Examinations\Models\ExamSeatAllocationEvent;
use App\Modules\Students\Models\Student;
use App\Support\Exports\XlsxExporter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Manages ExamCommittees, ExamCommitteeRooms (enforcing exam_capacity <= classroom.capacity),
 * auto/manual seat allocation, audited reallocation, invigilator assignment/replacement,
 * XLSX export, and CSV/XLSX seat import.
 */
final class ExamAllocationService
{
    public function __construct(
        private readonly ExamParticipationSyncService $participationSync,
        private readonly ExamConflictValidationService $conflictValidator,
        private readonly ExamNotificationService $notificationService,
        private readonly ExamSpreadsheetReader $spreadsheetReader,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCommittee(array $data): ExamCommittee
    {
        return ExamCommittee::query()->create($data);
    }

    public function addCommitteeRoom(ExamCommittee $committee, Classroom $classroom, int $examCapacity): ExamCommitteeRoom
    {
        if ($examCapacity < 1 || $examCapacity > $classroom->capacity) {
            throw ValidationException::withMessages([
                'exam_capacity' => sprintf(
                    'Exam capacity (%d) must be between 1 and classroom physical capacity (%d).',
                    $examCapacity,
                    $classroom->capacity,
                ),
            ]);
        }

        return ExamCommitteeRoom::query()->updateOrCreate(
            [
                'exam_committee_id' => $committee->id,
                'classroom_id' => $classroom->id,
            ],
            [
                'exam_capacity' => $examCapacity,
            ],
        );
    }

    /**
     * Automatically allocates unallocated students in an exam across the selected committees' rooms
     * respecting room `exam_capacity`, generating unique `seat_number` values distinct from `student_number`.
     *
     * @param  list<int>  $committeeIds
     * @return array{allocated: int, remaining_unallocated: int}
     */
    public function autoAllocateSeats(Exam $exam, array $committeeIds, ?User $actor = null, string $seatPrefix = 'EX'): array
    {
        $this->participationSync->syncForExam($exam, $actor);

        $rooms = ExamCommitteeRoom::query()
            ->with(['committee', 'classroom'])
            ->whereIn('exam_committee_id', $committeeIds)
            ->orderBy('exam_committee_id')
            ->orderBy('id')
            ->get();

        if ($rooms->isEmpty()) {
            throw ValidationException::withMessages([
                'committee_ids' => 'Selected committees have no rooms configured.',
            ]);
        }

        $existingAllocatedStudentIds = ExamSeatAllocation::query()
            ->where('exam_id', $exam->id)
            ->pluck('student_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $participations = ExamParticipation::query()
            ->with(['student', 'studentEnrollment'])
            ->where('exam_id', $exam->id)
            ->whereNotIn('student_id', $existingAllocatedStudentIds)
            ->whereNotIn('status', ['withdrawn', 'cancelled'])
            ->orderBy('student_enrollment_id')
            ->orderBy('student_id')
            ->get();

        $usedSeatNumbers = ExamSeatAllocation::query()
            ->where('exam_id', $exam->id)
            ->pluck('seat_number')
            ->flip()
            ->all();

        $occupiedCounts = ExamSeatAllocation::query()
            ->where('exam_id', $exam->id)
            ->selectRaw('exam_committee_id, classroom_id, COUNT(*) as cnt')
            ->groupBy('exam_committee_id', 'classroom_id')
            ->get()
            ->mapWithKeys(static fn (ExamSeatAllocation $row): array => [
                $row->exam_committee_id.':'.$row->classroom_id => (int) ($row->getAttribute('cnt') ?? 0),
            ])
            ->all();

        $allocated = 0;
        $seq = count($usedSeatNumbers) + 1;
        $createdAllocations = [];

        DB::transaction(function () use (
            $exam,
            $rooms,
            $participations,
            &$usedSeatNumbers,
            &$occupiedCounts,
            &$allocated,
            &$seq,
            &$createdAllocations,
            $actor,
            $seatPrefix,
        ): void {
            $roomIndex = 0;
            $roomCount = $rooms->count();

            foreach ($participations as $participation) {
                $student = $participation->student;
                if ($student === null) {
                    continue;
                }

                // Advance to a room with remaining exam_capacity
                while ($roomIndex < $roomCount) {
                    $room = $rooms[$roomIndex];
                    $key = $room->exam_committee_id.':'.$room->classroom_id;
                    $used = $occupiedCounts[$key] ?? 0;
                    if ($used < $room->exam_capacity) {
                        break;
                    }
                    $roomIndex++;
                }

                if ($roomIndex >= $roomCount) {
                    break;
                }

                $room = $rooms[$roomIndex];
                $key = $room->exam_committee_id.':'.$room->classroom_id;

                do {
                    $candidateSeat = sprintf('%s-%d-%04d', strtoupper(trim($seatPrefix) ?: 'EX'), $exam->id, $seq);
                    $seq++;
                } while (
                    isset($usedSeatNumbers[$candidateSeat])
                    || ($student->student_number !== null && strcasecmp($candidateSeat, $student->student_number) === 0)
                );

                $allocation = ExamSeatAllocation::query()->create([
                    'exam_id' => $exam->id,
                    'exam_committee_id' => $room->exam_committee_id,
                    'classroom_id' => $room->classroom_id,
                    'student_id' => $student->id,
                    'seat_number' => $candidateSeat,
                    'allocated_by' => $actor?->id,
                ]);

                ExamSeatAllocationEvent::query()->create([
                    'exam_seat_allocation_id' => $allocation->id,
                    'exam_id' => $exam->id,
                    'student_id' => $student->id,
                    'event_type' => 'allocated',
                    'to_committee_id' => $room->exam_committee_id,
                    'to_classroom_id' => $room->classroom_id,
                    'to_seat_number' => $candidateSeat,
                    'reason' => 'Automatic seat allocation',
                    'actor_id' => $actor?->id,
                ]);

                $usedSeatNumbers[$candidateSeat] = true;
                $occupiedCounts[$key] = ($occupiedCounts[$key] ?? 0) + 1;
                $allocated++;
                $createdAllocations[] = $allocation;
            }
        });

        foreach ($createdAllocations as $allocation) {
            $this->notificationService->notifySeatAssigned($allocation);
        }

        return [
            'allocated' => $allocated,
            'remaining_unallocated' => max(0, $participations->count() - $allocated),
        ];
    }

    public function manualAllocateSeat(
        Exam $exam,
        int $studentId,
        int $committeeId,
        int $classroomId,
        ?string $seatNumber = null,
        ?User $actor = null,
    ): ExamSeatAllocation {
        $room = ExamCommitteeRoom::query()
            ->where('exam_committee_id', $committeeId)
            ->where('classroom_id', $classroomId)
            ->first();

        if ($room === null) {
            throw ValidationException::withMessages([
                'classroom_id' => 'Selected classroom is not assigned to this exam committee.',
            ]);
        }

        $currentCount = ExamSeatAllocation::query()
            ->where('exam_id', $exam->id)
            ->where('exam_committee_id', $committeeId)
            ->where('classroom_id', $classroomId)
            ->where('student_id', '!=', $studentId)
            ->count();

        if ($currentCount >= $room->exam_capacity) {
            throw ValidationException::withMessages([
                'classroom_id' => sprintf('Room exam capacity (%d) is full.', $room->exam_capacity),
            ]);
        }

        $student = Student::query()->findOrFail($studentId);

        $resolvedSeat = trim((string) $seatNumber);
        if ($resolvedSeat === '') {
            $nextSeq = ExamSeatAllocation::query()->where('exam_id', $exam->id)->count() + 1;
            $resolvedSeat = sprintf('EX-%d-%04d', $exam->id, $nextSeq);
            while (ExamSeatAllocation::query()->where('exam_id', $exam->id)->where('seat_number', $resolvedSeat)->exists()) {
                $nextSeq++;
                $resolvedSeat = sprintf('EX-%d-%04d', $exam->id, $nextSeq);
            }
        }

        if ($student->student_number !== null && strcasecmp($resolvedSeat, $student->student_number) === 0) {
            throw ValidationException::withMessages([
                'seat_number' => 'Exam seat number must be distinct from the student number.',
            ]);
        }

        $seatTaken = ExamSeatAllocation::query()
            ->where('exam_id', $exam->id)
            ->where('seat_number', $resolvedSeat)
            ->where('student_id', '!=', $studentId)
            ->exists();

        if ($seatTaken) {
            throw ValidationException::withMessages([
                'seat_number' => "Seat number {$resolvedSeat} is already assigned in this exam.",
            ]);
        }

        $allocation = DB::transaction(function () use ($exam, $studentId, $committeeId, $classroomId, $resolvedSeat, $actor): ExamSeatAllocation {
            $existing = ExamSeatAllocation::query()
                ->where('exam_id', $exam->id)
                ->where('student_id', $studentId)
                ->first();

            if ($existing !== null) {
                $fromCommittee = $existing->exam_committee_id;
                $fromRoom = $existing->classroom_id;
                $fromSeat = $existing->seat_number;

                $existing->update([
                    'exam_committee_id' => $committeeId,
                    'classroom_id' => $classroomId,
                    'seat_number' => $resolvedSeat,
                    'allocated_by' => $actor?->id,
                ]);

                ExamSeatAllocationEvent::query()->create([
                    'exam_seat_allocation_id' => $existing->id,
                    'exam_id' => $exam->id,
                    'student_id' => $studentId,
                    'event_type' => 'reallocated',
                    'from_committee_id' => $fromCommittee,
                    'to_committee_id' => $committeeId,
                    'from_classroom_id' => $fromRoom,
                    'to_classroom_id' => $classroomId,
                    'from_seat_number' => $fromSeat,
                    'to_seat_number' => $resolvedSeat,
                    'reason' => 'Manual seat reallocation',
                    'actor_id' => $actor?->id,
                ]);

                return $existing->refresh();
            }

            $created = ExamSeatAllocation::query()->create([
                'exam_id' => $exam->id,
                'exam_committee_id' => $committeeId,
                'classroom_id' => $classroomId,
                'student_id' => $studentId,
                'seat_number' => $resolvedSeat,
                'allocated_by' => $actor?->id,
            ]);

            ExamSeatAllocationEvent::query()->create([
                'exam_seat_allocation_id' => $created->id,
                'exam_id' => $exam->id,
                'student_id' => $studentId,
                'event_type' => 'allocated',
                'to_committee_id' => $committeeId,
                'to_classroom_id' => $classroomId,
                'to_seat_number' => $resolvedSeat,
                'reason' => 'Manual seat allocation',
                'actor_id' => $actor?->id,
            ]);

            return $created;
        });

        $this->participationSync->syncForExam($exam, $actor);
        $this->notificationService->notifySeatAssigned($allocation);

        return $allocation;
    }

    public function reallocateSeat(
        ExamSeatAllocation $allocation,
        int $toCommitteeId,
        int $toClassroomId,
        ?string $toSeatNumber,
        string $reason,
        ?User $actor = null,
    ): ExamSeatAllocation {
        $exam = $allocation->exam()->firstOrFail();

        $room = ExamCommitteeRoom::query()
            ->where('exam_committee_id', $toCommitteeId)
            ->where('classroom_id', $toClassroomId)
            ->first();

        if ($room === null) {
            throw ValidationException::withMessages([
                'classroom_id' => 'Target classroom is not assigned to the selected committee.',
            ]);
        }

        $currentCount = ExamSeatAllocation::query()
            ->where('exam_id', $exam->id)
            ->where('exam_committee_id', $toCommitteeId)
            ->where('classroom_id', $toClassroomId)
            ->where('id', '!=', $allocation->id)
            ->count();

        if ($currentCount >= $room->exam_capacity) {
            throw ValidationException::withMessages([
                'classroom_id' => sprintf('Target room exam capacity (%d) is full.', $room->exam_capacity),
            ]);
        }

        $student = $allocation->student()->firstOrFail();
        $resolvedSeat = trim((string) $toSeatNumber) !== '' ? trim((string) $toSeatNumber) : $allocation->seat_number;

        if ($student->student_number !== null && strcasecmp($resolvedSeat, $student->student_number) === 0) {
            throw ValidationException::withMessages([
                'seat_number' => 'Exam seat number must be distinct from the student number.',
            ]);
        }

        $seatTaken = ExamSeatAllocation::query()
            ->where('exam_id', $exam->id)
            ->where('seat_number', $resolvedSeat)
            ->where('id', '!=', $allocation->id)
            ->exists();

        if ($seatTaken) {
            throw ValidationException::withMessages([
                'seat_number' => "Seat number {$resolvedSeat} is already assigned in this exam.",
            ]);
        }

        $updated = DB::transaction(function () use ($allocation, $toCommitteeId, $toClassroomId, $resolvedSeat, $reason, $actor): ExamSeatAllocation {
            $fromCommittee = $allocation->exam_committee_id;
            $fromClassroom = $allocation->classroom_id;
            $fromSeat = $allocation->seat_number;

            $allocation->update([
                'exam_committee_id' => $toCommitteeId,
                'classroom_id' => $toClassroomId,
                'seat_number' => $resolvedSeat,
                'allocated_by' => $actor?->id,
            ]);

            ExamSeatAllocationEvent::query()->create([
                'exam_seat_allocation_id' => $allocation->id,
                'exam_id' => $allocation->exam_id,
                'student_id' => $allocation->student_id,
                'event_type' => 'reallocated',
                'from_committee_id' => $fromCommittee,
                'to_committee_id' => $toCommitteeId,
                'from_classroom_id' => $fromClassroom,
                'to_classroom_id' => $toClassroomId,
                'from_seat_number' => $fromSeat,
                'to_seat_number' => $resolvedSeat,
                'reason' => $reason,
                'actor_id' => $actor?->id,
            ]);

            return $allocation->refresh();
        });

        $this->notificationService->notifySeatAssigned($updated);

        return $updated;
    }

    public function assignInvigilator(Exam $exam, int $committeeId, int $staffProfileId, string $role = 'primary'): ExamInvigilatorAssignment
    {
        $conflicts = $this->conflictValidator->checkSingleInvigilator($exam, $staffProfileId);
        if ($conflicts !== []) {
            throw ValidationException::withMessages([
                'staff_profile_id' => $conflicts[0]['message_en'],
            ]);
        }

        return ExamInvigilatorAssignment::query()->updateOrCreate(
            [
                'exam_id' => $exam->id,
                'exam_committee_id' => $committeeId,
                'staff_profile_id' => $staffProfileId,
            ],
            [
                'role' => $role,
            ],
        );
    }

    public function replaceInvigilator(
        ExamInvigilatorAssignment $assignment,
        int $replacementStaffId,
        string $reason,
    ): ExamInvigilatorAssignment {
        $exam = $assignment->exam()->firstOrFail();
        $conflicts = $this->conflictValidator->checkSingleInvigilator($exam, $replacementStaffId);
        if ($conflicts !== []) {
            throw ValidationException::withMessages([
                'replaced_by_staff_id' => $conflicts[0]['message_en'],
            ]);
        }

        $assignment->update([
            'replaced_by_staff_id' => $replacementStaffId,
            'replacement_reason' => $reason,
        ]);

        return $assignment->refresh();
    }

    public function exportSeatsXlsx(Exam $exam): BinaryFileResponse
    {
        $allocations = ExamSeatAllocation::query()
            ->with(['student', 'committee', 'classroom'])
            ->where('exam_id', $exam->id)
            ->orderBy('exam_committee_id')
            ->orderBy('classroom_id')
            ->orderBy('seat_number')
            ->get();

        $headers = [
            'seat_number',
            'student_number',
            'student_name_en',
            'student_name_ar',
            'committee_code',
            'committee_name',
            'classroom_code',
            'classroom_name',
        ];

        $rows = [];
        foreach ($allocations as $alloc) {
            $s = $alloc->student;
            $rows[] = [
                $alloc->seat_number,
                (string) ($s->student_number ?? ''),
                trim((string) ($s->first_name_en ?? '').' '.(string) ($s->last_name_en ?? '')),
                trim((string) ($s->first_name_ar ?? '').' '.(string) ($s->last_name_ar ?? '')),
                (string) ($alloc->committee->code ?? ''),
                (string) ($alloc->committee->name_en ?? ''),
                (string) ($alloc->classroom->code ?? ''),
                (string) ($alloc->classroom->name ?? ''),
            ];
        }

        return XlsxExporter::download(
            "exam-{$exam->code}-seats.xlsx",
            'Seat Allocations',
            $headers,
            $rows,
        );
    }

    /**
     * Imports validated seat allocations from CSV or XLSX.
     * Expected headers: `student_number` (or `student_id`), `committee_code`, `classroom_code`, `seat_number`.
     *
     * @return array{total_rows: int, imported: int, errors: list<array{row: int, message: string}>}
     */
    public function importSeats(Exam $exam, UploadedFile $file, ?User $actor = null): array
    {
        $rows = $this->spreadsheetReader->read($file);
        $imported = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $rowNum = $index + 2;
            try {
                $student = null;
                if (! empty($row['student_id']) && is_numeric($row['student_id'])) {
                    $student = Student::query()->find((int) $row['student_id']);
                } elseif (! empty($row['student_number'])) {
                    $student = Student::query()->where('student_number', $row['student_number'])->first();
                }

                if ($student === null) {
                    $errors[] = ['row' => $rowNum, 'message' => 'Student not found by student_number or student_id.'];

                    continue;
                }

                $committee = ! empty($row['committee_code'])
                    ? ExamCommittee::query()->where('code', $row['committee_code'])->first()
                    : null;
                if ($committee === null) {
                    $errors[] = ['row' => $rowNum, 'message' => 'Committee not found by committee_code.'];

                    continue;
                }

                $classroom = ! empty($row['classroom_code'])
                    ? Classroom::query()->where('code', $row['classroom_code'])->first()
                    : null;
                if ($classroom === null) {
                    $errors[] = ['row' => $rowNum, 'message' => 'Classroom not found by classroom_code.'];

                    continue;
                }

                $seatNumber = $row['seat_number'] ?? '';
                if ($seatNumber === '') {
                    $errors[] = ['row' => $rowNum, 'message' => 'Missing seat_number.'];

                    continue;
                }

                $this->manualAllocateSeat($exam, $student->id, $committee->id, $classroom->id, $seatNumber, $actor);
                $imported++;
            } catch (ValidationException $e) {
                $firstMsg = collect($e->errors())->flatten()->first();
                $errors[] = ['row' => $rowNum, 'message' => is_string($firstMsg) ? $firstMsg : 'Validation failed.'];
            }
        }

        return [
            'total_rows' => count($rows),
            'imported' => $imported,
            'errors' => $errors,
        ];
    }
}
