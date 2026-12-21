<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Services;

use App\Models\User;
use App\Modules\SchoolSetup\Enums\CalendarEventType;
use App\Modules\SchoolSetup\Models\SchoolCalendarEvent;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\StudentAffairs\Enums\SummonsStatus;
use App\Modules\StudentAffairs\Models\ParentSummons;
use App\Modules\StudentAffairs\Models\SummonsStatusHistory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Authoritative state machine and appointment validator for Parent Summons (استدعاء ولي الأمر).
 */
final class ParentSummonsWorkflowService
{
    public function validateAppointmentDate(string $date, ?int $branchId = null): void
    {
        $parsed = Carbon::parse($date);
        $dayOfWeek = (int) $parsed->dayOfWeek; // 0 = Sun .. 6 = Sat

        $schedule = $branchId !== null
            ? (SchoolSchedule::query()->where('branch_id', $branchId)->first() ?? SchoolSchedule::query()->first())
            : SchoolSchedule::query()->first();

        if ($schedule !== null && $schedule->working_days !== []) {
            $workingDays = array_map(static fn (mixed $d): int => (int) $d, $schedule->working_days);
            if (! in_array($dayOfWeek, $workingDays, true)) {
                throw ValidationException::withMessages([
                    'scheduled_date' => __('Appointment date must fall on a configured school working day.'),
                ]);
            }
        }

        $isHoliday = SchoolCalendarEvent::query()
            ->where('status', 'published')
            ->whereIn('event_type', [
                CalendarEventType::OfficialHoliday->value,
                CalendarEventType::SchoolHoliday->value,
                CalendarEventType::PublicHoliday->value,
                CalendarEventType::SchoolClosure->value,
            ])
            ->whereDate('start_date', '<=', $parsed->toDateString())
            ->whereDate('end_date', '>=', $parsed->toDateString())
            ->when($branchId !== null, static fn ($q) => $q->where(static fn ($sub) => $sub->whereNull('branch_id')->orWhere('branch_id', $branchId)))
            ->exists();

        if ($isHoliday) {
            throw ValidationException::withMessages([
                'scheduled_date' => __('Appointment date cannot fall on a published school holiday or closure.'),
            ]);
        }
    }

    public function canTransition(SummonsStatus $from, SummonsStatus $to): bool
    {
        if ($from === $to) {
            return true;
        }

        return match ($from) {
            SummonsStatus::Draft => in_array($to, [SummonsStatus::PendingApproval, SummonsStatus::Approved, SummonsStatus::Scheduled, SummonsStatus::Cancelled], true),
            SummonsStatus::PendingApproval => in_array($to, [SummonsStatus::Approved, SummonsStatus::Cancelled], true),
            SummonsStatus::Approved => in_array($to, [SummonsStatus::Sent, SummonsStatus::Scheduled, SummonsStatus::Cancelled], true),
            SummonsStatus::Scheduled => in_array($to, [SummonsStatus::Sent, SummonsStatus::Acknowledged, SummonsStatus::Attended, SummonsStatus::NoShow, SummonsStatus::Rescheduled, SummonsStatus::Cancelled], true),
            SummonsStatus::Sent => in_array($to, [SummonsStatus::Acknowledged, SummonsStatus::Scheduled, SummonsStatus::Attended, SummonsStatus::NoShow, SummonsStatus::Rescheduled, SummonsStatus::Cancelled], true),
            SummonsStatus::Acknowledged => in_array($to, [SummonsStatus::Scheduled, SummonsStatus::Attended, SummonsStatus::NoShow, SummonsStatus::Rescheduled, SummonsStatus::Cancelled], true),
            SummonsStatus::Rescheduled => in_array($to, [SummonsStatus::Sent, SummonsStatus::Acknowledged, SummonsStatus::Attended, SummonsStatus::NoShow, SummonsStatus::Cancelled], true),
            SummonsStatus::NoShow => in_array($to, [SummonsStatus::Rescheduled, SummonsStatus::Closed, SummonsStatus::Cancelled], true),
            SummonsStatus::Attended => in_array($to, [SummonsStatus::Closed], true),
            SummonsStatus::Cancelled, SummonsStatus::Closed => false,
        };
    }

    public function transition(
        ParentSummons $summons,
        SummonsStatus $target,
        User $actor,
        ?string $reason = null,
        ?string $closureNote = null,
    ): ParentSummons {
        $old = $summons->summons_status;

        if (! $this->canTransition($old, $target)) {
            throw ValidationException::withMessages([
                'summons_status' => __('Invalid parent summons status transition.'),
            ]);
        }

        if ($target === SummonsStatus::Closed && trim((string) $closureNote) === '') {
            throw ValidationException::withMessages([
                'closure_note' => __('A closure note is required when closing a parent summons.'),
            ]);
        }

        return DB::transaction(function () use ($summons, $old, $target, $actor, $reason, $closureNote): ParentSummons {
            $updates = ['summons_status' => $target];

            if ($target === SummonsStatus::Sent) {
                $updates['sent_at'] = now();
                $updates['delivery_status'] = 'sent';
            }

            if ($target === SummonsStatus::Acknowledged) {
                $updates['acknowledged_at'] = now();
                $updates['delivery_status'] = 'acknowledged';
            }

            if ($target === SummonsStatus::NoShow) {
                $updates['no_show_count'] = $summons->no_show_count + 1;
            }

            if ($target === SummonsStatus::Closed) {
                $updates['closure_note'] = $closureNote;
            }

            $summons->update($updates);

            SummonsStatusHistory::query()->create([
                'parent_summons_id' => $summons->id,
                'old_status' => $old->value,
                'new_status' => $target->value,
                'changed_by' => $actor->id,
                'reason' => $reason ?? $closureNote,
                'changed_at' => now(),
            ]);

            return $summons->refresh();
        });
    }
}
