<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Models\Role;
use App\Shared\Exceptions\BusinessRuleViolationException;
use App\Shared\Exceptions\InvalidOperationException;

final class RoleGovernanceService
{
    /**
     * Prevent removing or disabling the last active School Administrator account.
     *
     * @param  list<string>|null  $newRoleNames
     */
    public function assertNotLastSchoolAdministrator(
        User $targetUser,
        ?array $newRoleNames = null,
        ?AccountStatus $newStatus = null,
    ): void {
        if (! $targetUser->isSchoolAdministrator()) {
            return;
        }

        $losingAdminRole = $newRoleNames !== null && ! in_array(Role::SCHOOL_ADMINISTRATOR, $newRoleNames, true);
        $becomingInactive = $newStatus !== null && ! $newStatus->canAuthenticate();

        if (! $losingAdminRole && ! $becomingInactive) {
            return;
        }

        $otherActiveAdmins = User::role(Role::SCHOOL_ADMINISTRATOR)
            ->where('status', AccountStatus::Active->value)
            ->where('id', '!=', $targetUser->id)
            ->count();

        if ($otherActiveAdmins === 0) {
            throw new BusinessRuleViolationException(
                message: 'Cannot remove or deactivate the last active School Administrator account.',
                errorCode: 'LAST_SCHOOL_ADMIN_PROTECTED',
            );
        }
    }

    /**
     * Prevent privilege escalation: non-School Administrators cannot assign School Administrator
     * or grant permissions they do not themselves hold.
     *
     * @param  list<string>  $roleNames
     * @param  list<string>  $directPermissions
     */
    public function assertNoPrivilegeEscalation(
        User $actor,
        array $roleNames,
        array $directPermissions = [],
    ): void {
        if ($actor->isSchoolAdministrator()) {
            return;
        }

        if (in_array(Role::SCHOOL_ADMINISTRATOR, $roleNames, true)) {
            throw new InvalidOperationException(
                message: 'Only a School Administrator may assign the School Administrator role.',
                errorCode: 'PRIVILEGE_ESCALATION_BLOCKED',
            );
        }

        $actorPermissions = $actor->getAllPermissions()->pluck('name')->all();

        if ($roleNames !== []) {
            $roles = Role::query()->whereIn('name', $roleNames)->with('permissions')->get();
            foreach ($roles as $role) {
                foreach ($role->permissions as $permission) {
                    if (! in_array($permission->name, $actorPermissions, true)) {
                        throw new InvalidOperationException(
                            message: "You cannot assign role '{$role->name}' because it grants permissions you do not hold.",
                            errorCode: 'PRIVILEGE_ESCALATION_BLOCKED',
                        );
                    }
                }
            }
        }

        foreach ($directPermissions as $permissionName) {
            if (! in_array($permissionName, $actorPermissions, true)) {
                throw new InvalidOperationException(
                    message: "You cannot grant permission '{$permissionName}' because you do not hold it.",
                    errorCode: 'PRIVILEGE_ESCALATION_BLOCKED',
                );
            }
        }
    }

    public function assertRoleDeletable(Role $role): void
    {
        if ($role->is_protected || $role->is_system) {
            throw new BusinessRuleViolationException(
                message: 'System and protected roles cannot be deleted.',
                errorCode: 'SYSTEM_ROLE_PROTECTED',
            );
        }

        if ($role->users()->exists()) {
            throw new BusinessRuleViolationException(
                message: 'Cannot delete a role that is still assigned to users.',
                errorCode: 'ROLE_IN_USE',
            );
        }
    }
}
