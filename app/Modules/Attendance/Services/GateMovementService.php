<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Enums\EarlyDepartureStatus;
use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\EarlyDepartureRequest;
use App\Modules\Attendance\Models\SchoolGateDevice;
use App\Modules\Attendance\Models\StudentGateMovement;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Services\AuthorizationScopeService;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Services\ActiveEnrollmentResolver;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Phase 9 (GA-2, GA-3, GA-4): School Gate Movement ingestion, manual fallback, and daily exceptions report.
 * Strictly separate from lesson attendance (AttendanceSession / AttendanceRecord).
 */
final class GateMovementService
{
    public function __construct(
        private readonly ActiveEnrollmentResolver $enrollmentResolver,
        private readonly AuthorizationScopeService $scopeService,
    ) {}

    /**
     * GA-2: Ingests an idempotent batch of gate events from a registered device.
     * Resolves students ONLY by card/QR identifier (student_number / national_id), never by raw student_id.
     * Rejects students whose active enrollment belongs to a different branch than the device.
     *
     * @param  list<array{card_identifier: string, direction: string, occurred_at: string, idempotency_key: string}>  $events
     * @return array{recorded: int, duplicates: int, rejected: list<array{idempotency_key: string, reason: string}>}
     */
    public function ingestDeviceBatch(SchoolGateDevice $device, array $events): array
    {
        $recorded = 0;
        $duplicates = 0;
        $rejected = [];
        $now = now();

        foreach ($events as $event) {
            $idemKey = trim((string) $event['idempotency_key']);
            $identifier = trim((string) $event['card_identifier']);
            $direction = strtolower(trim((string) $event['direction']));

            // Check idempotency first
            $alreadyExists = StudentGateMovement::query()
                ->where('device_id', $device->id)
                ->where('idempotency_key', $idemKey)
                ->exists();

            if ($alreadyExists) {
                $duplicates++;

                continue;
            }

            // Resolve student by card / QR identifier (student_number or national_id)
            $student = Student::query()
                ->where('student_number', $identifier)
                ->orWhere('national_id', $identifier)
                ->first();

            if ($student === null) {
                $rejected[] = [
                    'idempotency_key' => $idemKey,
                    'reason' => 'student_not_found',
                ];

                continue;
            }

            // Enforce device branch boundary via ActiveEnrollmentResolver
            $enrollment = $this->enrollmentResolver->current($student);
            if ($enrollment === null || (int) $enrollment->branch_id !== (int) $device->branch_id) {
                $rejected[] = [
                    'idempotency_key' => $idemKey,
                    'reason' => 'branch_mismatch',
                ];

                continue;
            }

            StudentGateMovement::query()->create([
                'student_id' => $student->id,
                'branch_id' => $device->branch_id,
                'device_id' => $device->id,
                'direction' => $direction,
                'occurred_at' => Carbon::parse((string) $event['occurred_at']),
                'received_at' => $now,
                'source' => StudentGateMovement::SOURCE_DEVICE,
                'recorded_by' => null,
                'reason' => null,
                'idempotency_key' => $idemKey,
            ]);

            $recorded++;
        }

        $device->forceFill(['last_seen_at' => $now])->save();

        return [
            'recorded' => $recorded,
            'duplicates' => $duplicates,
            'rejected' => $rejected,
        ];
    }

    /**
     * GA-3: Manual gate movement fallback for authorized gate staff (own branch only).
     */
    public function recordManual(
        User $actor,
        int $studentId,
        string $direction,
        string $reason,
        ?CarbonInterface $occurredAt = null,
    ): StudentGateMovement {
        $trimmedReason = trim($reason);
        if (mb_strlen($trimmedReason) < 3) {
            throw ValidationException::withMessages([
                'reason' => __('A clear reason is required for manual gate movement records.'),
            ]);
        }

        $student = Student::query()->findOrFail($studentId);
        $enrollment = $this->enrollmentResolver->current($student);
        if ($enrollment === null) {
            throw ValidationException::withMessages([
                'student_id' => __('Student does not have an active enrollment.'),
            ]);
        }

        $branchId = (int) $enrollment->branch_id;
        if ($this->scopeService->effectiveScope($actor) !== AuthorizationScope::SchoolWide) {
            $allowed = $this->scopeService->assignedBranchIds($actor);
            abort_unless(in_array($branchId, $allowed, true), 403, 'You are not authorized to record gate movements for this branch.');
        }

        return StudentGateMovement::query()->create([
            'student_id' => $student->id,
            'branch_id' => $branchId,
            'device_id' => null,
            'direction' => $direction,
            'occurred_at' => $occurredAt ?? now(),
            'received_at' => now(),
            'source' => StudentGateMovement::SOURCE_MANUAL,
            'recorded_by' => $actor->id,
            'reason' => $trimmedReason,
            'idempotency_key' => null,
        ]);
    }

