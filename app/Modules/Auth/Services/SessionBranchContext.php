<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\Contracts\BranchContext;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;

final class SessionBranchContext implements BranchContext
{
    private const string SESSION_KEY = 'auth.active_branch_id';

    public function activeBranchId(): ?int
    {
        if (! $this->isMultiBranchEnabled()) {
            return null;
        }

        $value = Session::get(self::SESSION_KEY);

        return is_int($value) ? $value : null;
    }

    public function setActiveBranchId(?int $branchId, User $user): void
    {
        if ($branchId === null) {
            Session::forget(self::SESSION_KEY);

            return;
        }

        if (! $this->isMultiBranchEnabled()) {
            throw new AuthorizationException('Unauthorized branch context switch.');
        }

        if ($user->isSchoolAdministrator()) {
            Session::put(self::SESSION_KEY, $branchId);

            return;
        }

        if (Schema::hasTable('user_branch_assignments')) {
            $assigned = DB::table('user_branch_assignments')
                ->where('user_id', $user->id)
                ->where('branch_id', $branchId)
                ->exists();

            if ($assigned) {
                Session::put(self::SESSION_KEY, $branchId);

                return;
            }
        }

        throw new AuthorizationException('Unauthorized branch context switch.');
    }

    public function isMultiBranchEnabled(): bool
    {
        if ((bool) Config::get('school.multi_branch_enabled', false)) {
            return true;
        }

        if (Schema::hasTable('branches')) {
            return Branch::query()->where('status', 'active')->count() > 1;
        }

        return false;
    }
}
