<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\SchoolSetup\Models\SchoolCalendarEvent;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Blocks attendance session creation on non-working days, holidays, and closures
 * unless the user holds `attendance.override_calendar` and provides an explicit reason.
 */
final class AttendanceCalendarGuard
{
    public function __construct(
        private readonly AttendancePolicyResolver $policyResolver,
    ) {}

    /**
     * @return array{is_blocked: bool, reason: string|null}
     */
    public function checkDate(int $branchId, \DateTimeInterface|string $date): array
    {
        $day = Carbon::parse($date);
        $dayStr = $day->toDateString();

        $schedule = $this->policyResolver->resolveSchedule($branchId);
        if ($schedule !== null && is_array($schedule->working_days) && $schedule->working_days !== []) {
            $workingDays = array_map('intval', $schedule->working_days);
            if (! in_array($day->dayOfWeek, $workingDays, true)) {
                return [
                    'is_blocked' => true,
                    'reason' => 'Selected date is a non-working day for this branch.',
                ];
            }
        }

        $closure = SchoolCalendarEvent::query()
            ->where(static function ($q) use ($branchId): void {
                $q->where('branch_id', $branchId)->orWhereNull('branch_id');
            })
            ->whereIn('event_type', ['official_holiday', 'school_holiday', 'public_holiday', 'school_closure'])
            ->whereDate('start_date', '<=', $dayStr)
            ->whereDate('end_date', '>=', $dayStr)
            ->first();

        if ($closure !== null) {
            return [
                'is_blocked' => true,
                'reason' => "School is closed on {$dayStr} ({$closure->name_en}).",
            ];
        }

        return ['is_blocked' => false, 'reason' => null];
    }

    public function assertAllowed(int $branchId, \DateTimeInterface|string $date, User $actor, ?string $overrideReason = null): void
    {
        $check = $this->checkDate($branchId, $date);
        if (! $check['is_blocked']) {
            return;
        }

        if ($actor->can('attendance.override_calendar') && filled($overrideReason)) {
            return;
        }

        throw ValidationException::withMessages([
            'session_date' => ($check['reason'] ?? 'Attendance is blocked on this date.')
                .' An explicit calendar override permission and reason are required.',
        ]);
    }
}
