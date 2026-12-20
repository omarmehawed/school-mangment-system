<?php

declare(strict_types=1);

namespace App\Modules\Auth\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('users.view');
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->can('users.view') || $actor->id === $target->id;
    }

    public function create(User $actor): bool
    {
        return $actor->can('users.create');
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->can('users.update');
    }

    public function updateStatus(User $actor, User $target): bool
    {
        return $actor->canAny(['users.activate', 'users.suspend', 'users.disable', 'users.archive']);
    }

    public function assignRoles(User $actor, User $target): bool
    {
        return $actor->can('users.assign_roles');
    }

    public function revokeSessions(User $actor, User $target): bool
    {
        return $actor->can('users.revoke_sessions') || $actor->id === $target->id;
    }

    public function resetPassword(User $actor, User $target): bool
    {
        return $actor->can('users.reset_password');
    }
}
