<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceExcuse;
use App\Modules\Examinations\Enums\ExamParticipationStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamParticipation;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Syncs expected `exam_participations` from active `student_enrollments` in the exam's
 * `targetClasses` and manages exam-day participation statuses & attendance-excuse linking.
 */
final class ExamParticipationSyncService
{
    public function syncForExam(Exam $exam, ?User $actor = null): int
    {
        $targetClassIds = $exam->targetClasses()
            ->pluck('school_classes.id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $enrollments = StudentEnrollment::query()
            ->where('academic_year_id', $exam->academic_year_id)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->when($targetClassIds !== [], static fn ($q) => $q->whereIn('school_class_id', $targetClassIds))
            ->when($targetClassIds === [], static fn ($q) => $q->where('grade_level_id', $exam->grade_level_id)->where('branch_id', $exam->branch_id))
            ->get(['id', 'student_id']);

        $existingStudentIds = ExamParticipation::query()
            ->where('exam_id', $exam->id)
            ->pluck('student_id')
            ->map(static fn ($id): int => (int) $id)
            ->flip()
            ->all();

        $created = 0;
        $now = Carbon::now();

        foreach ($enrollments as $enrollment) {
            if (isset($existingStudentIds[$enrollment->student_id])) {
                continue;
            }

            ExamParticipation::query()->create([
                'exam_id' => $exam->id,
                'student_id' => $enrollment->student_id,
                'student_enrollment_id' => $enrollment->id,
                'status' => ExamParticipationStatus::Expected,
                'recorded_by' => $actor?->id,
                'recorded_at' => $now,
            ]);
            $existingStudentIds[$enrollment->student_id] = true;
            $created++;
        }

        // Also ensure any student who has a seat allocation has a participation row
        $allocatedStudentIds = $exam->seatAllocations()
            ->pluck('student_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        foreach ($allocatedStudentIds as $studentId) {
            if (isset($existingStudentIds[$studentId])) {
                continue;
            }

            $enrollmentId = StudentEnrollment::query()
                ->where('student_id', $studentId)
                ->where('academic_year_id', $exam->academic_year_id)
                ->value('id');

            ExamParticipation::query()->create([
                'exam_id' => $exam->id,
                'student_id' => $studentId,
                'student_enrollment_id' => $enrollmentId !== null ? (int) $enrollmentId : null,
                'status' => ExamParticipationStatus::Expected,
                'recorded_by' => $actor?->id,
                'recorded_at' => $now,
            ]);
            $existingStudentIds[$studentId] = true;
            $created++;
        }

        return $created;
    }

    public function updateStatus(
        ExamParticipation $participation,
        ExamParticipationStatus $status,
        ?User $actor = null,
        ?string $reason = null,
        ?int $attendanceExcuseId = null,
    ): ExamParticipation {
        if ($attendanceExcuseId !== null) {
            $excuse = AttendanceExcuse::query()->find($attendanceExcuseId);
            if ($excuse === null || $excuse->student_id !== $participation->student_id) {
                throw ValidationException::withMessages([
                    'attendance_excuse_id' => 'Selected attendance excuse does not belong to this student.',
                ]);
            }
        }

        $participation->status = $status;
        $participation->reason = $reason;
        $participation->attendance_excuse_id = $status === ExamParticipationStatus::AbsentExcused
            ? $attendanceExcuseId
            : null;
        $participation->recorded_by = $actor?->id;
        $participation->recorded_at = Carbon::now();
        $participation->save();

        return $participation->refresh();
    }

    /**
     * @param  list<array{student_id: int, status: string, reason?: string|null, attendance_excuse_id?: int|null}>  $entries
     */
    public function bulkMarkAttendance(Exam $exam, array $entries, ?User $actor = null): int
    {
        $updated = 0;

        DB::transaction(function () use ($exam, $entries, $actor, &$updated): void {
            foreach ($entries as $entry) {
                $status = ExamParticipationStatus::from($entry['status']);
                $participation = ExamParticipation::query()->firstOrCreate(
                    [
                        'exam_id' => $exam->id,
                        'student_id' => (int) $entry['student_id'],
                    ],
                    [
                        'status' => ExamParticipationStatus::Expected,
                    ],
                );

                $this->updateStatus(
                    $participation,
                    $status,
                    $actor,
                    $entry['reason'] ?? null,
                    isset($entry['attendance_excuse_id']) ? (int) $entry['attendance_excuse_id'] : null,
                );
                $updated++;
            }
        });

        return $updated;
    }
}
