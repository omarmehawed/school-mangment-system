<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Attendance\Enums\SessionStatus;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Models\AttendanceSessionReopen;
use App\Modules\SchoolSetup\Enums\AttendanceMode;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Manages AttendanceSession & AttendanceRecord lifecycle:
 * - Open / Draft autosave (prefill_present or blank; unsaved never stored)
 * - Active enrollment validation on date
 * - Daily vs Period mode policy enforcement & discrepancy flags
 * - Late arrival delay calculation
 * - Submit -> Approve (optional) -> Lock -> Reopen (with mandatory reason)
 */
final class AttendanceRegisterService
{
    public function __construct(
        private readonly AttendancePolicyResolver $policyResolver,
        private readonly AttendanceCalendarGuard $calendarGuard,
        private readonly AttendanceSummaryService $summaryService,
        private readonly AttendanceFollowUpService $followUpService,
        private readonly AttendanceNotificationService $notificationService,
    ) {}

    public function openOrFindSession(
        SchoolClass $class,
        \DateTimeInterface|string $date,
        SessionType $sessionType,
        User $actor,
        ?int $timetableEntryId = null,
        ?int $subjectId = null,
        ?string $calendarOverrideReason = null,
    ): AttendanceSession {
        $dayStr = Carbon::parse($date)->toDateString();
        $policy = $this->policyResolver->resolvePolicy($class->branch_id, $dayStr);

        if ($sessionType === SessionType::Period && $policy->mode === AttendanceMode::Daily) {
            throw ValidationException::withMessages([
                'session_type' => 'Period attendance is disabled by the active school/branch attendance policy (daily-only mode).',
            ]);
        }

        if ($sessionType === SessionType::Daily && $policy->mode === AttendanceMode::Period) {
            throw ValidationException::withMessages([
                'session_type' => 'Daily attendance is disabled by the active school/branch attendance policy (period-only mode).',
            ]);
        }

        $existing = AttendanceSession::query()
            ->where('school_class_id', $class->id)
            ->whereDate('session_date', $dayStr)
            ->where('session_type', $sessionType->value)
            ->when(
                $timetableEntryId !== null,
                fn ($q) => $q->where('timetable_entry_id', $timetableEntryId),
                fn ($q) => $q->whereNull('timetable_entry_id'),
            )
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $this->calendarGuard->assertAllowed($class->branch_id, $dayStr, $actor, $calendarOverrideReason);

        return AttendanceSession::query()->create([
            'branch_id' => $class->branch_id,
            'academic_year_id' => $class->academic_year_id,
            'school_class_id' => $class->id,
            'session_date' => $dayStr,
            'session_type' => $sessionType,
            'timetable_entry_id' => $timetableEntryId,
            'subject_id' => $subjectId,
            'recorded_by' => $actor->id,
            'status' => SessionStatus::Open,
            'calendar_override_reason' => $calendarOverrideReason,
        ]);
    }