    /**
     * GA-4: Batched zero-N+1 daily gate exceptions report for a branch and date.
     *
     * @return array{
     *   entered_no_lesson_attendance: list<array{student_id: int, student_number: string, name_en: string, name_ar: string, first_in_at: string}>,
     *   entered_marked_absent: list<array{student_id: int, student_number: string, name_en: string, name_ar: string, first_in_at: string}>,
     *   exited_without_early_departure: list<array{student_id: int, student_number: string, name_en: string, name_ar: string, last_out_at: string}>
     * }
     */
    public function dailyExceptionsReport(int $branchId, string $date): array
    {
        $dayStart = Carbon::parse($date)->startOfDay();
        $dayEnd = Carbon::parse($date)->endOfDay();

        $movements = StudentGateMovement::query()
            ->with('student:id,student_number,first_name,last_name,first_name_en,last_name_en,first_name_ar,last_name_ar')
            ->where('branch_id', $branchId)
            ->whereBetween('occurred_at', [$dayStart, $dayEnd])
            ->orderBy('occurred_at')
            ->get();

        if ($movements->isEmpty()) {
            return [
                'entered_no_lesson_attendance' => [],
                'entered_marked_absent' => [],
                'exited_without_early_departure' => [],
            ];
        }

        $firstInByStudent = [];
        $lastOutByStudent = [];
        $studentsById = [];

        foreach ($movements as $m) {
            $sid = (int) $m->student_id;
            if ($m->student !== null) {
                $studentsById[$sid] = $m->student;
            }
            if ($m->direction === StudentGateMovement::DIRECTION_IN && ! isset($firstInByStudent[$sid])) {
                $firstInByStudent[$sid] = $m->occurred_at->toIso8601String();
            }
            if ($m->direction === StudentGateMovement::DIRECTION_OUT) {
                $lastOutByStudent[$sid] = $m->occurred_at->toIso8601String();
            }
        }

        $enteredIds = array_keys($firstInByStudent);
        $exitedIds = array_keys($lastOutByStudent);

        // Batch 1: Lesson attendance records for entered students on $date
        $attendanceRows = $enteredIds !== []
            ? AttendanceRecord::query()
                ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
                ->whereIn('attendance_records.student_id', $enteredIds)
                ->whereDate('attendance_sessions.session_date', $date)
                ->get(['attendance_records.student_id', 'attendance_records.recorded_status'])
            : collect();

        $hasAnyAttendance = [];
        $markedAbsent = [];
        foreach ($attendanceRows as $row) {
            $sid = (int) $row->student_id;
            $hasAnyAttendance[$sid] = true;
            $stVal = $row->recorded_status instanceof RecordedStatus ? $row->recorded_status->value : (string) $row->recorded_status;
            if ($stVal === RecordedStatus::Absent->value) {
                $markedAbsent[$sid] = true;
            }
        }

        // Batch 2: Approved early departure requests for exited students on $date
        $approvedEarlyExitIds = $exitedIds !== []
            ? DB::table('early_departure_requests')
                ->whereIn('student_id', $exitedIds)
                ->whereDate('request_date', $date)
                ->whereIn('status', [
                    EarlyDepartureStatus::Approved->value,
                    EarlyDepartureStatus::Completed->value,
                ])
                ->pluck('student_id')
                ->map(static fn ($id): int => (int) $id)
                ->flip()
                ->all()
            : [];

        $formatStudent = static function (int $sid) use ($studentsById): array {
            $st = $studentsById[$sid] ?? null;
            $nameEn = $st !== null ? trim(($st->first_name_en ?? $st->first_name ?? '').' '.($st->last_name_en ?? $st->last_name ?? '')) : "#{$sid}";
            $nameAr = $st !== null ? trim(($st->first_name_ar ?? $st->first_name ?? '').' '.($st->last_name_ar ?? $st->last_name ?? '')) : "#{$sid}";

            return [
                'student_id' => $sid,
                'student_number' => $st !== null ? (string) $st->student_number : '',
                'name_en' => $nameEn,
                'name_ar' => $nameAr,
            ];
        };

        $enteredNoAttendance = [];
        $enteredMarkedAbsent = [];
        foreach ($firstInByStudent as $sid => $firstInAt) {
            if (! isset($hasAnyAttendance[$sid])) {
                $enteredNoAttendance[] = [
                    ...$formatStudent($sid),
                    'first_in_at' => $firstInAt,
                ];
            }
            if (isset($markedAbsent[$sid])) {
                $enteredMarkedAbsent[] = [
                    ...$formatStudent($sid),
                    'first_in_at' => $firstInAt,
                ];
            }
        }

        $exitedWithoutApproval = [];
        foreach ($lastOutByStudent as $sid => $lastOutAt) {
            // Flag when student exited after entering (mid-day) without an approved EarlyDepartureRequest
            if (isset($firstInByStudent[$sid]) && ! isset($approvedEarlyExitIds[$sid])) {
                $exitedWithoutApproval[] = [
                    ...$formatStudent($sid),
                    'last_out_at' => $lastOutAt,
                ];
            }
        }

        return [
            'entered_no_lesson_attendance' => $enteredNoAttendance,
            'entered_marked_absent' => $enteredMarkedAbsent,
            'exited_without_early_departure' => $exitedWithoutApproval,
        ];
    }
}
