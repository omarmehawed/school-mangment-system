<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Services;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Portals\Models\StudentTransferRequest;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Services\EnrollmentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Unifies Student/Parent Portal transfer requests with Student Affairs review
 * and authorized EnrollmentService execution while preserving historical enrollments.
 */
final class UnifiedTransferWorkflowService
{
    public function __construct(
        private readonly EnrollmentService $enrollmentService,
    ) {}

    public function approveAndExecute(StudentTransferRequest $transferRequest, User $actor, ?string $reviewNote = null): StudentTransferRequest
    {
        if ($transferRequest->status !== StudentTransferRequest::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => __('Only pending transfer requests can be approved and executed.'),
            ]);
        }

        return DB::transaction(function () use ($transferRequest, $actor, $reviewNote): StudentTransferRequest {
            $locked = StudentTransferRequest::query()->lockForUpdate()->findOrFail($transferRequest->id);

            if ($locked->status !== StudentTransferRequest::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => __('This transfer request has already been processed.'),
                ]);
            }

            $targetClass = SchoolClass::query()->findOrFail($locked->requested_school_class_id);

            $activeEnrollment = StudentEnrollment::query()
                ->where('student_id', $locked->student_id)
                ->where('enrollment_status', EnrollmentStatus::Active)
                ->latest('enrollment_date')
                ->first();

            if ($activeEnrollment === null) {
                throw ValidationException::withMessages([
                    'student_id' => __('Student has no active enrollment to transfer.'),
                ]);
            }

            // Execute through the authoritative EnrollmentService (preserves enrollment history & movement log)
            $this->enrollmentService->placeInClass($activeEnrollment, $targetClass, $actor, true, $reviewNote ?? 'Approved student transfer request #'.$locked->id);

            $locked->update([
                'status' => StudentTransferRequest::STATUS_EXECUTED,
                'reviewed_by' => $actor->id,
                'review_note' => $reviewNote,
                'reviewed_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    public function reject(StudentTransferRequest $transferRequest, User $actor, string $reviewNote): StudentTransferRequest
    {
        if ($transferRequest->status !== StudentTransferRequest::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => __('Only pending transfer requests can be rejected.'),
            ]);
        }

        $transferRequest->update([
            'status' => StudentTransferRequest::STATUS_REJECTED,
            'reviewed_by' => $actor->id,
            'review_note' => $reviewNote,
            'reviewed_at' => now(),
        ]);

        return $transferRequest->fresh();
    }
}
