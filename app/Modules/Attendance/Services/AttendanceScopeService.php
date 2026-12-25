<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Staff\Models\FloorSupervisorAssignment;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\StudentGuardian;

/**
 * Centralizes role-based authorization scopes for Attendance & Floor Supervision.
 */
final class AttendanceScopeService
{
    public function hasSchoolWideAccess(User $user): bool
    {
        return $user->isSchoolAdministrator()
            || $user->hasRole(['Principal', 'Student Affairs Officer']);
    }

    /**
     * Returns branch_ids accessible to a Branch Manager (or null if school-wide).
     *
     * @return list<int>|null
     */
    public function accessibleBranchIds(User $user): ?array
    {
        if ($this->hasSchoolWideAccess($user)) {
            return null;
        }

        $staff = StaffProfile::query()->where('user_id', $user->id)->first();
        if ($staff !== null && $staff->branch_id) {
            return [(int) $staff->branch_id];
        }

        return [];
    }

    /**
     * Returns school_class_ids the user can record/view attendance for on a given date,
     * or null if unrestricted (school-wide).
     *
     * @return list<int>|null
     */
    public function accessibleClassIds(User $user, \DateTimeInterface|string $date): ?array
    {
        if ($this->hasSchoolWideAccess($user)) {
            return null;
        }

        if ($user->hasRole(['Branch Manager', 'Vice Principal'])) {
            $branchIds = $this->accessibleBranchIds($user) ?? [];
            if ($branchIds === []) {
                return [];
            }

            /** @var list<int> $ids */
            $ids = SchoolClass::query()
                ->whereIn('branch_id', $branchIds)
                ->where('status', 'active')
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->values()
                ->all();

            return $ids;
        }

        $classIds = [];

        // Floor Supervisor scope (Phase 07 reusable helper)
        $dateString = $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : $date;
        $supervised = FloorSupervisorAssignment::supervisedClassIdsForUserOnDate($user->id, $dateString);
        array_push($classIds, ...$supervised);

        // Teacher scope (Phase 07 TeachingAssignment)
        $staff = StaffProfile::query()->where('user_id', $user->id)->first();
        if ($staff !== null) {
            $teacher = TeacherProfile::query()->where('staff_profile_id', $staff->id)->first();
            if ($teacher !== null) {
                $taught = TeachingAssignment::query()
                    ->where('teacher_profile_id', $teacher->id)
                    ->where('is_active', true)
                    ->pluck('school_class_id')
                    ->map(static fn ($id): int => (int) $id)
                    ->all();
                array_push($classIds, ...$taught);
            }
        }

        return array_values(array_unique($classIds));
    }

    public function canAccessClass(User $user, int $schoolClassId, \DateTimeInterface|string $date): bool
    {
        $allowed = $this->accessibleClassIds($user, $date);
        if ($allowed === null) {
            return true;
        }

        return in_array($schoolClassId, $allowed, true);
    }

    /**
     * Returns student_ids belonging to a Guardian user account.
     *
     * @return list<int>
     */
    public function guardianStudentIds(User $user): array
    {
        $guardian = Guardian::query()->where('user_id', $user->id)->first();
        if ($guardian === null) {
            return [];
        }

        /** @var list<int> $ids */
        $ids = StudentGuardian::query()
            ->where('guardian_id', $guardian->id)
            ->pluck('student_id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        return $ids;
    }
}
