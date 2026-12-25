<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Jobs;

use App\Modules\Attendance\Enums\SessionStatus;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Services\AttendancePolicyResolver;
use App\Modules\Attendance\Services\AttendanceRegisterService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Idempotent scheduled job: auto-locks submitted/approved attendance sessions
 * after the policy's `auto_lock_after_minutes` deadline.
 */
final class AutoLockAttendanceSessionsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(
        AttendancePolicyResolver $policyResolver,
        AttendanceRegisterService $registerService,
    ): int {
        $lockedCount = 0;

        $candidates = AttendanceSession::query()
            ->whereIn('status', [SessionStatus::Submitted->value, SessionStatus::Approved->value])
            ->whereNotNull('submitted_at')
            ->get();

        foreach ($candidates as $session) {
            $policy = $policyResolver->resolvePolicy($session->branch_id, $session->session_date);
            $deadlineMinutes = max(1, $policy->auto_lock_after_minutes ?: 240);

            if ($session->submitted_at !== null && $session->submitted_at->addMinutes($deadlineMinutes)->isPast()) {
                $registerService->lockSession($session, null);
                $lockedCount++;
            }
        }

        return $lockedCount;
    }
}
