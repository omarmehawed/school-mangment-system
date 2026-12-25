<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Enums\EarlyDepartureStatus;
use App\Modules\Attendance\Models\AuthorizedPickup;
use App\Modules\Attendance\Models\EarlyDepartureExit;
use App\Modules\Attendance\Models\EarlyDepartureRequest;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Enforces the 3-step Early Departure workflow:
 * 1. Request (requested)
 * 2. Approval (approved / rejected / cancelled) — approval is NOT exit
 * 3. Actual Exit (EarlyDepartureExit created -> status becomes completed)
 */
final class EarlyDepartureService
{
    public function __construct(
        private readonly AttendancePolicyResolver $policyResolver,
        private readonly AttendanceSummaryService $summaryService,
        private readonly AttendanceNotificationService $notificationService,
    ) {}

    public function createRequest(
        Student $student,
        User $requester,
        \DateTimeInterface|string $requestDate,
        string $expectedExitTime,
        string $reason,
        bool $isGuardianRequest = false,
    ): EarlyDepartureRequest {
        $enrollment = StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->where('enrollment_status', 'active')
            ->orderByDesc('id')
            ->first();

        if ($enrollment === null) {
            throw ValidationException::withMessages([
                'student_id' => 'Student does not have an active enrollment.',
            ]);
        }

        if ($isGuardianRequest) {
            $policy = $this->policyResolver->resolvePolicy($enrollment->branch_id, $requestDate);
            if (! $policy->parent_early_departure_allowed) {
                throw ValidationException::withMessages([
                    'reason' => 'Guardian early departure requests are disabled by school attendance policy.',
                ]);
            }
        }

        $req = EarlyDepartureRequest::query()->create([
            'branch_id' => $enrollment->branch_id,
            'student_id' => $student->id,
            'school_class_id' => $enrollment->school_class_id,
            'request_date' => Carbon::parse($requestDate)->toDateString(),
            'requested_by' => $requester->id,
            'requested_at' => now(),
            'reason' => $reason,
            'expected_exit_time' => $expectedExitTime,
            'status' => EarlyDepartureStatus::Requested,
        ]);

        $this->notificationService->notifyEarlyDeparture($req, 'requested');

        return $req;
    }

    public function decide(
        EarlyDepartureRequest $request,
        User $decider,
        EarlyDepartureStatus $decision,
        ?string $note = null,
    ): EarlyDepartureRequest {
        if ($request->status === EarlyDepartureStatus::Completed) {
            throw ValidationException::withMessages(['status' => 'Cannot change a completed early departure.']);
        }

        if (! in_array($decision, [EarlyDepartureStatus::Approved, EarlyDepartureStatus::Rejected, EarlyDepartureStatus::Cancelled], true)) {
            throw ValidationException::withMessages([
                'status' => 'Request cannot be marked completed without recording the actual exit.',
            ]);
        }

        $request->update([
            'status' => $decision,
            'decided_by' => $decider->id,
            'decided_at' => now(),
            'decision_note' => $note,
        ]);

        $this->notificationService->notifyEarlyDeparture($request->fresh(), $decision->value);

        return $request->fresh();
    }

    /**
     * Step 3: Record actual physical exit. Verifies receiver against AuthorizedPickup or guardian with can_pick_up=true,
     * unless explicit override permission + reason is supplied.
     */
    public function recordExit(
        EarlyDepartureRequest $request,
        User $releaser,
        ?int $authorizedPickupId,
        ?int $guardianId,
        string $receiverName,
        bool $idVerified,
        ?string $verificationNote = null,
        ?string $overrideReason = null,
    ): EarlyDepartureExit {
        if ($request->status !== EarlyDepartureStatus::Approved) {
            throw ValidationException::withMessages([
                'status' => 'Early departure must be approved before recording physical exit.',
            ]);
        }

        $isAuthorized = false;

        if ($authorizedPickupId !== null) {
            $pickup = AuthorizedPickup::query()
                ->where('id', $authorizedPickupId)
                ->where('student_id', $request->student_id)
                ->where('is_active', true)
                ->first();
            if ($pickup !== null) {
                $isAuthorized = true;
                $receiverName = $receiverName ?: $pickup->full_name;
            }
        } elseif ($guardianId !== null) {
            $sg = StudentGuardian::query()
                ->where('student_id', $request->student_id)
                ->where('guardian_id', $guardianId)
                ->where('can_pick_up', true)
                ->first();
            if ($sg !== null) {
                $isAuthorized = true;
            }
        }

        $overrideUsed = false;
        if (! $isAuthorized) {
            if (! $releaser->can('attendance.early_departure.override_pickup') || ! filled(trim((string) $overrideReason))) {
                throw ValidationException::withMessages([
                    'receiver_name' => 'Receiver is not an authorized pickup person for this student. Explicit override permission and reason are required.',
                ]);
            }
            $overrideUsed = true;
        }

        $exit = DB::transaction(function () use (
            $request,
            $releaser,
            $authorizedPickupId,
            $guardianId,
            $receiverName,
            $idVerified,
            $verificationNote,
            $overrideUsed,
            $overrideReason,
        ): EarlyDepartureExit {
            $exitRecord = EarlyDepartureExit::query()->create([
                'early_departure_request_id' => $request->id,
                'actual_exit_at' => now(),
                'authorized_pickup_id' => $authorizedPickupId,
                'guardian_id' => $guardianId,
                'receiver_name' => $receiverName,
                'id_verified' => $idVerified,
                'verification_note' => $verificationNote,
                'override_used' => $overrideUsed,
                'override_reason' => $overrideReason,
                'released_by' => $releaser->id,
            ]);

            $request->update(['status' => EarlyDepartureStatus::Completed]);

            if ($request->school_class_id !== null) {
                $this->summaryService->refreshForClassDate($request->school_class_id, $request->request_date);
            }

            return $exitRecord;
        });

        $this->notificationService->notifyEarlyDeparture($request->fresh(), 'completed');

        return $exit;
    }
}
