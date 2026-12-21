<?php

declare(strict_types=1);

namespace App\Modules\Staff\Services;

use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\Staff\Enums\AvailabilityType;
use App\Modules\Staff\Enums\EmploymentRecordStatus;
use App\Modules\Staff\Models\EmployeeBranchAssignment;
use App\Modules\Staff\Models\EmploymentRecord;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherAvailabilityRule;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeacherSubjectSpecialization;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EmploymentHistoryService
{
    public function __construct(
        private readonly StaffAuditService $audit,
    ) {}

    /**
     * @param  array{
     *   job_position_id: int,
     *   employment_type_id: int,
     *   school_department_id?: int|null,
     *   reporting_to_staff_id?: int|null,
     *   start_date: string,
     *   end_date?: string|null,
     *   probation_start_date?: string|null,
     *   probation_end_date?: string|null,
     *   employment_status: string,
     *   termination_reason?: string|null,
     *   notes?: string|null
     * }  $data
     */
    public function createEmploymentRecord(StaffProfile $staff, array $data, User $actor): EmploymentRecord
    {
        $status = EmploymentRecordStatus::from($data['employment_status']);

        if (isset($data['end_date']) && $data['end_date'] !== '' && $data['end_date'] < $data['start_date']) {
            throw ValidationException::withMessages([
                'end_date' => __('End date must be on or after start date.'),
            ]);
        }

        if (
            isset($data['probation_start_date'], $data['probation_end_date'])
            && $data['probation_start_date'] !== ''
            && $data['probation_end_date'] !== ''
            && $data['probation_end_date'] < $data['probation_start_date']
        ) {
            throw ValidationException::withMessages([
                'probation_end_date' => __('Probation end date must be on or after probation start date.'),
            ]);
        }

        if (isset($data['reporting_to_staff_id']) && $data['reporting_to_staff_id'] === $staff->id) {
            throw ValidationException::withMessages([
                'reporting_to_staff_id' => __('An employee cannot report to themselves.'),
            ]);
        }

        return DB::transaction(function () use ($staff, $data, $status, $actor): EmploymentRecord {
            if ($status === EmploymentRecordStatus::Active) {
                $hasActive = EmploymentRecord::query()
                    ->where('staff_profile_id', $staff->id)
                    ->where('employment_status', EmploymentRecordStatus::Active->value)
                    ->exists();

                if ($hasActive) {
                    throw ValidationException::withMessages([
                        'employment_status' => __('An active employment record already exists. Close or complete the previous record before starting a new active appointment.'),
                    ]);
                }
            }

            $record = EmploymentRecord::query()->create([
                'staff_profile_id' => $staff->id,
                'job_position_id' => $data['job_position_id'],
                'employment_type_id' => $data['employment_type_id'],
                'school_department_id' => $data['school_department_id'] ?? null,
                'reporting_to_staff_id' => $data['reporting_to_staff_id'] ?? null,
                'start_date' => $data['start_date'],
                'end_date' => ($data['end_date'] ?? null) !== '' ? ($data['end_date'] ?? null) : null,
                'probation_start_date' => ($data['probation_start_date'] ?? null) !== '' ? ($data['probation_start_date'] ?? null) : null,
                'probation_end_date' => ($data['probation_end_date'] ?? null) !== '' ? ($data['probation_end_date'] ?? null) : null,
                'employment_status' => $status,
                'termination_reason' => $data['termination_reason'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->audit->log($staff, 'employment_record_created', "Created employment record #{$record->id} ({$status->value})", $actor, [
                'employment_record_id' => $record->id,
                'job_position_id' => $record->job_position_id,
            ]);

            return $record;
        });
    }

    public function transitionEmploymentRecord(
        EmploymentRecord $record,
        EmploymentRecordStatus $targetStatus,
        ?string $endDate,
        ?string $reason,
        User $actor,
    ): EmploymentRecord {
        if (! $record->employment_status->canTransitionTo($targetStatus)) {
            throw ValidationException::withMessages([
                'employment_status' => __('Invalid employment record status transition.'),
            ]);
        }

        if ($endDate !== null && $endDate !== '' && $endDate < $record->start_date->toDateString()) {
            throw ValidationException::withMessages([
                'end_date' => __('End date must be on or after start date.'),
            ]);
        }

        return DB::transaction(function () use ($record, $targetStatus, $endDate, $reason, $actor): EmploymentRecord {
            $from = $record->employment_status->value;
            $record->update([
                'employment_status' => $targetStatus,
                'end_date' => ($endDate !== null && $endDate !== '') ? $endDate : $record->end_date,
                'termination_reason' => ($reason !== null && $reason !== '') ? $reason : $record->termination_reason,
                'updated_by' => $actor->id,
            ]);

            $staff = $record->staffProfile;
            if ($staff !== null) {
                $this->audit->log($staff, 'employment_record_updated', "Employment record #{$record->id} transitioned {$from} -> {$targetStatus->value}", $actor, [
                    'employment_record_id' => $record->id,
                    'from' => $from,
                    'to' => $targetStatus->value,
                ]);
            }

            return $record->refresh();
        });
    }

    /**
     * @param  array{
     *   branch_id: int,
     *   employment_record_id?: int|null,
     *   is_primary: bool,
     *   effective_from: string,
     *   effective_to?: string|null,
     *   notes?: string|null
     * }  $data
     */
    public function createBranchAssignment(StaffProfile $staff, array $data, User $actor): EmployeeBranchAssignment
    {
        $effectiveTo = ($data['effective_to'] ?? null) !== '' ? ($data['effective_to'] ?? null) : null;

        if ($effectiveTo !== null && $effectiveTo < $data['effective_from']) {
            throw ValidationException::withMessages([
                'effective_to' => __('Effective end date must be on or after effective start date.'),
            ]);
        }

        return DB::transaction(function () use ($staff, $data, $effectiveTo, $actor): EmployeeBranchAssignment {
            if ($data['is_primary']) {
                $overlapExists = EmployeeBranchAssignment::query()
                    ->where('staff_profile_id', $staff->id)
                    ->where('is_primary', true)
                    ->where('status', 'active')
                    ->where(static function ($q) use ($data, $effectiveTo): void {
                        if ($effectiveTo !== null) {
                            $q->whereDate('effective_from', '<=', $effectiveTo);
                        }
                        $q->where(static function ($inner) use ($data): void {
                            $inner->whereNull('effective_to')
                                ->orWhereDate('effective_to', '>=', $data['effective_from']);
                        });
                    })
                    ->exists();

                if ($overlapExists) {
                    throw ValidationException::withMessages([
                        'is_primary' => __('An overlapping active primary branch assignment already exists for this employee.'),
                    ]);
                }
            }

            $assignment = EmployeeBranchAssignment::query()->create([
                'staff_profile_id' => $staff->id,
                'employment_record_id' => $data['employment_record_id'] ?? null,
                'branch_id' => $data['branch_id'],
                'is_primary' => $data['is_primary'],
                'effective_from' => $data['effective_from'],
                'effective_to' => $effectiveTo,
                'status' => 'active',
                'notes' => $data['notes'] ?? null,
            ]);

            $this->audit->log($staff, 'branch_assigned', "Assigned to branch #{$assignment->branch_id}", $actor, [
                'branch_assignment_id' => $assignment->id,
                'branch_id' => $assignment->branch_id,
                'is_primary' => $assignment->is_primary,
            ]);

            return $assignment;
        });
    }

    /**
     * @param  array{
     *   subject_id: int,
     *   grade_level_id?: int|null,
     *   educational_stage_id?: int|null,
     *   experience_years?: int|null,
     *   proficiency_level?: string|null,
     *   is_primary?: bool,
     *   notes?: string|null
     * }  $data
     */
    public function addTeacherSpecialization(TeacherProfile $teacher, array $data, User $actor): TeacherSubjectSpecialization
    {
        $gradeLevelId = $data['grade_level_id'] ?? null;
        $stageId = $data['educational_stage_id'] ?? null;

        if ($gradeLevelId !== null && $stageId !== null) {
            $grade = GradeLevel::query()->find($gradeLevelId);
            if ($grade === null || $grade->educational_stage_id !== $stageId) {
                throw ValidationException::withMessages([
                    'grade_level_id' => __('Selected grade level does not belong to the chosen educational stage.'),
                ]);
            }
        }

        $duplicate = TeacherSubjectSpecialization::query()
            ->where('teacher_profile_id', $teacher->id)
            ->where('subject_id', $data['subject_id'])
            ->when($gradeLevelId === null, static fn ($q) => $q->whereNull('grade_level_id'), static fn ($q) => $q->where('grade_level_id', $gradeLevelId))
            ->when($stageId === null, static fn ($q) => $q->whereNull('educational_stage_id'), static fn ($q) => $q->where('educational_stage_id', $stageId))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'subject_id' => __('This teacher specialization already exists.'),
            ]);
        }

        $spec = TeacherSubjectSpecialization::query()->create([
            'teacher_profile_id' => $teacher->id,
            'subject_id' => $data['subject_id'],
            'grade_level_id' => $gradeLevelId,
            'educational_stage_id' => $stageId,
            'experience_years' => $data['experience_years'] ?? null,
            'proficiency_level' => $data['proficiency_level'] ?? null,
            'is_primary' => (bool) ($data['is_primary'] ?? false),
            'notes' => $data['notes'] ?? null,
        ]);

        if ($teacher->staffProfile !== null) {
            $this->audit->log($teacher->staffProfile, 'teacher_specialization_added', "Added subject specialization #{$spec->subject_id}", $actor);
        }

        return $spec;
    }

    /**
     * @param  array{
     *   day_of_week: int,
     *   start_time: string,
     *   end_time: string,
     *   availability_type: string,
     *   effective_from?: string|null,
     *   effective_to?: string|null,
     *   notes?: string|null
     * }  $data
     */
    public function addAvailabilityRule(TeacherProfile $teacher, array $data, User $actor): TeacherAvailabilityRule
    {
        $startTime = substr($data['start_time'], 0, 5);
        $endTime = substr($data['end_time'], 0, 5);

        if ($endTime <= $startTime) {
            throw ValidationException::withMessages([
                'end_time' => __('End time must be after start time.'),
            ]);
        }

        $effectiveFrom = ($data['effective_from'] ?? null) !== '' ? ($data['effective_from'] ?? null) : null;
        $effectiveTo = ($data['effective_to'] ?? null) !== '' ? ($data['effective_to'] ?? null) : null;

        if ($effectiveFrom !== null && $effectiveTo !== null && $effectiveTo < $effectiveFrom) {
            throw ValidationException::withMessages([
                'effective_to' => __('Effective end date must be on or after effective start date.'),
            ]);
        }

        // Validate against school operating hours if configured for the teacher's primary branch
        $staff = $teacher->staffProfile;
        if ($staff !== null) {
            $schedule = SchoolSchedule::query()
                ->where('branch_id', $staff->branch_id)
                ->first() ?? SchoolSchedule::query()->first();

            if ($schedule !== null && $schedule->opening_time !== '' && $schedule->closing_time !== '') {
                $open = substr($schedule->opening_time, 0, 5);
                $close = substr($schedule->closing_time, 0, 5);
                if ($startTime < $open || $endTime > $close) {
                    throw ValidationException::withMessages([
                        'start_time' => __('Availability window must fall within school operating hours (:open - :close).', [
                            'open' => $open,
                            'close' => $close,
                        ]),
                    ]);
                }
            }
        }

        // Overlap check on same day_of_week & overlapping date range
        $overlap = TeacherAvailabilityRule::query()
            ->where('teacher_profile_id', $teacher->id)
            ->where('day_of_week', $data['day_of_week'])
            ->where('start_time', '<', $endTime.':00')
            ->where('end_time', '>', $startTime.':00')
            ->where(static function ($q) use ($effectiveFrom, $effectiveTo): void {
                if ($effectiveTo !== null) {
                    $q->where(static function ($inner) use ($effectiveTo): void {
                        $inner->whereNull('effective_from')->orWhereDate('effective_from', '<=', $effectiveTo);
                    });
                }
                if ($effectiveFrom !== null) {
                    $q->where(static function ($inner) use ($effectiveFrom): void {
                        $inner->whereNull('effective_to')->orWhereDate('effective_to', '>=', $effectiveFrom);
                    });
                }
            })
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_time' => __('This availability window overlaps an existing rule on the same day.'),
            ]);
        }

        $rule = TeacherAvailabilityRule::query()->create([
            'teacher_profile_id' => $teacher->id,
            'day_of_week' => $data['day_of_week'],
            'start_time' => $startTime,
            'end_time' => $endTime,
            'availability_type' => AvailabilityType::from($data['availability_type']),
            'effective_from' => $effectiveFrom,
            'effective_to' => $effectiveTo,
            'notes' => $data['notes'] ?? null,
        ]);

        if ($staff !== null) {
            $this->audit->log($staff, 'teacher_availability_added', "Added availability rule on day {$rule->day_of_week} ({$startTime}-{$endTime})", $actor);
        }

        return $rule;
    }
}
