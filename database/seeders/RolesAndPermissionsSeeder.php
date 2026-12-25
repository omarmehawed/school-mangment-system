<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Auth\Models\Permission;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Support\PermissionCatalog;
use App\Modules\Auth\Support\RoleCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

        $currentVersion = PermissionCatalog::CURRENT_VERSION;
        $allCatalogNames = PermissionCatalog::names();
        $hasVersionTable = Schema::hasTable('permission_catalog_versions');

        $lastVersionRow = $hasVersionTable
            ? DB::table('permission_catalog_versions')->orderByDesc('version')->first()
            : null;

        // Safe legacy-DB detection: if permission_catalog_versions has no row yet,
        // check whether system roles already exist in the database.
        // - Fresh install (no existing roles): create all roles with default permissions and record CURRENT_VERSION.
        // - Legacy DB (roles exist, no version row): do NOT silently re-grant permissions an admin may have removed;
        //   simply record CURRENT_VERSION as the baseline so future upgrades (v13+) grant only genuinely new permissions.
        $hasExistingRoles = Role::query()->where('guard_name', 'web')->exists();
        $isFreshInstall = $lastVersionRow === null && ! $hasExistingRoles;
        $isLegacyBaseline = $lastVersionRow === null && $hasExistingRoles;
        $isUpgrade = $lastVersionRow !== null && (int) $lastVersionRow->version < $currentVersion;

        /** @var list<string> $newPermissions */
        $newPermissions = [];
        if ($isUpgrade) {
            /** @var list<string> $previouslyApplied */
            $previouslyApplied = json_decode((string) $lastVersionRow->applied_permissions, true) ?: [];
            $newPermissions = array_values(array_diff($allCatalogNames, $previouslyApplied));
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

                continue;
            }

            // Preserve custom role adjustments; only fill missing metadata.
            $existing->update([
                'display_name_en' => $existing->display_name_en ?? $definition['display_name_en'],
                'display_name_ar' => $existing->display_name_ar ?? $definition['display_name_ar'],
                'description_en' => $existing->description_en ?? $definition['description_en'],
                'description_ar' => $existing->description_ar ?? $definition['description_ar'],
                'is_system' => true,
                'is_protected' => $definition['is_protected'],
            ]);

            if ($existing->is_protected) {
                $existing->syncPermissions($allCatalogNames);
            } elseif ($isUpgrade && $newPermissions !== []) {
                // On version upgrade ONLY: grant strictly the newly introduced permissions defined for this role.
                $toGrant = array_values(array_intersect($definition['permissions'], $newPermissions));
                if ($toGrant !== []) {
                    $existing->givePermissionTo($toGrant);
                }
            }
            // When already at currentVersion: do NOT restore permissions an administrator removed.
        }

        if ($hasVersionTable && ($isFreshInstall || $isLegacyBaseline || $isUpgrade)) {
            DB::table('permission_catalog_versions')->updateOrInsert(
                ['version' => $currentVersion],
                [
                    'applied_permissions' => json_encode($allCatalogNames, JSON_THROW_ON_ERROR),
                    'applied_at' => now(),
                ],
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
