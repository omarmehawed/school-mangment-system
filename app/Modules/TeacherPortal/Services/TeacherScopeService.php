<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Services;

use App\Models\User;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Staff\Models\EmployeeBranchAssignment;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\TeacherPortal\Models\TeacherNote;
use App\Modules\TeacherPortal\Models\TeacherRequest;
use App\Modules\TeacherPortal\Models\TeacherTask;
use Illuminate\Database\Eloquent\Collection;

/**
 * Resolves a teacher's authorized scope from Phase 07 teaching assignments
 * and enforces strict IDOR authorization across students, classes, subjects,
 * notes, and operational requests.
 */
final class TeacherScopeService
{
    public function resolveStaffProfile(User $user): ?StaffProfile
    {
        return StaffProfile::query()
            ->with(['branch'])
            ->where('user_id', $user->id)
            ->first();
    }

    public function resolveTeacherProfile(?StaffProfile $staffProfile): ?TeacherProfile
    {
        if ($staffProfile === null) {
            return null;
        }

        return TeacherProfile::query()
            ->with('academicDepartment')
            ->where('staff_profile_id', $staffProfile->id)
            ->first();
    }

    /**
     * @return array{
     *     staff_profile: StaffProfile|null,
     *     teacher_profile: TeacherProfile|null,
     *     branch_ids: list<int>,
     *     academic_year_ids: list<int>,
     *     subject_ids: list<int>,
     *     school_class_ids: list<int>,
     *     student_ids: list<int>,
     *     assignments: Collection<int, TeachingAssignment>
     * }
     */
    public function resolveScope(User $user, ?int $academicYearId = null): array
    {
        $staffProfile = $this->resolveStaffProfile($user);
        $teacherProfile = $this->resolveTeacherProfile($staffProfile);

        $activeYearId = $academicYearId ?? AcademicYear::query()->where('is_current', true)->value('id');

        /** @var Collection<int, TeachingAssignment> $assignments */
        $assignments = new Collection;

        if ($teacherProfile !== null) {
            $query = TeachingAssignment::query()
                ->with(['subject.academicDepartment', 'schoolClass.gradeLevel', 'schoolClass.branch', 'academicYear'])
                ->where('teacher_profile_id', $teacherProfile->id)
                ->where('is_active', true);

            if ($activeYearId !== null) {
                $query->where('academic_year_id', (int) $activeYearId);
            }

            $assignments = $query->get();
        }

        $branchIds = [];
        if ($staffProfile !== null) {
            $branchIds[] = (int) $staffProfile->branch_id;

            $assignedBranches = EmployeeBranchAssignment::query()
                ->where('staff_profile_id', $staffProfile->id)
                ->where('status', 'active')
                ->pluck('branch_id')
                ->all();

            foreach ($assignedBranches as $branchId) {
                $branchIds[] = (int) $branchId;
            }
        }

        $academicYearIds = [];
        $subjectIds = [];
        $schoolClassIds = [];

        foreach ($assignments as $assignment) {
            $subjectIds[] = (int) $assignment->subject_id;
            $schoolClassIds[] = (int) $assignment->school_class_id;
            $academicYearIds[] = (int) $assignment->academic_year_id;

            if ($assignment->schoolClass !== null) {
                $branchIds[] = (int) $assignment->schoolClass->branch_id;
            }
        }

        $branchIds = array_values(array_unique(array_filter($branchIds, static fn (int $id): bool => $id > 0)));
        $academicYearIds = array_values(array_unique(array_filter($academicYearIds, static fn (int $id): bool => $id > 0)));
        $subjectIds = array_values(array_unique(array_filter($subjectIds, static fn (int $id): bool => $id > 0)));
        $schoolClassIds = array_values(array_unique(array_filter($schoolClassIds, static fn (int $id): bool => $id > 0)));

        if ($academicYearIds === []) {
            $currentYearId = AcademicYear::query()->where('is_current', true)->value('id');
            if ($currentYearId !== null) {
                $academicYearIds[] = (int) $currentYearId;
            }
        }

        $studentIds = [];
        if ($schoolClassIds !== []) {
            $rawStudentIds = StudentEnrollment::query()
                ->whereIn('school_class_id', $schoolClassIds)
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->distinct()
                ->pluck('student_id')
                ->all();

            $studentIds = array_values(array_map(static fn (mixed $id): int => (int) $id, $rawStudentIds));
        }

        return [
            'staff_profile' => $staffProfile,
            'teacher_profile' => $teacherProfile,
            'branch_ids' => $branchIds,
            'academic_year_ids' => $academicYearIds,
            'subject_ids' => $subjectIds,
            'school_class_ids' => $schoolClassIds,
            'student_ids' => $studentIds,
            'assignments' => $assignments,
        ];
    }

