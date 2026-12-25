<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Enums\CorrectionStatus;
use App\Modules\Attendance\Enums\EarlyDepartureStatus;
use App\Modules\Attendance\Enums\ExcuseStatus;
use App\Modules\Attendance\Enums\HandoverStatus;
use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Attendance\Models\AttendanceExcuse;
use App\Modules\Attendance\Models\AttendanceHandover;
use App\Modules\Attendance\Models\EarlyDepartureRequest;
use App\Modules\Learning\Services\LearningReportService;
use App\Modules\Learning\Services\LearningScopeService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Computes briefly cached (60s) per-user scoped sidebar pending counters (Addendum v2 §3).
 * Never exposes counts for domains the user does not have permission to access.
 */
final class SidebarBadgeService
{
    /**
     * @return array<string, int>
     */
    public function forUser(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        return Cache::remember("sidebar_badges:user:{$user->id}", 60, function () use ($user): array {
            $badges = [];

            if ($user->can('attendance.view') && Schema::hasTable('attendance_excuses')) {
                $pending = 0;
                if ($user->can('attendance.excuses.review')) {
                    $pending += AttendanceExcuse::query()->where('status', ExcuseStatus::Submitted->value)->count();
                }
                if ($user->can('attendance.early_departure.approve')) {
                    $pending += EarlyDepartureRequest::query()->where('status', EarlyDepartureStatus::Requested->value)->count();
                }
                if ($user->can('attendance.handovers.receive')) {
                    $pending += AttendanceHandover::query()->where('status', HandoverStatus::Pending->value)->count();
                }
                if ($user->can('attendance.corrections.approve')) {
                    $pending += AttendanceCorrection::query()->where('status', CorrectionStatus::Pending->value)->count();
                }
                if ($pending > 0) {
                    $badges['attendance'] = $pending;
                }
            }

            if ($user->can('homework_submissions.grade') && Schema::hasTable('homework_submissions')) {
                $learningScope = app(LearningScopeService::class);
                $learningReports = app(LearningReportService::class);
                $allowedSpaceIds = $learningScope->accessibleSpaceIds($user);
                $pendingGrading = $learningReports->pendingGradingCount($allowedSpaceIds);
                if ($pendingGrading > 0) {
                    $badges['learning'] = $pendingGrading;
                }
            }

            return $badges;
        });
    }
}
