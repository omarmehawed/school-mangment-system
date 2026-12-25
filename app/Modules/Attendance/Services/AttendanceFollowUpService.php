<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Modules\Attendance\Enums\ExcuseStatus;
use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\StudentAffairs\Models\FollowUpAction;
use Illuminate\Support\Carbon;

/**
 * Absence follow-up automation (Addendum v2 §1.4).
 *
 * When a student reaches N consecutive or X total UNEXCUSED absences in the policy window,
 * automatically creates an idempotent Phase 09 `FollowUpAction` (one open task per student per window).
 */
final class AttendanceFollowUpService
{
    public function __construct(
        private readonly AttendancePolicyResolver $policyResolver,
    ) {}

    public function evaluateStudent(int $studentId, int $branchId, \DateTimeInterface|string $referenceDate, ?int $actorId = null): ?FollowUpAction
    {
        $policy = $this->policyResolver->resolvePolicy($branchId, $referenceDate);
        $ref = Carbon::parse($referenceDate)->startOfDay();
        $windowDays = max(1, $policy->repeated_absence_window_days ?: 30);
        $windowStart = $ref->copy()->subDays($windowDays - 1)->toDateString();
        $windowEnd = $ref->toDateString();

        $dailyRecords = AttendanceRecord::query()
            ->with(['session', 'excuses'])
            ->where('student_id', $studentId)
            ->whereHas('session', static function ($q) use ($windowStart, $windowEnd): void {
                $q->where('session_type', SessionType::Daily->value)
                    ->whereDate('session_date', '>=', $windowStart)
                    ->whereDate('session_date', '<=', $windowEnd);
            })
            ->get()
            ->sortByDesc(static fn (AttendanceRecord $r): string => $r->session?->session_date?->toDateString() ?? '');

        $totalUnexcused = 0;
        $consecutiveUnexcused = 0;
        $streakActive = true;

        foreach ($dailyRecords as $rec) {
            $hasApprovedExcuse = $rec->excuses->contains(
                static fn ($e): bool => $e->status === ExcuseStatus::Approved
            );
            $isUnexcusedAbsent = $rec->recorded_status === RecordedStatus::Absent && ! $hasApprovedExcuse;

            if ($isUnexcusedAbsent) {
                $totalUnexcused++;
                if ($streakActive) {
                    $consecutiveUnexcused++;
                }
            } else {
                $streakActive = false;
            }
        }

        $totalThreshold = max(1, $policy->repeated_absence_threshold ?: 5);
        $consecutiveThreshold = max(1, $policy->consecutive_absence_followup_threshold ?: 3);

        if ($consecutiveUnexcused < $consecutiveThreshold && $totalUnexcused < $totalThreshold) {
            return null;
        }

        // Idempotency: only one open follow-up task per student for attendance absence in this window
        $existingOpen = FollowUpAction::query()
            ->where('student_id', $studentId)
            ->where('related_type', 'attendance_repeated_absence')
            ->whereIn('status', ['open', 'in_progress'])
            ->first();

        if ($existingOpen !== null) {
            return $existingOpen;
        }

        $reasonDetail = $consecutiveUnexcused >= $consecutiveThreshold
            ? "Reached {$consecutiveUnexcused} consecutive unexcused absences (threshold: {$consecutiveThreshold}). Call guardian."
            : "Reached {$totalUnexcused} total unexcused absences within {$windowDays} days (threshold: {$totalThreshold}). Call guardian.";

        return FollowUpAction::query()->create([
            'related_type' => 'attendance_repeated_absence',
            'related_id' => $studentId,
            'student_id' => $studentId,
            'title' => 'Attendance Follow-Up: Call Guardian',
            'description' => $reasonDetail,
            'due_date' => $ref->copy()->addDay()->toDateString(),
            'priority' => $consecutiveUnexcused >= $consecutiveThreshold ? 'high' : 'medium',
            'status' => 'open',
            'created_by' => $actorId,
        ]);
    }
}
