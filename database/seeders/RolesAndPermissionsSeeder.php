<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Auth\Models\Permission;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Support\PermissionCatalog;
use App\Modules\Auth\Support\RoleCatalog;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionCatalog::all() as $permission) {
            Permission::query()->updateOrCreate(
                [
                    'name' => $permission['name'],
                    'guard_name' => 'web',
                ],
                [
                    'module' => $permission['module'],
                    'display_name_en' => $permission['display_name_en'],
                    'display_name_ar' => $permission['display_name_ar'],
                ],
            );
        }

        foreach (RoleCatalog::all() as $definition) {
            /** @var Role|null $existing */
            $existing = Role::query()
                ->where('name', $definition['name'])
                ->where('guard_name', 'web')
                ->first();

            if ($existing === null) {
                $role = Role::query()->create([
                    'name' => $definition['name'],
                    'guard_name' => 'web',
                    'display_name_en' => $definition['display_name_en'],
                    'display_name_ar' => $definition['display_name_ar'],
                    'description_en' => $definition['description_en'],
                    'description_ar' => $definition['description_ar'],
                    'is_system' => true,
                    'is_protected' => $definition['is_protected'],
                    'is_active' => true,
                    'scope' => $definition['scope'],
                ]);

                $role->syncPermissions($definition['permissions']);
            } else {
                // Preserve custom role adjustments on re-runs; keep protected School Administrator synced.
                $existing->update([
                    'display_name_en' => $existing->display_name_en ?? $definition['display_name_en'],
                    'display_name_ar' => $existing->display_name_ar ?? $definition['display_name_ar'],
                    'description_en' => $existing->description_en ?? $definition['description_en'],
                    'description_ar' => $existing->description_ar ?? $definition['description_ar'],
                    'is_system' => true,
                    'is_protected' => $definition['is_protected'],
                ]);

                if ($existing->is_protected) {
                    $existing->syncPermissions(PermissionCatalog::names());
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
