<?php

declare(strict_types=1);

namespace App\Modules\Auth\Policies;

use App\Models\User;
use App\Modules\Auth\Models\Role;

class RolePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('roles.view');
    }

    public function view(User $actor, Role $role): bool
    {
        return $actor->can('roles.view');
    }

    public function create(User $actor): bool
    {
        return $actor->can('roles.create');
    }

    public function update(User $actor, Role $role): bool
    {
        return $actor->can('roles.update');
    }

    public function assignPermissions(User $actor, Role $role): bool
    {
        return $actor->can('roles.assign_permissions');
    }

    public function delete(User $actor, Role $role): bool
    {
        if ($role->is_protected || $role->is_system) {
            return false;
        }

        return $actor->can('roles.delete');
    }
}
