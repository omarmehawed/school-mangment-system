<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Models\Role;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\SchoolDepartment;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Modules\Staff\Models\FloorSupervisorAssignment;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Centralized fail-closed authorization scope engine.
 *
 * Works uniformly for the 4 core personas (Admin, Teacher, Student, Parent)
 * AND any Admin-defined custom functional role (e.g. Accountant, Admissions Clerk,
 * Branch Coordinator) based on role scope + permissions rather than hardcoded role names.
 */
final class AuthorizationScopeService
{
    public function effectiveScope(User $user): AuthorizationScope
    {
        if ($user->isSchoolAdministrator()) {
            return AuthorizationScope::SchoolWide;
        }

        $scopes = $user->roles()
            ->where('is_active', true)
            ->pluck('scope')
            ->map(static fn (mixed $scope): ?AuthorizationScope => $scope instanceof AuthorizationScope
                ? $scope
                : AuthorizationScope::tryFrom((string) $scope))
            ->filter()
            ->values();

        if ($scopes->contains(AuthorizationScope::SchoolWide)) {
            return AuthorizationScope::SchoolWide;
        }

        if ($scopes->contains(AuthorizationScope::BranchScoped)) {
            return AuthorizationScope::BranchScoped;
        }

        return AuthorizationScope::ClassScoped;
    }

