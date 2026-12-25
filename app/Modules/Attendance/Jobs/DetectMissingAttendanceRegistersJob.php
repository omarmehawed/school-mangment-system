<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Jobs;

use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Services\AttendanceCalendarGuard;
use App\Modules\Attendance\Services\AttendancePolicyResolver;
use App\Modules\Attendance\Services\AttendanceSummaryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Idempotent scheduled job: detects classes with missing daily attendance after the policy deadline
 * and refreshes `attendance_daily_summaries` (never auto-converts missing students to absent).
 */
final class DetectMissingAttendanceRegistersJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(
        AttendancePolicyResolver $policyResolver,
        AttendanceCalendarGuard $calendarGuard,
        AttendanceSummaryService $summaryService,
    ): int {
        $today = $policyResolver->today()->toDateString();
        $missingCount = 0;

        $classes = SchoolClass::query()->where('status', 'active')->get();

        foreach ($classes as $class) {
            if ($calendarGuard->checkDate($class->branch_id, $today)['is_blocked']) {
                continue;
            }

            $exists = AttendanceSession::query()
                ->where('school_class_id', $class->id)
                ->whereDate('session_date', $today)
                ->where('session_type', SessionType::Daily->value)
                ->whereIn('status', ['submitted', 'approved', 'locked'])
                ->exists();

            if (! $exists) {
                $summaryService->refreshForClassDate($class->id, $today);
                $missingCount++;
            }
        }

        return $missingCount;
    }
}
