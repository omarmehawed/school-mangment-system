<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Auth\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('renders Admin Dashboard, Users Management, and Roles & Permissions with D1/D9/D10/D11 governance permissions (AD-1..AD-4)', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('School Administrator');

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertOk();

    $this->actingAs($admin)
        ->get('/admin/users')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->has('users')
            ->has('stats')
            ->has('roles')
        );

    $this->actingAs($admin)
        ->get('/admin/roles')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/roles/index')
            ->has('roles')
        );

    $financeManager = Role::query()->where('name', 'Finance Manager')->firstOrFail();

    $response = $this->actingAs($admin)
        ->get('/admin/roles/'.$financeManager->id)
        ->assertOk();

    $props = $response->original->getData()['page']['props'] ?? [];
    $allPermNames = [];
    foreach (($props['permissionsByModule'] ?? []) as $perms) {
        foreach ($perms as $p) {
            $allPermNames[] = $p['name'] ?? '';
        }
    }

    expect($allPermNames)->toContain('finance.expenses.void');
    expect($allPermNames)->toContain('finance.payments.reconcile');
    expect($allPermNames)->toContain('finance.scope.all_branches');
    expect($allPermNames)->toContain('attendance.gate.record');
    expect($allPermNames)->toContain('attendance.gate.view');
});
