<?php

declare(strict_types=1);

namespace App\Modules\Students\Services;

use App\Models\User;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\BranchGradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Students\Enums\AdmissionApplicationStatus;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\MovementType;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Enums\TransferApprovalStatus;
use App\Modules\Students\Models\AdmissionApplication;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentEnrollmentMovement;
use App\Modules\Students\Models\StudentStatusHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EnrollmentService
{
    public function __construct(
        private readonly StudentNumberService $numbers,
    ) {}

    public function registerFromAdmission(AdmissionApplication $application, User $actor, ?string $startDate = null): StudentEnrollment
    {
        if ($application->status !== AdmissionApplicationStatus::Accepted) {
            throw ValidationException::withMessages([
                'admission_application_id' => __('Only accepted admission applications can be officially registered.'),
            ]);
        }

        /** @var Student $student */
        $student = $application->student()->firstOrFail();

        return $this->createEnrollmentRecord(
            student: $student,
            academicYearId: $application->academic_year_id,
            branchId: $application->branch_id,
            gradeLevelId: $application->requested_grade_level_id,
            source: 'admission',
            admissionApplicationId: $application->id,
            startDate: $startDate ?? now()->toDateString(),
            notes: null,
            actor: $actor,
        );
    }

    /**
     * @param  array{
     *   academic_year_id: int,
     *   branch_id: int,
     *   grade_level_id: int,
     *   start_date: string,
     *   reason: string
     * }  $data
     */
    public function directEnroll(Student $student, array $data, User $actor): StudentEnrollment
    {
        return $this->createEnrollmentRecord(
            student: $student,
            academicYearId: $data['academic_year_id'],
            branchId: $data['branch_id'],
            gradeLevelId: $data['grade_level_id'],
            source: 'direct',
            admissionApplicationId: null,
            startDate: $data['start_date'],
            notes: $data['reason'],
            actor: $actor,
        );
    }

    private function createEnrollmentRecord(
        Student $student,
        int $academicYearId,
        int $branchId,
        int $gradeLevelId,
        string $source,
        ?int $admissionApplicationId,
        string $startDate,
        ?string $notes,
        User $actor,
    ): StudentEnrollment {
        $branchGradeAvailable = BranchGradeLevel::query()
            ->where('branch_id', $branchId)
            ->where('grade_level_id', $gradeLevelId)
            ->where('is_available', true)
            ->exists();

        if (! $branchGradeAvailable) {
            throw ValidationException::withMessages([
                'grade_level_id' => __('The selected grade level is not available at the chosen branch.'),
            ]);
        }

        return DB::transaction(function () use ($student, $academicYearId, $branchId, $gradeLevelId, $source, $admissionApplicationId, $startDate, $notes, $actor): StudentEnrollment {
            $lockedStudent = Student::query()->lockForUpdate()->findOrFail($student->id);

            // EN-2: Duplicate check runs under the student row lock inside the transaction.
            $existing = StudentEnrollment::query()
                ->where('student_id', $lockedStudent->id)
                ->where('academic_year_id', $academicYearId)
                ->whereNotIn('enrollment_status', [EnrollmentStatus::Cancelled->value, EnrollmentStatus::Withdrawn->value])
                ->exists();

            if ($existing) {
                throw ValidationException::withMessages([
                    'academic_year_id' => __('This student already has an active or pending enrollment for the selected academic year.'),
                ]);
            }

            $studentUpdates = ['updated_by' => $actor->id];
            if ($lockedStudent->student_number === null) {
                $studentUpdates['student_number'] = $this->numbers->generateStudentNumber();
            }

            if ($lockedStudent->status === StudentStatus::Prospective) {
                $oldStatus = $lockedStudent->status->value;
                $studentUpdates['status'] = StudentStatus::Active;

                StudentStatusHistory::query()->create([
                    'student_id' => $lockedStudent->id,
                    'old_status' => $oldStatus,
                    'new_status' => StudentStatus::Active->value,
                    'changed_by' => $actor->id,
                    'reason' => $source === 'direct' ? 'Direct enrollment' : 'Official registration from admission',
                    'changed_at' => now(),
                ]);
            }

            $lockedStudent->update($studentUpdates);

            return StudentEnrollment::query()->create([
                'student_id' => $lockedStudent->id,
                'academic_year_id' => $academicYearId,
                'branch_id' => $branchId,
                'grade_level_id' => $gradeLevelId,
                'school_class_id' => null,
                'admission_application_id' => $admissionApplicationId,
                'enrollment_number' => $this->numbers->generateEnrollmentNumber(),
                'enrollment_source' => $source,
                'enrollment_date' => now()->toDateString(),
                'start_date' => $startDate,
                'enrollment_status' => EnrollmentStatus::Active,
                'notes' => $notes,
                'created_by' => $actor->id,
            ]);
        });
    }

    public function placeInClass(
        StudentEnrollment $enrollment,
        SchoolClass $class,
        User $actor,
        bool $overrideCapacity = false,
        ?string $overrideReason = null,
    ): StudentEnrollment {
        return DB::transaction(function () use ($enrollment, $class, $actor, $overrideCapacity, $overrideReason): StudentEnrollment {
            $lockedClass = SchoolClass::query()->lockForUpdate()->findOrFail($class->id);
            $this->assertClassCompatible($enrollment, $lockedClass);

            if ($enrollment->school_class_id === $lockedClass->id) {
                return $enrollment;
            }

            $occupied = StudentEnrollment::query()
                ->where('school_class_id', $lockedClass->id)
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->count();

            if ($occupied >= $lockedClass->capacity) {
                if (! $overrideCapacity || ! $actor->can('enrollments.override_capacity') || trim((string) $overrideReason) === '') {
                    throw ValidationException::withMessages([
                        'school_class_id' => __('The selected class has reached its maximum capacity (:cap).', ['cap' => $lockedClass->capacity]),
                    ]);
                }
            }

            $previousClassId = $enrollment->school_class_id;
            $enrollment->update(['school_class_id' => $lockedClass->id]);

            if ($previousClassId !== null || $occupied >= $lockedClass->capacity) {
                StudentEnrollmentMovement::query()->create([
                    'student_enrollment_id' => $enrollment->id,
                    'movement_type' => MovementType::ClassTransfer,
                    'from_branch_id' => $enrollment->branch_id,
                    'to_branch_id' => $enrollment->branch_id,
                    'from_grade_level_id' => $enrollment->grade_level_id,
                    'to_grade_level_id' => $enrollment->grade_level_id,
                    'from_school_class_id' => $previousClassId,
                    'to_school_class_id' => $lockedClass->id,
                    'effective_date' => now()->toDateString(),
                    'reason' => $overrideReason ?: 'Class placement updated',
                    'requested_by' => $actor->id,
                    'approved_by' => $actor->id,
                    'approval_status' => TransferApprovalStatus::Approved,
                ]);
            }

            return $enrollment->refresh();
        });
    }

    /**
     * @param  list<int>  $enrollmentIds
     */
    public function bulkPlaceInClass(array $enrollmentIds, SchoolClass $class, User $actor): int
    {
        return DB::transaction(function () use ($enrollmentIds, $class, $actor): int {
            $lockedClass = SchoolClass::query()->lockForUpdate()->findOrFail($class->id);

            $enrollments = StudentEnrollment::query()
                ->whereIn('id', $enrollmentIds)
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->get();

            $toAssign = [];
            foreach ($enrollments as $enrollment) {
                $this->assertClassCompatible($enrollment, $lockedClass);
                if ($enrollment->school_class_id !== $lockedClass->id) {
                    $toAssign[] = $enrollment;
                }
            }

            $occupied = StudentEnrollment::query()
                ->where('school_class_id', $lockedClass->id)
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->count();

            $available = max(0, $lockedClass->capacity - $occupied);
            if (count($toAssign) > $available) {
                throw ValidationException::withMessages([
                    'enrollment_ids' => __('Selected students (:count) exceed available class capacity (:avail).', [
                        'count' => count($toAssign),
                        'avail' => $available,
                    ]),
                ]);
            }

            foreach ($toAssign as $enrollment) {
                $previousClassId = $enrollment->school_class_id;
                $enrollment->update(['school_class_id' => $lockedClass->id]);

                if ($previousClassId !== null) {
                    StudentEnrollmentMovement::query()->create([
                        'student_enrollment_id' => $enrollment->id,
                        'movement_type' => MovementType::ClassTransfer,
                        'from_branch_id' => $enrollment->branch_id,
                        'to_branch_id' => $enrollment->branch_id,
                        'from_grade_level_id' => $enrollment->grade_level_id,
                        'to_grade_level_id' => $enrollment->grade_level_id,
                        'from_school_class_id' => $previousClassId,
                        'to_school_class_id' => $lockedClass->id,
                        'effective_date' => now()->toDateString(),
                        'reason' => 'Bulk class placement',
                        'requested_by' => $actor->id,
                        'approved_by' => $actor->id,
                        'approval_status' => TransferApprovalStatus::Approved,
                    ]);
                }
            }

            return count($toAssign);
        });
    }

    /**
     * @param  array{
     *   movement_type: string,
     *   to_branch_id?: int|null,
     *   to_school_class_id?: int|null,
     *   effective_date: string,
     *   reason: string,
     *   notes?: string|null
     * }  $data
     */
    public function requestTransfer(StudentEnrollment $enrollment, array $data, User $actor): StudentEnrollmentMovement
    {
        $type = MovementType::from($data['movement_type']);
        $toBranchId = $type === MovementType::BranchTransfer
            ? (int) ($data['to_branch_id'] ?? 0)
            : $enrollment->branch_id;
        $toClassId = isset($data['to_school_class_id']) ? (int) $data['to_school_class_id'] : null;

        if ($type === MovementType::BranchTransfer) {
            $available = BranchGradeLevel::query()
                ->where('branch_id', $toBranchId)
                ->where('grade_level_id', $enrollment->grade_level_id)
                ->where('is_available', true)
                ->exists();

            if (! $available) {
                throw ValidationException::withMessages([
                    'to_branch_id' => __('The student grade level is not available at the target branch.'),
                ]);
            }
        }

        if ($toClassId !== null) {
            /** @var SchoolClass $targetClass */
            $targetClass = SchoolClass::query()->findOrFail($toClassId);
            if (
                $targetClass->academic_year_id !== $enrollment->academic_year_id
                || $targetClass->branch_id !== $toBranchId
                || $targetClass->grade_level_id !== $enrollment->grade_level_id
            ) {
                throw ValidationException::withMessages([
                    'to_school_class_id' => __('Target class must match the enrollment academic year, target branch, and grade level.'),
                ]);
            }
        }

        return StudentEnrollmentMovement::query()->create([
            'student_enrollment_id' => $enrollment->id,
            'movement_type' => $type,
            'from_branch_id' => $enrollment->branch_id,
            'to_branch_id' => $toBranchId,
            'from_grade_level_id' => $enrollment->grade_level_id,
            'to_grade_level_id' => $enrollment->grade_level_id, // Ordinary transfers NEVER silently promote grade level
            'from_school_class_id' => $enrollment->school_class_id,
            'to_school_class_id' => $toClassId,
            'effective_date' => $data['effective_date'],
            'reason' => $data['reason'],
            'requested_by' => $actor->id,
            'approval_status' => TransferApprovalStatus::Pending,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function approveTransfer(StudentEnrollmentMovement $movement, User $actor): StudentEnrollmentMovement
    {
        if ($movement->approval_status !== TransferApprovalStatus::Pending) {
            throw ValidationException::withMessages([
                'approval_status' => __('Only pending transfer requests can be approved.'),
            ]);
        }

        return DB::transaction(function () use ($movement, $actor): StudentEnrollmentMovement {
            /** @var StudentEnrollment $enrollment */
            $enrollment = $movement->enrollment()->lockForUpdate()->firstOrFail();

            if ($movement->to_school_class_id !== null) {
                $targetClass = SchoolClass::query()->lockForUpdate()->findOrFail($movement->to_school_class_id);
                $occupied = StudentEnrollment::query()
                    ->where('school_class_id', $targetClass->id)
                    ->where('enrollment_status', EnrollmentStatus::Active->value)
                    ->count();

                if ($occupied >= $targetClass->capacity) {
                    throw ValidationException::withMessages([
                        'to_school_class_id' => __('Target class has reached maximum capacity.'),
                    ]);
                }
            }

            $enrollment->update([
                'branch_id' => $movement->to_branch_id ?? $enrollment->branch_id,
                'school_class_id' => $movement->to_school_class_id,
            ]);

            $movement->update([
                'approval_status' => TransferApprovalStatus::Approved,
                'approved_by' => $actor->id,
            ]);

            return $movement->refresh();
        });
    }

    public function rejectTransfer(StudentEnrollmentMovement $movement, string $reason, User $actor): StudentEnrollmentMovement
    {
        if ($movement->approval_status !== TransferApprovalStatus::Pending) {
            throw ValidationException::withMessages([
                'approval_status' => __('Only pending transfer requests can be rejected.'),
            ]);
        }

        $movement->update([
            'approval_status' => TransferApprovalStatus::Rejected,
            'approved_by' => $actor->id,
            'notes' => $reason,
        ]);

        return $movement->refresh();
    }

    private function assertClassCompatible(StudentEnrollment $enrollment, SchoolClass $class): void
    {
        if ($class->status !== RecordStatus::Active) {
            throw ValidationException::withMessages([
                'school_class_id' => __('The selected class is not active.'),
            ]);
        }

        if ($class->academic_year_id !== $enrollment->academic_year_id) {
            throw ValidationException::withMessages([
                'school_class_id' => __('Class academic year does not match the student enrollment academic year.'),
            ]);
        }

        if ($class->branch_id !== $enrollment->branch_id) {
            throw ValidationException::withMessages([
                'school_class_id' => __('Class branch does not match the student enrollment branch.'),
            ]);
        }

        if ($class->grade_level_id !== $enrollment->grade_level_id) {
            throw ValidationException::withMessages([
                'school_class_id' => __('Class grade level does not match the student enrollment grade level.'),
            ]);
        }
    }
}
