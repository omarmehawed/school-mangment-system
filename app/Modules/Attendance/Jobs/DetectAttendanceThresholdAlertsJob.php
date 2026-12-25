<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Jobs;

use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Services\AttendanceFollowUpService;
use App\Modules\Attendance\Services\AttendancePolicyResolver;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Idempotent scheduled job: evaluates students with recent unexcused absences
 * and creates Phase 09 FollowUpAction tasks when policy thresholds are exceeded.
 */
final class DetectAttendanceThresholdAlertsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(
        AttendancePolicyResolver $policyResolver,
        AttendanceFollowUpService $followUpService,
    ): int {
        $today = $policyResolver->today()->toDateString();
        $created = 0;

        $absentToday = AttendanceRecord::query()
            ->with('session:id,branch_id,session_date,session_type')
            ->where('recorded_status', RecordedStatus::Absent->value)
            ->whereHas('session', static function ($q) use ($today): void {
                $q->where('session_type', SessionType::Daily->value)
                    ->whereDate('session_date', $today);
            })
            ->get();

        foreach ($absentToday as $rec) {
            if ($rec->session === null) {
                continue;
            }
            $task = $followUpService->evaluateStudent($rec->student_id, $rec->session->branch_id, $today);
            if ($task !== null && $task->wasRecentlyCreated) {
                $created++;
            }
        }

        return $created;
    }
}