    /**
     * @return list<int>
     */
    public function assignedBranchIds(User $user): array
    {
        $ids = [];

        if (Schema::hasTable('user_branch_assignments')) {
            $ids = array_merge(
                $ids,
                DB::table('user_branch_assignments')
                    ->where('user_id', $user->id)
                    ->pluck('branch_id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->all(),
            );
        }

        if (Schema::hasTable('staff_profiles')) {
            $staffProfile = DB::table('staff_profiles')
                ->where('user_id', $user->id)
                ->first(['id', 'branch_id']);

            if ($staffProfile !== null) {
                if ($staffProfile->branch_id !== null) {
                    $ids[] = (int) $staffProfile->branch_id;
                }

                if (Schema::hasTable('employee_branch_assignments')) {
                    $ids = array_merge(
                        $ids,
                        DB::table('employee_branch_assignments')
                            ->where('staff_profile_id', $staffProfile->id)
                            ->where('status', 'active')
                            ->pluck('branch_id')
                            ->map(static fn (mixed $id): int => (int) $id)
                            ->all(),
                    );
                }
            }
        }

        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }

    /**
     * @return list<int>
     */
    public function assignedClassIds(User $user, ?int $academicYearId = null): array
    {
        $yearId = $academicYearId ?? $this->resolveActiveAcademicYearId();

        $classIds = [];
        if (Schema::hasTable('teaching_assignments') && Schema::hasTable('teacher_profiles') && Schema::hasTable('staff_profiles')) {
            $query = DB::table('teaching_assignments')
                ->join('teacher_profiles', 'teacher_profiles.id', '=', 'teaching_assignments.teacher_profile_id')
                ->join('staff_profiles', 'staff_profiles.id', '=', 'teacher_profiles.staff_profile_id')
                ->where('staff_profiles.user_id', $user->id)
                ->where('teaching_assignments.is_active', true);

            if ($yearId !== null) {
                $query->where('teaching_assignments.academic_year_id', $yearId);
            }

            $classIds = $query
                ->pluck('teaching_assignments.school_class_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        $supervisedIds = Schema::hasTable('floor_supervisor_assignments')
            ? FloorSupervisorAssignment::supervisedClassIdsForUserOnDate($user->id, now()->toDateString())
            : [];

        return array_values(array_unique(array_merge($classIds, $supervisedIds)));
    }

    /**
     * Apply fail-closed student visibility scope to a Student query.
     *
     * @param  Builder<Student>  $query
     * @return Builder<Student>
     */
    public function applyStudentScope(Builder $query, User $user, ?int $academicYearId = null): Builder
    {
        $scope = $this->effectiveScope($user);

        if ($scope === AuthorizationScope::SchoolWide) {
            return $query;
        }

        // Self-service Student persona without broader administrative permissions
        if ($user->hasRole('Student') && ! $user->can('students.view')) {
            return $query->where('user_id', $user->id);
        }

        // Self-service Parent persona without broader administrative permissions
        if ($user->hasRole('Parent') && ! $user->can('students.view')) {
            return $query->whereHas('guardianLinks', static function (Builder $q) use ($user): void {
                $q->whereNull('effective_to')
                    ->whereHas('guardian', static fn (Builder $g) => $g->where('user_id', $user->id));
            });
        }

        if ($scope === AuthorizationScope::BranchScoped) {
            $branchIds = $this->assignedBranchIds($user);
            if ($branchIds === []) {
                // Fail closed: branch-scoped user without assigned branches sees no students
                return $query->whereRaw('1 = 0');
            }

            return $query->where(static function (Builder $sub) use ($branchIds): void {
                $sub->whereHas('enrollments', static fn (Builder $e) => $e->whereIn('branch_id', $branchIds))
                    ->orWhereHas('admissionApplications', static fn (Builder $a) => $a->whereIn('branch_id', $branchIds));
            });
        }

        // Class-scoped (Teachers, Floor Supervisors, or custom class-scoped functional roles)
        $allowedClassIds = $this->assignedClassIds($user, $academicYearId);
        if ($allowedClassIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('enrollments', static function (Builder $e) use ($allowedClassIds, $academicYearId): void {
            $e->whereIn('school_class_id', $allowedClassIds);
            if ($academicYearId !== null) {
                $e->where('academic_year_id', $academicYearId);
            }
        });
    }

    /**
     * Apply fail-closed staff visibility scope to a StaffProfile query.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function applyStaffScope(Builder $query, User $user): Builder
    {
        $scope = $this->effectiveScope($user);

        if ($scope === AuthorizationScope::SchoolWide) {
            return $query;
        }

        // Department head scoped to their department + self
        if (Schema::hasTable('school_departments')) {
            $deptIds = SchoolDepartment::query()
                ->where('head_user_id', $user->id)
                ->pluck('id')
                ->all();

            if ($deptIds !== []) {
                return $query->where(static function (Builder $sub) use ($deptIds, $user): void {
                    $sub->whereIn('school_department_id', $deptIds)
                        ->orWhere('user_id', $user->id);
                });
            }
        }

        if ($scope === AuthorizationScope::BranchScoped) {
            $branchIds = $this->assignedBranchIds($user);
            if ($branchIds === []) {
                // Fail closed to own profile only
                return $query->where('user_id', $user->id);
            }

            return $query->whereIn('branch_id', $branchIds);
        }

        return $query->where('user_id', $user->id);
    }

    public function resolveActiveAcademicYearId(): ?int
    {
        if (! Schema::hasTable('academic_years')) {
            return null;
        }

        $contextYear = app(AcademicYearContext::class)->selectedYear();
        if ($contextYear !== null) {
            return (int) $contextYear->id;
        }

        $current = AcademicYear::query()->where('is_current', true)->value('id');

        return $current !== null ? (int) $current : null;
    }

    /**
     * Human-readable role family classification for Role Management UI.
     */
    public static function roleFamily(Role $role): string
    {
        $name = strtolower($role->name);

        return match (true) {
            $role->name === Role::SCHOOL_ADMINISTRATOR || str_contains($name, 'system') => 'system_administration',
            str_contains($name, 'principal') || str_contains($name, 'dean') || str_contains($name, 'branch manager') => 'school_leadership',
            str_contains($name, 'academic') || str_contains($name, 'department head') => 'academic_leadership',
            str_contains($name, 'admission') => 'admissions_enrollment',
            str_contains($name, 'affairs') => 'student_affairs',
            str_contains($name, 'teacher') || str_contains($name, 'floor supervisor') => 'teaching_staff',
            str_contains($name, 'finance') || str_contains($name, 'accountant') || str_contains($name, 'cashier') => 'finance',
            str_contains($name, 'hr') => 'human_resources',
            in_array($name, ['student', 'parent', 'guardian'], true) => 'core_portals',
            default => 'functional_roles',
        };
    }
}