    /**
     * Saves draft or updated records into an open/submitted (unlocked) session.
     *
     * @param  list<array{student_id: int, recorded_status: string, arrival_time?: string|null, note?: string|null}>  $entries
     */
    public function saveRecords(AttendanceSession $session, array $entries, User $actor): AttendanceSession
    {
        if (! $session->isEditableDirectly()) {
            throw ValidationException::withMessages([
                'session' => 'This attendance session is locked or approved. Submit a correction request instead.',
            ]);
        }

        $policy = $this->policyResolver->resolvePolicy($session->branch_id, $session->session_date);

        // Active enrollments for this class and year (backend enforcement)
        $enrollments = StudentEnrollment::query()
            ->where('school_class_id', $session->school_class_id)
            ->where('academic_year_id', $session->academic_year_id)
            ->where('enrollment_status', 'active')
            ->get()
            ->keyBy('student_id');

        // For period sessions, load daily records to detect daily-vs-period discrepancies
        $dailyByStudent = collect();
        if ($session->session_type === SessionType::Period) {
            $dailySession = AttendanceSession::query()
                ->with('records')
                ->where('school_class_id', $session->school_class_id)
                ->whereDate('session_date', $session->session_date->toDateString())
                ->where('session_type', SessionType::Daily->value)
                ->first();
            if ($dailySession !== null) {
                $dailyByStudent = $dailySession->records->keyBy('student_id');
            }
        }

        return DB::transaction(function () use ($session, $entries, $actor, $policy, $enrollments, $dailyByStudent): AttendanceSession {
            foreach ($entries as $item) {
                $studentId = (int) $item['student_id'];
                /** @var StudentEnrollment|null $enrollment */
                $enrollment = $enrollments->get($studentId);
                if ($enrollment === null) {
                    throw ValidationException::withMessages([
                        'records' => "Student #{$studentId} does not have an active enrollment in this class.",
                    ]);
                }

                $status = RecordedStatus::from($item['recorded_status']);
                $arrivalTime = $status === RecordedStatus::Late ? ($item['arrival_time'] ?? null) : null;
                $delayMinutes = null;

                if ($status === RecordedStatus::Late && filled($arrivalTime)) {
                    $eval = $this->policyResolver->evaluateLateArrival($policy, $session->branch_id, $arrivalTime);
                    $status = RecordedStatus::from($eval['status']);
                    $delayMinutes = $eval['delay_minutes'];
                    if ($status === RecordedStatus::Present) {
                        $arrivalTime = null;
                    }
                }

                $dailyConflict = false;
                $absentFromPeriod = false;
                if ($session->session_type === SessionType::Period) {
                    /** @var AttendanceRecord|null $dailyRec */
                    $dailyRec = $dailyByStudent->get($studentId);
                    if ($dailyRec !== null) {
                        if ($dailyRec->recorded_status === RecordedStatus::Absent) {
                            $dailyConflict = true;
                        } elseif ($dailyRec->recorded_status === RecordedStatus::Present && $status === RecordedStatus::Absent) {
                            $absentFromPeriod = true;
                        }
                    }
                }

                AttendanceRecord::query()->updateOrCreate(
                    [
                        'attendance_session_id' => $session->id,
                        'student_id' => $studentId,
                    ],
                    [
                        'student_enrollment_id' => $enrollment->id,
                        'recorded_status' => $status,
                        'arrival_time' => $arrivalTime,
                        'delay_minutes' => $delayMinutes,
                        'daily_absent_conflict_flag' => $dailyConflict,
                        'absent_from_period_flag' => $absentFromPeriod,
                        'note' => $item['note'] ?? null,
                        'recorded_by' => $actor->id,
                        'recorded_at' => now(),
                    ],
                );
            }

            $this->summaryService->refreshForClassDate($session->school_class_id, $session->session_date);

            return $session->fresh(['records.approvedExcuse']);
        });
    }

    public function submitSession(AttendanceSession $session, User $actor): AttendanceSession
    {
        if ($session->isLocked()) {
            throw ValidationException::withMessages(['session' => 'Cannot submit a locked session.']);
        }

        $submitted = DB::transaction(function () use ($session, $actor): AttendanceSession {
            $session->update([
                'status' => SessionStatus::Submitted,
                'submitted_at' => now(),
                'submitted_by' => $actor->id,
            ]);

            $this->summaryService->refreshForClassDate($session->school_class_id, $session->session_date);

            return $session->fresh(['records']);
        });

        // Evaluate absence follow-ups and notify guardians for absent/late students
        foreach ($submitted->records as $record) {
            if ($record->recorded_status === RecordedStatus::Absent) {
                $this->followUpService->evaluateStudent(
                    $record->student_id,
                    $submitted->branch_id,
                    $submitted->session_date,
                    $actor->id,
                );
            }
            if (in_array($record->recorded_status, [RecordedStatus::Absent, RecordedStatus::Late], true)) {
                $this->notificationService->notifyAbsenceOrLate($record);
            }
        }

        return $submitted;
    }

    public function approveSession(AttendanceSession $session, User $actor): AttendanceSession
    {
        if ($session->isLocked()) {
            throw ValidationException::withMessages(['session' => 'Session is already locked.']);
        }

        $session->update([
            'status' => SessionStatus::Approved,
            'approved_at' => now(),
            'approved_by' => $actor->id,
        ]);

        return $session->fresh();
    }

    public function lockSession(AttendanceSession $session, ?User $actor = null): AttendanceSession
    {
        if ($session->isLocked()) {
            return $session;
        }

        $session->update([
            'status' => SessionStatus::Locked,
            'locked_at' => now(),
            'locked_by' => $actor?->id,
        ]);

        $this->summaryService->refreshForClassDate($session->school_class_id, $session->session_date);

        return $session->fresh();
    }

    public function reopenSession(AttendanceSession $session, User $actor, string $reason): AttendanceSession
    {
        if (! filled(trim($reason))) {
            throw ValidationException::withMessages(['reason' => 'A mandatory reason is required to reopen a session.']);
        }

        return DB::transaction(function () use ($session, $actor, $reason): AttendanceSession {
            $prev = $session->status->value;

            AttendanceSessionReopen::query()->create([
                'attendance_session_id' => $session->id,
                'reopened_by' => $actor->id,
                'previous_status' => $prev,
                'reason' => $reason,
                'reopened_at' => now(),
            ]);

            $session->update([
                'status' => SessionStatus::Open,
                'locked_at' => null,
                'locked_by' => null,
                'reopen_count' => $session->reopen_count + 1,
            ]);

            return $session->fresh();
        });
    }
}
