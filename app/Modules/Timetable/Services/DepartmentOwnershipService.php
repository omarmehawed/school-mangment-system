<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Services;

use App\Models\User;
use App\Modules\Academic\Models\AcademicDepartmentHead;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Models\Role;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Timetable\Models\TimetableEntry;

/**
 * Enforces Academic Department ownership for Timetable Builder & Teacher Allocation.
 *
 * - Supervisory admins (Super Admin or users with `timetables.override_department`) can manage any department.
 * - Academic Department Heads can view the full timetable, but may only create/edit/delete
 *   assignments and entries belonging to their own managed academic department(s).
 */
final class DepartmentOwnershipService
{
    public function isSupervisoryAdmin(User $user): bool
    {
        return $user->hasRole(Role::SCHOOL_ADMINISTRATOR)
            || $user->can('timetables.override_department');
    }

    /**
     * Returns the list of academic_department_id values actively headed by this user.
     *
     * @return list<int>
     */
    public function managedDepartmentIds(User $user): array
    {
        $staffProfile = StaffProfile::query()
            ->where('user_id', $user->id)
            ->first();

        if (! $staffProfile) {
            return [];
        }

        $teacherProfile = TeacherProfile::query()
            ->where('staff_profile_id', $staffProfile->id)
            ->first();

        if (! $teacherProfile) {
            return [];
        }

        /** @var list<int> $ids */
        $ids = AcademicDepartmentHead::query()
            ->where('teacher_profile_id', $teacherProfile->id)
            ->where('is_active', true)
            ->pluck('academic_department_id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        return $ids;
    }

    public function canManageDepartment(User $user, ?int $academicDepartmentId): bool
    {
        if ($this->isSupervisoryAdmin($user)) {
            return true;
        }

        if ($academicDepartmentId === null) {
            return false;
        }

        return in_array($academicDepartmentId, $this->managedDepartmentIds($user), true);
    }

    public function canManageSubject(User $user, Subject $subject): bool
    {
        return $this->canManageDepartment($user, $subject->academic_department_id);
    }

    public function canManageEntry(User $user, TimetableEntry $entry): bool
    {
        if ($this->isSupervisoryAdmin($user)) {
            return true;
        }

        $deptId = $entry->academic_department_id ?? $entry->subject?->academic_department_id;

        return $this->canManageDepartment($user, $deptId);
    }
}
