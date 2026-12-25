<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Modules\SchoolSetup\Enums\AttendanceMode;
use App\Modules\SchoolSetup\Models\AttendancePolicy;
use App\Modules\SchoolSetup\Models\SchoolLocalizationSetting;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use Illuminate\Support\Carbon;

/**
 * Resolves effective AttendancePolicy (branch override -> school default),
 * school timezone, and branch working schedule.
 */
final class AttendancePolicyResolver
{
    public function timezone(): string
    {
        return SchoolLocalizationSetting::query()->value('timezone') ?: config('app.timezone', 'UTC');
    }

    public function today(): Carbon
    {
        return Carbon::now($this->timezone())->startOfDay();
    }

    public function resolvePolicy(?int $branchId, \DateTimeInterface|string|null $date = null): AttendancePolicy
    {
        $day = $date ? Carbon::parse($date)->toDateString() : $this->today()->toDateString();

        $policy = AttendancePolicy::query()
            ->where('status', 'active')
            ->whereDate('effective_from', '<=', $day)
            ->where(static function ($q) use ($day): void {
                $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $day);
            })
            ->where(static function ($q) use ($branchId): void {
                if ($branchId !== null) {
                    $q->where('branch_id', $branchId)->orWhereNull('branch_id');
                } else {
                    $q->whereNull('branch_id');
                }
            })
            ->orderByRaw('branch_id IS NULL') // branch override takes priority over school-wide default
            ->orderByDesc('effective_from')
            ->first();

        if ($policy !== null) {
            return $policy;
        }

        // Fallback default policy object (in-memory) when none is seeded yet
        return new AttendancePolicy([
            'mode' => AttendanceMode::Daily,
            'register_default_mode' => 'prefill_present',
            'grace_period_minutes' => 10,
            'late_threshold_minutes' => 15,
            'repeated_late_alert_count' => 3,
            'excuse_required' => true,
            'parent_excuse_allowed' => true,
            'parent_early_departure_allowed' => true,
            'approval_required' => false,
            'auto_lock_after_minutes' => 240,
            'missing_attendance_alert_minutes' => 60,
            'auto_mark_missing_as_absent' => false,
            'repeated_absence_threshold' => 5,
            'repeated_absence_window_days' => 30,
            'consecutive_absence_followup_threshold' => 3,
            'guardian_notification_enabled' => true,
            'guardian_daily_digest_enabled' => true,
            'floor_supervisor_handover_required' => false,
        ]);
    }

    public function resolveSchedule(?int $branchId): ?SchoolSchedule
    {
        if ($branchId !== null) {
            $branchSchedule = SchoolSchedule::query()->where('branch_id', $branchId)->first();
            if ($branchSchedule !== null) {
                return $branchSchedule;
            }
        }

        return SchoolSchedule::query()->whereNull('branch_id')->first();
    }

    /**
     * Computes late delay minutes from branch opening time + grace period.
     * Returns [effectiveRecordedStatus ('present'|'late'), delayMinutes].
     *
     * @return array{status: 'present'|'late', delay_minutes: int}
     */
    public function evaluateLateArrival(AttendancePolicy $policy, ?int $branchId, string $arrivalTime): array
    {
        $schedule = $this->resolveSchedule($branchId);
        $opening = $schedule?->opening_time ?? '07:30';

        $openMin = $this->toMinutes($opening);
        $arrMin = $this->toMinutes($arrivalTime);
        $diff = max(0, $arrMin - $openMin);

        if ($diff <= $policy->grace_period_minutes) {
            return ['status' => 'present', 'delay_minutes' => 0];
        }

        return ['status' => 'late', 'delay_minutes' => $diff];
    }

    private function toMinutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', substr($time, 0, 5)));

        return $h * 60 + $m;
    }
}
