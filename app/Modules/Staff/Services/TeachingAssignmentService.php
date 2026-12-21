<?php

declare(strict_types=1);

namespace App\Modules\Staff\Services;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\SubjectOffering;
use App\Modules\Staff\Models\ClassTeacherAssignment;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class TeachingAssignmentService
{
    public function __construct(
        private readonly StaffAuditService $audit,
    ) {}

    /**
     * @param  array{
     *   teacher_profile_id: int,
     *   subject_id: int,
     *   school_class_id: int,
     *   academic_year_id: int,
     *   academic_term_id?: int|null,
     *   weekly_periods?: int|null,
     *   is_co_teacher?: bool,
     *   effective_from: string,
     *   effective_to?: string|null,
     *   notes?: string|null,
     *   override_subject_rule?: bool,
     *   allow_cross_branch?: bool
     * }  $data
     */
    public function assign(array $data, User $actor): TeachingAssignment
    {
        $teacher = TeacherProfile::query()->with(['staffProfile', 'teachableSubjects:id'])->findOrFail($data['teacher_profile_id']);
        $schoolClass = SchoolClass::query()->findOrFail($data['school_class_id']);
        $staff = $teacher->staffProfile;

        if ($staff === null) {
            throw ValidationException::withMessages(['teacher_profile_id' => __('Teacher profile is missing a staff record.')]);
        }

        // 1. Branch compatibility
        $allowCrossBranch = (bool) ($data['allow_cross_branch'] ?? false) && $actor->isSchoolAdministrator();
        if (! $allowCrossBranch && $staff->branch_id !== $schoolClass->branch_id) {
            throw ValidationException::withMessages([
                'school_class_id' => __('Teacher branch does not match the selected class branch.'),
            ]);
        }

        // 2. Subject offered for the class's grade level in this year/branch
        $offeringExists = SubjectOffering::query()
            ->where('academic_year_id', $data['academic_year_id'])
            ->where('branch_id', $schoolClass->branch_id)
            ->where('grade_level_id', $schoolClass->grade_level_id)
            ->where('subject_id', $data['subject_id'])
            ->where('status', 'active')
            ->exists();

        if (! $offeringExists) {
            throw ValidationException::withMessages([
                'subject_id' => __('Selected subject is not offered for this class grade level and branch in the chosen academic year.'),
            ]);
        }

        // 3. Teachable subjects rule (unless override permission explicitly used)
        $canTeach = $teacher->teachableSubjects->contains('id', $data['subject_id']);
        $override = (bool) ($data['override_subject_rule'] ?? false);
        if (! $canTeach) {
            if (! $override || ! $actor->can('teaching_assignments.override_subject_rule')) {
                throw ValidationException::withMessages([
                    'subject_id' => __('This subject is not in the teacher\'s teachable subjects list.'),
                ]);
            }
        }

        // 4. Duplicate active assignment check
        $duplicate = TeachingAssignment::query()
            ->where('teacher_profile_id', $teacher->id)
            ->where('subject_id', $data['subject_id'])
            ->where('school_class_id', $schoolClass->id)
            ->where('academic_year_id', $data['academic_year_id'])
            ->where('is_active', true)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'subject_id' => __('An active teaching assignment already exists for this teacher, subject, class, and academic year.'),
            ]);
        }

        // 5. Single primary teacher per subject + class + year unless co-teaching
        $isCoTeacher = (bool) ($data['is_co_teacher'] ?? false);
        if (! $isCoTeacher) {
            $primaryExists = TeachingAssignment::query()
                ->where('subject_id', $data['subject_id'])
                ->where('school_class_id', $schoolClass->id)
                ->where('academic_year_id', $data['academic_year_id'])
                ->where('is_active', true)
                ->where('is_co_teacher', false)
                ->exists();

            if ($primaryExists) {
                throw ValidationException::withMessages([
                    'is_co_teacher' => __('Another primary teacher is already assigned to this subject and class. Enable co-teaching to assign a second teacher.'),
                ]);
            }
        }

        return DB::transaction(function () use ($data, $teacher, $staff, $isCoTeacher, $actor): TeachingAssignment {
            $assignment = TeachingAssignment::query()->create([
                'teacher_profile_id' => $teacher->id,
                'subject_id' => $data['subject_id'],
                'school_class_id' => $data['school_class_id'],
                'academic_year_id' => $data['academic_year_id'],
                'academic_term_id' => $data['academic_term_id'] ?? null,
                'weekly_periods' => $data['weekly_periods'] ?? null,
                'is_co_teacher' => $isCoTeacher,
                'is_active' => true,
                'effective_from' => $data['effective_from'],
                'effective_to' => $data['effective_to'] ?? null,
                'assigned_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->audit->log($staff, 'teaching_assignment_created', 'Assigned teaching subject to class', $actor, [
                'assignment_id' => $assignment->id,
                'subject_id' => $assignment->subject_id,
                'school_class_id' => $assignment->school_class_id,
                'is_co_teacher' => $isCoTeacher,
            ]);

            return $assignment;
        });
    }

    /**
     * Preserves assignment history by closing the existing assignment and opening a new one.
     */
    public function close(TeachingAssignment $assignment, ?string $effectiveTo, User $actor): TeachingAssignment
    {
        return DB::transaction(function () use ($assignment, $effectiveTo, $actor): TeachingAssignment {
            $assignment->update([
                'is_active' => false,
                'effective_to' => $effectiveTo ?? now()->toDateString(),
            ]);

            $staff = $assignment->teacherProfile?->staffProfile;
            if ($staff !== null) {
                $this->audit->log($staff, 'teaching_assignment_ended', 'Closed teaching assignment', $actor, [
                    'assignment_id' => $assignment->id,
                ]);
            }

            return $assignment->refresh();
        });
    }

    public function assignClassTeacher(
        int $schoolClassId,
        int $teacherProfileId,
        int $academicYearId,
        string $effectiveFrom,
        User $actor,
        ?string $notes = null,
    ): ClassTeacherAssignment {
        $teacher = TeacherProfile::query()->with('staffProfile')->findOrFail($teacherProfileId);
        $schoolClass = SchoolClass::query()->findOrFail($schoolClassId);

        if ($teacher->staffProfile !== null && ! $actor->isSchoolAdministrator() && $teacher->staffProfile->branch_id !== $schoolClass->branch_id) {
            throw ValidationException::withMessages([
                'teacher_profile_id' => __('Teacher branch does not match the selected class branch.'),
            ]);
        }

        return DB::transaction(function () use ($schoolClassId, $teacher, $academicYearId, $effectiveFrom, $actor, $notes): ClassTeacherAssignment {
            // Close previous active class teacher for this class/year (preserves history)
            ClassTeacherAssignment::query()
                ->where('school_class_id', $schoolClassId)
                ->where('academic_year_id', $academicYearId)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'effective_to' => now()->toDateString(),
                ]);

            $record = ClassTeacherAssignment::query()->create([
                'school_class_id' => $schoolClassId,
                'teacher_profile_id' => $teacher->id,
                'academic_year_id' => $academicYearId,
                'effective_from' => $effectiveFrom,
                'is_active' => true,
                'assigned_by' => $actor->id,
                'notes' => $notes,
            ]);

            if ($teacher->staffProfile !== null) {
                $this->audit->log($teacher->staffProfile, 'class_teacher_assigned', 'Assigned as Class Teacher', $actor, [
                    'school_class_id' => $schoolClassId,
                    'academic_year_id' => $academicYearId,
                ]);
            }

            return $record;
        });
    }
}
