<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Models\Permission;
use App\Modules\Auth\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->admin = User::factory()->create(['username' => 'role_admin']);
    $this->admin->assignRole(Role::SCHOOL_ADMINISTRATOR);
});

test('roles and permissions seeder is idempotent and seeds full catalog', function (): void {
    $initialRoles = Role::query()->count();
    $initialPermissions = Permission::query()->count();

    $this->seed(RolesAndPermissionsSeeder::class);

    expect(Role::query()->count())->toBe($initialRoles)
        ->and(Permission::query()->count())->toBe($initialPermissions)
        ->and($initialRoles)->toBe(24)
        ->and($initialPermissions)->toBeGreaterThanOrEqual(100);
});

test('admin can create, edit, duplicate, assign permissions to, and delete custom role', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.roles.store'), [
            'name' => 'Lab Coordinator',
            'display_name_en' => 'Lab Coordinator',
            'display_name_ar' => 'منسق المختبرات',
            'scope' => AuthorizationScope::BranchScoped->value,
            'is_active' => true,
            'permissions' => ['core.dashboard.view', 'subjects.view'],
        ])
        ->assertRedirect();

    $role = Role::query()->where('name', 'Lab Coordinator')->firstOrFail();
    expect($role->is_system)->toBeFalse()
        ->and($role->hasPermissionTo('subjects.view'))->toBeTrue();

    // Sync permissions
    $this->actingAs($this->admin)
        ->put(route('admin.roles.permissions', $role), [
            'permissions' => ['core.dashboard.view', 'inventory.view'],
        ])
        ->assertRedirect();

    expect($role->fresh()->hasPermissionTo('inventory.view'))->toBeTrue()
        ->and($role->fresh()->hasPermissionTo('subjects.view'))->toBeFalse();

    // Duplicate
    $this->actingAs($this->admin)
        ->post(route('admin.roles.duplicate', $role))
        ->assertRedirect();

    expect(Role::query()->where('name', 'Lab Coordinator Copy')->exists())->toBeTrue();

    // Delete unused custom role
    $this->actingAs($this->admin)
        ->delete(route('admin.roles.destroy', $role))
        ->assertRedirect(route('admin.roles.index'));

    expect(Role::query()->where('name', 'Lab Coordinator')->exists())->toBeFalse();
});

test('protected school administrator role cannot be deleted or stripped of permissions', function (): void {
    $protected = Role::query()->where('name', Role::SCHOOL_ADMINISTRATOR)->firstOrFail();

    $this->actingAs($this->admin)
        ->delete(route('admin.roles.destroy', $protected))
        ->assertForbidden();

    $this->actingAs($this->admin)
        ->putJson(route('admin.roles.permissions', $protected), ['permissions' => ['core.dashboard.view']])
        ->assertStatus(422)
        ->assertJsonPath('error', 'PROTECTED_ROLE_IMMUTABLE');
});

test('non-admin cannot escalate privileges by assigning school administrator role', function (): void {
    $delegate = User::factory()->create();
    $delegate->givePermissionTo(['users.view', 'users.assign_roles']);

    $target = User::factory()->create();

    $this->actingAs($delegate)
        ->putJson(route('admin.users.roles', $target), ['roles' => [Role::SCHOOL_ADMINISTRATOR]])
        ->assertStatus(409)
        ->assertJsonPath('error', 'PRIVILEGE_ESCALATION_BLOCKED');
});

test('direct permissions work alongside multiple roles', function (): void {
    $user = User::factory()->create();
    $user->assignRole(['Teacher', 'Floor Supervisor']);
    $user->givePermissionTo('reports.export');

    expect($user->hasAllRoles(['Teacher', 'Floor Supervisor']))->toBeTrue()
        ->and($user->can('homework.grade'))->toBeTrue()
        ->and($user->can('floor_supervision.manage'))->toBeTrue()
        ->and($user->can('reports.export'))->toBeTrue()
        ->and($user->can('finance.refund'))->toBeFalse();
});
