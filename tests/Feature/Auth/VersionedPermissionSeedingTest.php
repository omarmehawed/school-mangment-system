<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Support\PermissionCatalog;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;

test('fresh install grants all default permissions and records current catalog version', function (): void {
    (new RolesAndPermissionsSeeder)->run();

    $teacher = Role::query()->where('name', 'Teacher')->firstOrFail();
    expect($teacher->hasPermissionTo('learning_spaces.view'))->toBeTrue()
        ->and($teacher->hasPermissionTo('homework.create'))->toBeTrue()
        ->and($teacher->hasPermissionTo('attendance.record'))->toBeTrue();

    $recorded = DB::table('permission_catalog_versions')->where('version', PermissionCatalog::CURRENT_VERSION)->first();
    expect($recorded)->not->toBeNull();
});

test('a permission removed by an admin stays removed after re-seeding and custom roles are never touched', function (): void {
    (new RolesAndPermissionsSeeder)->run();

    $teacher = Role::query()->where('name', 'Teacher')->firstOrFail();
    $teacher->revokePermissionTo('homework.create');
    expect($teacher->fresh()->hasPermissionTo('homework.create'))->toBeFalse();

    $customRole = Role::query()->create([
        'name' => 'Custom Lab Coordinator',
        'guard_name' => 'web',
        'display_name_en' => 'Custom Lab Coordinator',
        'display_name_ar' => 'منسق المختبر المخصص',
        'is_system' => false,
        'is_protected' => false,
        'is_active' => true,
        'scope' => AuthorizationScope::BranchScoped,
    ]);
    $customRole->givePermissionTo('core.dashboard.view');

    // Re-seed at same version -> revoked permission MUST stay revoked; custom role untouched
    (new RolesAndPermissionsSeeder)->run();

    expect($teacher->fresh()->hasPermissionTo('homework.create'))->toBeFalse()
        ->and($customRole->fresh()->permissions()->pluck('name')->all())->toBe(['core.dashboard.view']);
});

test('upgrade from an older catalog version grants ONLY newly introduced permissions without restoring revoked ones', function (): void {
    (new RolesAndPermissionsSeeder)->run();

    $teacher = Role::query()->where('name', 'Teacher')->firstOrFail();
    // Simulate an older version (v11) where 'homework.create' ALREADY existed (and admin revoked it),
    // while 'homework.mark_completion' is NEW in v12.
    $teacher->revokePermissionTo(['homework.create', 'homework.mark_completion']);

    $oldPermissions = array_values(array_diff(PermissionCatalog::names(), ['homework.mark_completion']));
    DB::table('permission_catalog_versions')->truncate();
    DB::table('permission_catalog_versions')->insert([
        'version' => PermissionCatalog::CURRENT_VERSION - 1,
        'applied_permissions' => json_encode($oldPermissions, JSON_THROW_ON_ERROR),
        'applied_at' => now()->subDay(),
    ]);

    // Run upgrade seeder
    (new RolesAndPermissionsSeeder)->run();

    $teacher->refresh();
    // NEW permission is granted once
    expect($teacher->hasPermissionTo('homework.mark_completion'))->toBeTrue()
        // OLD permission that admin previously revoked stays revoked!
        ->and($teacher->hasPermissionTo('homework.create'))->toBeFalse();
});

test('permission catalog hash matches CURRENT_VERSION to catch unbumped changes', function (): void {
    expect(PermissionCatalog::catalogHash())
        ->toBe(
            PermissionCatalog::CURRENT_VERSION_HASH,
            'PermissionCatalog changed without bumping PermissionCatalog::CURRENT_VERSION and updating CURRENT_VERSION_HASH.'
        );
});

test('legacy database with existing roles and no recorded catalog version records baseline without re-granting revoked permissions', function (): void {
    (new RolesAndPermissionsSeeder)->run();

    $teacher = Role::query()->where('name', 'Teacher')->firstOrFail();
    $teacher->revokePermissionTo(['homework.create', 'homework.mark_completion']);

    // Simulate a pre-versioning production database: roles exist, but permission_catalog_versions is empty.
    DB::table('permission_catalog_versions')->truncate();

    (new RolesAndPermissionsSeeder)->run();

    $teacher->refresh();
    // Safe behavior: NEVER re-grant permissions on legacy baseline adoption
    expect($teacher->hasPermissionTo('homework.create'))->toBeFalse()
        ->and($teacher->hasPermissionTo('homework.mark_completion'))->toBeFalse();

    // Baseline version is now recorded so future upgrades work cleanly
    $recorded = DB::table('permission_catalog_versions')->where('version', PermissionCatalog::CURRENT_VERSION)->first();
    expect($recorded)->not->toBeNull();
});
