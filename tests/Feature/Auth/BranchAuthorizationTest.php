<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Auth\Contracts\BranchContext;
use App\Modules\Auth\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Config;

test('branch context defaults to school-wide null when multi-branch is disabled', function (): void {
    $context = app(BranchContext::class);

    expect($context->isMultiBranchEnabled())->toBeFalse()
        ->and($context->activeBranchId())->toBeNull();
});

test('unauthorized user cannot switch branch context', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    Config::set('school.multi_branch_enabled', true);

    $teacher = User::factory()->create();
    $teacher->assignRole('Teacher');

    $context = app(BranchContext::class);

    expect(fn () => $context->setActiveBranchId(2, $teacher))
        ->toThrow(AuthorizationException::class);
});

test('school administrator can switch branch context when multi-branch is enabled', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    Config::set('school.multi_branch_enabled', true);

    $admin = User::factory()->create();
    $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $context = app(BranchContext::class);
    $context->setActiveBranchId(5, $admin);

    expect($context->activeBranchId())->toBe(5);

    $context->setActiveBranchId(null, $admin);
    expect($context->activeBranchId())->toBeNull();
});
