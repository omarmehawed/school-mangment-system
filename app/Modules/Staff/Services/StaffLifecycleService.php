<?php

declare(strict_types=1);

namespace App\Modules\Staff\Services;

use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Enums\AuthEventType;
use App\Modules\Auth\Services\AuthenticationLogService;
use App\Modules\Auth\Services\RoleGovernanceService;
use App\Modules\Auth\Services\SessionManagementService;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Enums\StaffType;
use App\Modules\Staff\Models\StaffProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class StaffLifecycleService
{
    public function __construct(
        private readonly StaffAuditService $audit,
        private readonly SessionManagementService $sessions,
        private readonly AuthenticationLogService $authLogs,
        private readonly RoleGovernanceService $roleGovernance,
    ) {}

    public function generateEmployeeNumber(StaffType|string $staffType = StaffType::Administrative): string
    {
        $isTeacher = ($staffType instanceof StaffType ? $staffType : StaffType::tryFrom($staffType)) === StaffType::Teacher;
        $prefix = $isTeacher ? 'Teach-' : 'EMP-';

        $existing = StaffProfile::withTrashed()
            ->where('employee_number', 'like', $prefix.'%')
            ->pluck('employee_number');

        $maxSeq = 0;
        foreach ($existing as $code) {
            if (preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/', (string) $code, $m) === 1) {
                $maxSeq = max($maxSeq, (int) $m[1]);
            }
        }

        $seq = $maxSeq + 1;
        do {
            $candidate = sprintf('%s%04d', $prefix, $seq);
            $seq++;
        } while (StaffProfile::withTrashed()->where('employee_number', $candidate)->exists());

        return $candidate;
    }

    public function changeStatus(StaffProfile $staff, StaffStatus $targetStatus, string $reason, User $actor): StaffProfile
    {
        $from = $staff->status;

        if ($from === $targetStatus) {
            return $staff;
        }

        if (! $from->canTransitionTo($targetStatus)) {
            throw ValidationException::withMessages([
                'status' => __('Invalid staff status transition.'),
            ]);
        }

        return DB::transaction(function () use ($staff, $from, $targetStatus, $reason, $actor): StaffProfile {
            $staff->update(['status' => $targetStatus]);

            // Side effects on linked user account when suspended, resigned, or terminated
            if ($staff->user !== null && in_array($targetStatus, [StaffStatus::Suspended, StaffStatus::Resigned, StaffStatus::Terminated], true)) {
                $targetAccountStatus = $targetStatus === StaffStatus::Suspended
                    ? AccountStatus::Suspended
                    : AccountStatus::Disabled;

                $staff->user->update(['status' => $targetAccountStatus]);
                $this->sessions->revokeAllSessions($staff->user, null, $actor);
            } elseif ($staff->user !== null && $targetStatus === StaffStatus::Active && in_array($staff->user->status, [AccountStatus::Suspended, AccountStatus::Disabled], true)) {
                $staff->user->update(['status' => AccountStatus::Active]);
            }

            $this->audit->log($staff, 'status_changed', "Status changed from {$from->value} to {$targetStatus->value}", $actor, [
                'from' => $from->value,
                'to' => $targetStatus->value,
                'reason' => $reason,
            ]);

            return $staff->refresh();
        });
    }

    public function linkExistingUser(StaffProfile $staff, User $user, User $actor): StaffProfile
    {
        if ($staff->user_id !== null) {
            throw ValidationException::withMessages([
                'user_id' => __('This staff profile already has a linked user account.'),
            ]);
        }

        if (StaffProfile::query()->where('user_id', $user->id)->where('id', '!=', $staff->id)->exists()) {
            throw ValidationException::withMessages([
                'user_id' => __('This user account is already linked to another staff profile.'),
            ]);
        }

        return DB::transaction(function () use ($staff, $user, $actor): StaffProfile {
            $staff->update(['user_id' => $user->id]);

            // Domain Rule 3.5: Linking a User Account to an Employee NEVER auto-grants roles or branch permissions.
            $this->audit->log($staff, 'account_linked', "Linked existing user @{$user->username}", $actor, [
                'linked_user_id' => $user->id,
            ]);

            return $staff->refresh();
        });
    }

    public function unlinkUser(StaffProfile $staff, User $actor): StaffProfile
    {
        if ($staff->user_id === null) {
            throw ValidationException::withMessages([
                'user_id' => __('This staff profile does not have a linked user account.'),
            ]);
        }

        return DB::transaction(function () use ($staff, $actor): StaffProfile {
            $previousUserId = $staff->user_id;
            $staff->update(['user_id' => null]);

            $this->audit->log($staff, 'account_unlinked', "Unlinked user account #{$previousUserId}", $actor, [
                'unlinked_user_id' => $previousUserId,
            ]);

            return $staff->refresh();
        });
    }

    /**
     * @param  array{
     *   username: string,
     *   email?: string|null,
     *   preferred_locale: string,
     *   password: string,
     *   must_change_password: bool,
     *   roles: list<string>
     * }  $payload
     */
    public function createAndLinkAccount(StaffProfile $staff, array $payload, User $actor): User
    {
        if ($staff->user_id !== null) {
            throw ValidationException::withMessages([
                'user_id' => __('This staff profile already has a linked user account.'),
            ]);
        }

        if ($payload['roles'] !== []) {
            $this->roleGovernance->assertNoPrivilegeEscalation($actor, $payload['roles']);
        }

        return DB::transaction(function () use ($staff, $payload, $actor): User {
            $user = User::query()->create([
                'name' => $staff->fullName($payload['preferred_locale']),
                'username' => $payload['username'],
                'email' => ($payload['email'] ?? null) !== '' ? ($payload['email'] ?? null) : null,
                'phone' => $staff->phone,
                'password' => Hash::make($payload['password']),
                'status' => AccountStatus::Active,
                'preferred_locale' => $payload['preferred_locale'],
                'must_change_password' => $payload['must_change_password'],
            ]);

            if ($payload['roles'] !== []) {
                $user->syncRoles($payload['roles']);
            }

            $staff->update(['user_id' => $user->id]);

            DB::table('user_branch_assignments')->updateOrInsert(
                ['user_id' => $user->id, 'branch_id' => $staff->branch_id],
                ['updated_at' => now(), 'created_at' => now()],
            );

            $this->authLogs->record(AuthEventType::AccountCreated, 'success', $user, $user->username, metadata: [
                'actor_id' => $actor->id,
                'staff_profile_id' => $staff->id,
            ]);

            $this->audit->log($staff, 'account_created', "Provisioned and linked account @{$user->username}", $actor, [
                'linked_user_id' => $user->id,
                'roles' => $payload['roles'],
            ]);

            return $user;
        });
    }
}
