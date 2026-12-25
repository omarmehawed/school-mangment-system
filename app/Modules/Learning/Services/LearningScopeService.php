<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Attendance\Services\AttendanceScopeService;
use App\Modules\Auth\Models\Role;
use App\Modules\Learning\Models\LearningContentSet;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Collection;

/**
 * Authorization & scoping helper for Phase 12A Learning.
 * Teachers are ALWAYS resolved from Phase 07 teaching_assignments (never duplicated).
 */
final class LearningScopeService
{
    public function __construct(
        private readonly AttendanceScopeService $attendanceScope,
    ) {}

    /**
     * Returns null for school-wide admin/principal access, or list of accessible LearningSpace IDs.
     *
     * @return list<int>|null
     */
    public function accessibleSpaceIds(User $user): ?array
    {
        if ($user->hasRole(Role::SCHOOL_ADMINISTRATOR) || $user->can('learning_spaces.manage')) {
            return null;
        }

        if ($user->can('learning_content.author_all')) {
            $branchIds = $this->attendanceScope->accessibleBranchIds($user);
            if ($branchIds === null) {
                return null;
            }

            /** @var list<int> $ids */
            $ids = LearningSpace::query()
                ->whereIn('branch_id', $branchIds)
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->values()
                ->all();

            return $ids;
        }

        // Teacher / Assistant Teacher scope via Phase 07 teaching_assignments ONLY
        $teacherProfile = $this->teacherProfileFor($user);
        if ($teacherProfile !== null) {
            $assignments = TeachingAssignment::query()
                ->where('teacher_profile_id', $teacherProfile->id)
                ->where('is_active', true)
                ->get(['school_class_id', 'subject_id', 'academic_year_id']);

            if ($assignments->isEmpty()) {
                return [];
            }

            $ids = LearningSpace::query()
                ->where(static function ($q) use ($assignments): void {
                    foreach ($assignments as $a) {
                        $q->orWhere(static function ($sub) use ($a): void {
                            $sub->where('school_class_id', $a->school_class_id)
                                ->where('subject_id', $a->subject_id)
                                ->where('academic_year_id', $a->academic_year_id);
                        });
                    }
                })
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->values()
                ->all();

            return array_values($ids);
        }

        return [];
    }

    public function canAccessSpace(User $user, LearningSpace $space): bool
    {
        $ids = $this->accessibleSpaceIds($user);

        return $ids === null || in_array($space->id, $ids, true);
    }

    public function canAuthorContentSet(User $user, LearningContentSet $set): bool
    {
        if ($user->hasRole(Role::SCHOOL_ADMINISTRATOR) || $user->can('learning_content.author_all')) {
            return true;
        }

        if (! $user->can('learning_content.author')) {
            return false;
        }

        $teacherProfile = $this->teacherProfileFor($user);
        if ($teacherProfile === null) {
            return false;
        }

        return TeachingAssignment::query()
            ->where('teacher_profile_id', $teacherProfile->id)
            ->where('subject_id', $set->subject_id)
            ->where('academic_year_id', $set->academic_year_id)
            ->where('is_active', true)
            ->whereHas('schoolClass', static fn ($q) => $q->where('grade_level_id', $set->grade_level_id))
            ->exists();
    }

    public function teacherProfileFor(User $user): ?TeacherProfile
    {
        $staff = StaffProfile::query()->where('user_id', $user->id)->first();
        if ($staff === null) {
            return null;
        }

        return TeacherProfile::query()->where('staff_profile_id', $staff->id)->first();
    }

    public function activeStudentEnrollmentForUser(User $user): ?StudentEnrollment
    {
        $student = Student::query()->where('user_id', $user->id)->first();
        if ($student === null) {
            return null;
        }

        return StudentEnrollment::query()
            ->with(['student', 'schoolClass.gradeLevel', 'academicYear'])
            ->where('student_id', $student->id)
            ->where('enrollment_status', 'active')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return Collection<int, Student>
     */
    public function guardianStudentsForUser(User $user): Collection
    {
        $guardian = Guardian::query()->where('user_id', $user->id)->first();
        if ($guardian === null) {
            return collect();
        }

        return $guardian->students()
            ->with(['enrollments' => static fn ($q) => $q->where('enrollment_status', 'active')->with(['schoolClass.gradeLevel', 'academicYear'])])
            ->get();
    }
}
