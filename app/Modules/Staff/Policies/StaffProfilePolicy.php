<?php

declare(strict_types=1);

namespace App\Modules\Staff\Policies;

use App\Models\User;
use App\Modules\Staff\Models\StaffProfile;

final class StaffProfilePolicy
{
    public function view(User $user, StaffProfile $staff): bool
    {
        if ($staff->user_id === $user->id && $user->can('staff_self_service.access')) {
            return true;
        }

        if (! $user->can('staff.view')) {
            return false;
        }

        return StaffProfile::query()->visibleTo($user)->where('id', $staff->id)->exists();
    }

    public function update(User $user, StaffProfile $staff): bool
    {
        if (! $user->can('staff.update')) {
            return false;
        }

        return StaffProfile::query()->visibleTo($user)->where('id', $staff->id)->exists();
    }

    public function changeStatus(User $user, StaffProfile $staff): bool
    {
        if (! $user->can('staff.change_status')) {
            return false;
        }

        return StaffProfile::query()->visibleTo($user)->where('id', $staff->id)->exists();
    }

    public function viewSensitive(User $user, StaffProfile $staff): bool
    {
        return $user->can('staff.view_sensitive') && $this->view($user, $staff);
    }
}
