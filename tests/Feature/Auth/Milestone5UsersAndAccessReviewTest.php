<?php

use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Models\Role;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

test('bulk user actions update eligible accounts and skip protected school administrators', function () {
    $adminRole = Role::firstOrCreate(['name' => Role::SCHOOL_ADMINISTRATOR, 'guard_name' => 'web'], ['scope' => AuthorizationScope::SchoolWide, 'is_active' => true]);
    foreach (['users.view', 'users.update', 'roles.view'] as $p) {
        $adminRole->givePermissionTo(Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']));
    }

    $admin = User::factory()->create(['status' => AccountStatus::Active]);
    $admin->assignRole($adminRole);

    $otherAdmin = User::factory()->create(['status' => AccountStatus::Active]);
    $otherAdmin->assignRole($adminRole);

    $regularUser = User::factory()->create(['status' => AccountStatus::Active]);

    $this->actingAs($admin)
        ->post('/admin/users/bulk-action', [
            'user_ids' => [$admin->id, $otherAdmin->id, $regularUser->id],
            'action' => 'suspend',
        ])
        ->assertRedirect();

    expect($admin->fresh()->status)->toBe(AccountStatus::Active);
    expect($otherAdmin->fresh()->status)->toBe(AccountStatus::Active);
    expect($regularUser->fresh()->status)->toBe(AccountStatus::Suspended);

    // Bulk reactivate
    $this->actingAs($admin)
        ->post('/admin/users/bulk-action', [
            'user_ids' => [$regularUser->id],
            'action' => 'activate',
        ])
        ->assertRedirect();

    expect($regularUser->fresh()->status)->toBe(AccountStatus::Active);
});

test('role access review report flags unassigned branch-scoped users and privileged accounts', function () {
    $adminRole = Role::firstOrCreate(['name' => Role::SCHOOL_ADMINISTRATOR, 'guard_name' => 'web'], ['scope' => AuthorizationScope::SchoolWide, 'is_active' => true]);
    $adminRole->givePermissionTo(Permission::firstOrCreate(['name' => 'roles.view', 'guard_name' => 'web']));

    $admin = User::factory()->create();
    $admin->assignRole($adminRole);

    $branchRole = Role::create([
        'name' => 'Branch Auditor',
        'guard_name' => 'web',
        'scope' => AuthorizationScope::BranchScoped,
        'is_active' => true,
    ]);
    $unassignedClerk = User::factory()->create();
    $unassignedClerk->assignRole($branchRole);

    $this->actingAs($admin)
        ->get('/admin/roles/access-review')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/roles/access-review')
            ->where('summary.privileged_users', 1)
            ->where('summary.unassigned_branch_scoped', 1)
        );
});
