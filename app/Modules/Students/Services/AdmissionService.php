<?php

declare(strict_types=1);

namespace App\Modules\Students\Services;

use App\Models\User;
use App\Modules\Academic\Models\BranchGradeLevel;
use App\Modules\Students\Enums\AdmissionApplicationStatus;
use App\Modules\Students\Enums\AdmissionPeriodStatus;
use App\Modules\Students\Models\AdmissionApplication;
use App\Modules\Students\Models\AdmissionDecision;
use App\Modules\Students\Models\AdmissionPeriod;
use App\Modules\Students\Models\AdmissionStatusHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AdmissionService
{
    public function __construct(
        private readonly StudentNumberService $numbers,
    ) {}

    /**
     * @param  array{
     *   student_id: int,
     *   admission_period_id: int,
     *   requested_grade_level_id: int,
     *   application_date?: string|null,
     *   application_source?: string|null,
     *   status?: string|null,
     *   notes?: string|null
     * }  $data
     */
    public function createApplication(array $data, User $actor): AdmissionApplication
    {
        /** @var AdmissionPeriod $period */
        $period = AdmissionPeriod::query()->with('eligibleGradeLevels:id')->findOrFail($data['admission_period_id']);

        if ($period->status !== AdmissionPeriodStatus::Open) {
            throw ValidationException::withMessages([
                'admission_period_id' => __('Applications cannot be submitted to a closed or inactive admission period.'),
            ]);
        }

        if ($period->application_capacity !== null) {
            $currentCount = AdmissionApplication::query()
                ->where('admission_period_id', $period->id)
                ->whereNotIn('status', [AdmissionApplicationStatus::Withdrawn->value, AdmissionApplicationStatus::Cancelled->value])
                ->count();

            if ($currentCount >= $period->application_capacity) {
                throw ValidationException::withMessages([
                    'admission_period_id' => __('This admission period has reached its maximum application capacity.'),
                ]);
            }
        }

        $eligibleIds = $period->eligibleGradeLevels->pluck('id')->all();
        if ($eligibleIds !== [] && ! in_array($data['requested_grade_level_id'], $eligibleIds, true)) {
            throw ValidationException::withMessages([
                'requested_grade_level_id' => __('The selected grade level is not eligible for this admission period.'),
            ]);
        }

        $branchGradeAvailable = BranchGradeLevel::query()
            ->where('branch_id', $period->branch_id)
            ->where('grade_level_id', $data['requested_grade_level_id'])
            ->where('is_available', true)
            ->exists();

        if (! $branchGradeAvailable) {
            throw ValidationException::withMessages([
                'requested_grade_level_id' => __('The selected grade level is not available at this branch.'),
            ]);
        }

        $duplicate = AdmissionApplication::query()
            ->where('student_id', $data['student_id'])
            ->where('admission_period_id', $period->id)
            ->whereNotIn('status', [
                AdmissionApplicationStatus::Rejected->value,
                AdmissionApplicationStatus::Withdrawn->value,
                AdmissionApplicationStatus::Cancelled->value,
            ])
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'student_id' => __('An active admission application already exists for this student in the selected admission period.'),
            ]);
        }

        $initialStatus = isset($data['status']) && $data['status'] === AdmissionApplicationStatus::Draft->value
            ? AdmissionApplicationStatus::Draft
            : AdmissionApplicationStatus::Submitted;

        return DB::transaction(function () use ($data, $period, $initialStatus, $actor): AdmissionApplication {
            $app = AdmissionApplication::query()->create([
                'application_number' => $this->numbers->generateApplicationNumber(),
                'student_id' => $data['student_id'],
                'admission_period_id' => $period->id,
                'academic_year_id' => $period->academic_year_id,
                'branch_id' => $period->branch_id,
                'requested_grade_level_id' => $data['requested_grade_level_id'],
                'application_date' => $data['application_date'] ?? now()->toDateString(),
                'application_source' => $data['application_source'] ?? 'walk_in',
                'status' => $initialStatus,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'submitted_at' => $initialStatus === AdmissionApplicationStatus::Submitted ? now() : null,
            ]);

            AdmissionStatusHistory::query()->create([
                'admission_application_id' => $app->id,
                'old_status' => null,
                'new_status' => $initialStatus->value,
                'changed_by' => $actor->id,
                'change_reason' => 'Application created',
                'changed_at' => now(),
            ]);

            return $app;
        });
    }

    public function transitionApplication(
        AdmissionApplication $application,
        AdmissionApplicationStatus $target,
        ?string $reason,
        ?string $notes,
        User $actor,
    ): AdmissionApplication {
        $old = $application->status;

        if (! $old->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'status' => __('Invalid admission application status transition.'),
            ]);
        }

        if ($target === AdmissionApplicationStatus::Rejected && trim((string) $reason) === '') {
            throw ValidationException::withMessages([
                'reason' => __('A rejection reason is required when rejecting an admission application.'),
            ]);
        }

        return DB::transaction(function () use ($application, $old, $target, $reason, $notes, $actor): AdmissionApplication {
            $updates = ['status' => $target];
            if ($target === AdmissionApplicationStatus::Submitted && $application->submitted_at === null) {
                $updates['submitted_at'] = now();
            }

            $application->update($updates);

            AdmissionStatusHistory::query()->create([
                'admission_application_id' => $application->id,
                'old_status' => $old->value,
                'new_status' => $target->value,
                'changed_by' => $actor->id,
                'change_reason' => $reason,
                'changed_at' => now(),
            ]);

            if (in_array($target, [AdmissionApplicationStatus::Accepted, AdmissionApplicationStatus::Rejected, AdmissionApplicationStatus::Waitlisted], true)) {
                AdmissionDecision::query()->create([
                    'admission_application_id' => $application->id,
                    'decision' => $target->value,
                    'decision_date' => now()->toDateString(),
                    'reviewed_by' => $actor->id,
                    'reason' => $reason,
                    'notes' => $notes,
                ]);
            }

            // Domain rule: Accepting an application NEVER automatically creates an Enrollment.
            return $application->refresh();
        });
    }
}
