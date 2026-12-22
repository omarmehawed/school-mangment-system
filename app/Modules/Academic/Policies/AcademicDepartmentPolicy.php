<?php

declare(strict_types=1);

namespace App\Modules\Academic\Policies;

use App\Models\User;
use App\Modules\Academic\Models\AcademicDepartment;

final class AcademicDepartmentPolicy
{
    public function view(User $user, AcademicDepartment $department): bool
    {
        if (! $user->can('academic_departments.view')) {
            return false;
        }

        return $this->hasDepartmentAccess($user, $department);
    }

    public function manageResponsibilities(User $user, AcademicDepartment $department): bool
    {
        if (! $user->can('academic_department_responsibilities.create') && ! $user->can('academic_department_responsibilities.update')) {
            return false;
        }

        return $this->hasDepartmentAccess($user, $department);
    }

    public function manageMembers(User $user, AcademicDepartment $department): bool
    {
        if (! $user->can('academic_department_members.manage')) {
            return false;
        }

        return $this->hasDepartmentAccess($user, $department);
    }

    private function hasDepartmentAccess(User $user, AcademicDepartment $department): bool
    {
        if ($user->isSchoolAdministrator() || $user->hasAnyRole(['Principal', 'Vice Principal', 'Academic Supervisor', 'Branch Manager'])) {
            return true;
        }

        // Department Heads only access departments they are actively assigned to head
        if ($user->hasRole('Department Head')) {
            return $department->activeHead()
                ->whereHas('teacherProfile.staffProfile', static fn ($q) => $q->where('user_id', $user->id))
                ->exists();
        }

        return true;
    }
}
