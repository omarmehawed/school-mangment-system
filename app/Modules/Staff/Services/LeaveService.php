<?php

declare(strict_types=1);

namespace App\Modules\Staff\Services;

use App\Models\User;
use App\Modules\SchoolSetup\Models\SchoolCalendarEvent;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\Staff\Enums\LeaveRequestStatus;
use App\Modules\Staff\Models\LeaveBalance;
use App\Modules\Staff\Models\LeaveRequest;
use App\Modules\Staff\Models\LeaveRequestEvent;
use App\Modules\Staff\Models\LeaveType;
use App\Modules\Staff\Models\StaffProfile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class LeaveService
{
    public function __construct(
        private readonly StaffAuditService $audit,
    ) {}

    /**
     * Computes leave duration using Phase 05 branch/school working days and published holidays.
     */
    public function calculateLeaveDays(StaffProfile $staff, Carbon $start, Carbon $end, bool $isHalfDay = false): float
    {
        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'end_date' => __('End date must be on or after start date.'),
            ]);
        }

        if ($isHalfDay) {
            return 0.5;
        }

        $schedule = SchoolSchedule::query()
            ->where('branch_id', $staff->branch_id)
            ->first()
            ?? SchoolSchedule::query()->whereNull('branch_id')->first();

        // Default Sun-Thu (0..4) if no schedule configured yet
        $workingDays = $schedule !== null && $schedule->working_days !== []
            ? array_map(static fn (mixed $d): int => (int) $d, $schedule->working_days)
            : [0, 1, 2, 3, 4];

        $holidays = SchoolCalendarEvent::query()
            ->where('status', 'published')
            ->where(static function ($q) use ($staff): void {
                $q->whereNull('branch_id')->orWhere('branch_id', $staff->branch_id);
            })
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get()
            ->filter(static fn (SchoolCalendarEvent $e): bool => $e->event_type->isHoliday());

        $days = 0;
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            if (in_array($cursor->dayOfWeek, $workingDays, true)) {
                $isHoliday = $holidays->contains(static fn (SchoolCalendarEvent $h): bool => $cursor->betweenIncluded($h->start_date, $h->end_date));
                if (! $isHoliday) {
                    $days++;
                }
            }
            $cursor->addDay();
        }

        return (float) $days;
    }

    public function submit(
        StaffProfile $staff,
        LeaveType $leaveType,
        string $startDate,
        string $endDate,
        bool $isHalfDay,
        string $reason,
        User $actor,
        ?string $attachmentPath = null,
    ): LeaveRequest {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();
        $days = $this->calculateLeaveDays($staff, $start, $end, $isHalfDay);

        if ($days <= 0.0) {
            throw ValidationException::withMessages([
                'start_date' => __('Selected date range contains no working days.'),
            ]);
        }

        if ($leaveType->max_days_per_request !== null && $days > $leaveType->max_days_per_request) {
            throw ValidationException::withMessages([
                'end_date' => __('Requested days exceed maximum allowed per request for this leave type.'),
            ]);
        }

        if ($leaveType->requires_attachment && ($attachmentPath === null || $attachmentPath === '')) {
            throw ValidationException::withMessages([
                'attachment' => __('An attachment is required for this leave type.'),
            ]);
        }

        // Prevent overlap with existing approved leaves
        $overlaps = LeaveRequest::query()
            ->where('staff_profile_id', $staff->id)
            ->where('status', LeaveRequestStatus::Approved->value)
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages([
                'start_date' => __('This leave request overlaps with an existing approved leave.'),
            ]);
        }

        // Check balance unless negative balance is allowed
        $balance = $this->getOrCreateBalance($staff, $leaveType, (int) $start->year);
        if (! $leaveType->allow_negative_balance && $balance->remainingDays() < $days) {
            throw ValidationException::withMessages([
                'leave_type_id' => __('Insufficient leave balance for this request.'),
            ]);
        }

        return DB::transaction(function () use ($staff, $leaveType, $start, $end, $isHalfDay, $days, $reason, $actor, $attachmentPath): LeaveRequest {
            $request = LeaveRequest::query()->create([
                'staff_profile_id' => $staff->id,
                'leave_type_id' => $leaveType->id,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'is_half_day' => $isHalfDay,
                'days_count' => $days,
                'reason' => $reason,
                'attachment_path' => $attachmentPath,
                'status' => LeaveRequestStatus::Submitted,
                'submitted_by' => $actor->id,
            ]);

            LeaveRequestEvent::query()->create([
                'leave_request_id' => $request->id,
                'actor_user_id' => $actor->id,
                'event_type' => 'submitted',
                'from_status' => null,
                'to_status' => LeaveRequestStatus::Submitted->value,
                'note' => $reason,
                'created_at' => now(),
            ]);

            $this->audit->log($staff, 'leave_submitted', "Leave request #{$request->id} submitted ({$days}d)", $actor, [
                'leave_request_id' => $request->id,
                'days_count' => $days,
            ]);

            return $request;
        });
    }

    public function approve(LeaveRequest $leaveRequest, User $approver, ?string $note = null): LeaveRequest
    {
        if ($leaveRequest->status !== LeaveRequestStatus::Submitted) {
            throw ValidationException::withMessages([
                'status' => __('Only submitted leave requests can be approved.'),
            ]);
        }

        return DB::transaction(function () use ($leaveRequest, $approver, $note): LeaveRequest {
            /** @var StaffProfile $staff */
            $staff = $leaveRequest->staffProfile()->firstOrFail();
            /** @var LeaveType $leaveType */
            $leaveType = $leaveRequest->leaveType()->firstOrFail();

            // Re-check overlap inside transaction
            $overlaps = LeaveRequest::query()
                ->where('staff_profile_id', $staff->id)
                ->where('id', '!=', $leaveRequest->id)
                ->where('status', LeaveRequestStatus::Approved->value)
                ->whereDate('start_date', '<=', $leaveRequest->end_date->toDateString())
                ->whereDate('end_date', '>=', $leaveRequest->start_date->toDateString())
                ->exists();

            if ($overlaps) {
                throw ValidationException::withMessages([
                    'start_date' => __('This leave request overlaps with an existing approved leave.'),
                ]);
            }

            $balance = $this->getOrCreateBalance($staff, $leaveType, (int) $leaveRequest->start_date->year);
            if (! $leaveType->allow_negative_balance && $balance->remainingDays() < $leaveRequest->days_count) {
                throw ValidationException::withMessages([
                    'leave_type_id' => __('Insufficient leave balance to approve this request.'),
                ]);
            }

            $balance->increment('used_days', $leaveRequest->days_count);

            $leaveRequest->update([
                'status' => LeaveRequestStatus::Approved,
                'reviewed_by' => $approver->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);

            LeaveRequestEvent::query()->create([
                'leave_request_id' => $leaveRequest->id,
                'actor_user_id' => $approver->id,
                'event_type' => 'approved',
                'from_status' => LeaveRequestStatus::Submitted->value,
                'to_status' => LeaveRequestStatus::Approved->value,
                'note' => $note,
                'created_at' => now(),
            ]);

            $this->audit->log($staff, 'leave_approved', "Leave request #{$leaveRequest->id} approved", $approver, [
                'leave_request_id' => $leaveRequest->id,
                'days_count' => $leaveRequest->days_count,
            ]);

            return $leaveRequest->refresh();
        });
    }

    public function reject(LeaveRequest $leaveRequest, User $approver, string $note): LeaveRequest
    {
        if ($leaveRequest->status !== LeaveRequestStatus::Submitted) {
            throw ValidationException::withMessages([
                'status' => __('Only submitted leave requests can be rejected.'),
            ]);
        }

        return DB::transaction(function () use ($leaveRequest, $approver, $note): LeaveRequest {
            $leaveRequest->update([
                'status' => LeaveRequestStatus::Rejected,
                'reviewed_by' => $approver->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);

            LeaveRequestEvent::query()->create([
                'leave_request_id' => $leaveRequest->id,
                'actor_user_id' => $approver->id,
                'event_type' => 'rejected',
                'from_status' => LeaveRequestStatus::Submitted->value,
                'to_status' => LeaveRequestStatus::Rejected->value,
                'note' => $note,
                'created_at' => now(),
            ]);

            if ($leaveRequest->staffProfile !== null) {
                $this->audit->log($leaveRequest->staffProfile, 'leave_rejected', "Leave request #{$leaveRequest->id} rejected", $approver, [
                    'leave_request_id' => $leaveRequest->id,
                ]);
            }

            return $leaveRequest->refresh();
        });
    }

    public function cancel(LeaveRequest $leaveRequest, User $actor, ?string $note = null): LeaveRequest
    {
        if (! in_array($leaveRequest->status, [LeaveRequestStatus::Submitted, LeaveRequestStatus::Approved], true)) {
            throw ValidationException::withMessages([
                'status' => __('Only submitted or approved leave requests can be cancelled.'),
            ]);
        }

        return DB::transaction(function () use ($leaveRequest, $actor, $note): LeaveRequest {
            $wasApproved = $leaveRequest->status === LeaveRequestStatus::Approved;
            $fromStatus = $leaveRequest->status->value;

            if ($wasApproved) {
                /** @var StaffProfile $staff */
                $staff = $leaveRequest->staffProfile()->firstOrFail();
                /** @var LeaveType $leaveType */
                $leaveType = $leaveRequest->leaveType()->firstOrFail();
                $balance = $this->getOrCreateBalance($staff, $leaveType, (int) $leaveRequest->start_date->year);
                $newUsed = max(0.0, round($balance->used_days - $leaveRequest->days_count, 1));
                $balance->update(['used_days' => $newUsed]);
            }

            $leaveRequest->update([
                'status' => LeaveRequestStatus::Cancelled,
                'review_note' => $note ?? $leaveRequest->review_note,
            ]);

            LeaveRequestEvent::query()->create([
                'leave_request_id' => $leaveRequest->id,
                'actor_user_id' => $actor->id,
                'event_type' => 'cancelled',
                'from_status' => $fromStatus,
                'to_status' => LeaveRequestStatus::Cancelled->value,
                'note' => $note,
                'created_at' => now(),
            ]);

            if ($leaveRequest->staffProfile !== null) {
                $this->audit->log($leaveRequest->staffProfile, 'leave_cancelled', "Leave request #{$leaveRequest->id} cancelled", $actor, [
                    'leave_request_id' => $leaveRequest->id,
                    'balance_restored' => $wasApproved,
                ]);
            }

            return $leaveRequest->refresh();
        });
    }

    public function getOrCreateBalance(StaffProfile $staff, LeaveType $leaveType, int $year): LeaveBalance
    {
        return LeaveBalance::query()->firstOrCreate(
            [
                'staff_profile_id' => $staff->id,
                'leave_type_id' => $leaveType->id,
                'year' => $year,
            ],
            [
                'allocated_days' => $leaveType->annual_allowance_days,
                'carried_over_days' => 0.0,
                'used_days' => 0.0,
            ],
        );
    }
}