    /**
     * @return array{
     *     staff_profile: StaffProfile|null,
     *     teacher_profile: TeacherProfile|null,
     *     branch_ids: list<int>,
     *     academic_year_ids: list<int>,
     *     subject_ids: list<int>,
     *     school_class_ids: list<int>,
     *     student_ids: list<int>,
     *     assignments: Collection<int, TeachingAssignment>
     * }
     */
    public function assertCanAccessStudent(User $user, int $studentId): array
    {
        $scope = $this->resolveScope($user);

        if (! in_array($studentId, $scope['student_ids'], true)) {
            abort(403, 'You are not authorized to access this student record.');
        }

        return $scope;
    }

    /**
     * @return array{
     *     staff_profile: StaffProfile|null,
     *     teacher_profile: TeacherProfile|null,
     *     branch_ids: list<int>,
     *     academic_year_ids: list<int>,
     *     subject_ids: list<int>,
     *     school_class_ids: list<int>,
     *     student_ids: list<int>,
     *     assignments: Collection<int, TeachingAssignment>
     * }
     */
    public function assertCanAccessClass(User $user, int $schoolClassId): array
    {
        $scope = $this->resolveScope($user);

        if (! in_array($schoolClassId, $scope['school_class_ids'], true)) {
            abort(403, 'You are not authorized to access this class.');
        }

        return $scope;
    }

    /**
     * @return array{
     *     staff_profile: StaffProfile|null,
     *     teacher_profile: TeacherProfile|null,
     *     branch_ids: list<int>,
     *     academic_year_ids: list<int>,
     *     subject_ids: list<int>,
     *     school_class_ids: list<int>,
     *     student_ids: list<int>,
     *     assignments: Collection<int, TeachingAssignment>
     * }
     */
    public function assertCanAccessSubject(User $user, int $subjectId): array
    {
        $scope = $this->resolveScope($user);

        if (! in_array($subjectId, $scope['subject_ids'], true)) {
            abort(403, 'You are not authorized to access this subject.');
        }

        return $scope;
    }

    public function requireStaffProfile(User $user): StaffProfile
    {
        $staffProfile = $this->resolveStaffProfile($user);

        if ($staffProfile === null) {
            abort(403, 'A linked staff profile is required to perform this action.');
        }

        return $staffProfile;
    }

    public function assertOwnsNote(User $user, TeacherNote $note): StaffProfile
    {
        $staffProfile = $this->requireStaffProfile($user);

        if ((int) $note->staff_profile_id !== (int) $staffProfile->id) {
            abort(403, 'You are not authorized to manage this teacher note.');
        }

        return $staffProfile;
    }

    public function assertOwnsRequest(User $user, TeacherRequest $teacherRequest): StaffProfile
    {
        $staffProfile = $this->requireStaffProfile($user);

        if ((int) $teacherRequest->staff_profile_id !== (int) $staffProfile->id) {
            abort(403, 'You are not authorized to access this teacher request.');
        }

        return $staffProfile;
    }

    public function assertOwnsTask(User $user, TeacherTask $task): void
    {
        if ((int) $task->teacher_user_id !== (int) $user->id) {
            abort(403, 'You are not authorized to manage this teacher task.');
        }
    }
}
