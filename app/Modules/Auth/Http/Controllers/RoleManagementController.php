<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Auth\Enums\AuthEventType;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Http\Requests\StoreRoleRequest;
use App\Modules\Auth\Http\Requests\UpdateRoleRequest;
use App\Modules\Auth\Models\Permission;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Services\AuthenticationLogService;
use App\Modules\Auth\Services\RoleGovernanceService;
use App\Shared\Exceptions\BusinessRuleViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;

class RoleManagementController extends Controller
{
    public function __construct(
        private readonly RoleGovernanceService $governance,
        private readonly AuthenticationLogService $authLogs,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Role::class);

        $search = trim((string) $request->string('search'));

        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('display_name_en', 'like', "%{$search}%")
                    ->orWhere('display_name_ar', 'like', "%{$search}%");
            })
            ->orderByDesc('is_protected')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        return Inertia::render('admin/roles/index', [
            'roles' => $roles,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Role::class);

        return Inertia::render('admin/roles/create', [
            'permissionsByModule' => $this->groupedPermissions(),
            'scopes' => array_map(static fn (AuthorizationScope $s): string => $s->value, AuthorizationScope::cases()),
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        /** @var list<string> $permissions */
        $permissions = array_values(array_map('strval', $validated['permissions'] ?? []));
        $this->governance->assertNoPrivilegeEscalation($actor, [], $permissions);

        /** @var Role $role */
        $role = DB::transaction(function () use ($validated, $permissions): Role {
            $created = Role::query()->create([
                'name' => (string) $validated['name'],
                'guard_name' => 'web',
                'display_name_en' => (string) $validated['display_name_en'],
                'display_name_ar' => (string) $validated['display_name_ar'],
                'description_en' => $validated['description_en'] ?? null,
                'description_ar' => $validated['description_ar'] ?? null,
                'scope' => AuthorizationScope::from((string) $validated['scope']),
                'is_system' => false,
                'is_protected' => false,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            if ($permissions !== []) {
                $created->syncPermissions($permissions);
            }

            return $created;
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin.roles.show', $role)
            ->with('success', __('Role created successfully.'));
    }

    public function show(Role $role): Response
    {
        $this->authorize('view', $role);

        $role->load(['permissions']);

        return Inertia::render('admin/roles/show', [
            'role' => $role,
            'assignedPermissions' => $role->permissions->pluck('name')->values()->all(),
            'permissionsByModule' => $this->groupedPermissions(),
            'users' => $role->users()->select(['users.id', 'users.name', 'users.username', 'users.email', 'users.status'])->paginate(15),
        ]);
    }

    public function edit(Role $role): Response
    {
        $this->authorize('update', $role);

        return Inertia::render('admin/roles/edit', [
            'role' => $role,
            'scopes' => array_map(static fn (AuthorizationScope $s): string => $s->value, AuthorizationScope::cases()),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $validated = $request->validated();

        if ($role->is_protected && isset($validated['is_active']) && ! (bool) $validated['is_active']) {
            throw new BusinessRuleViolationException(
                message: 'The protected School Administrator role cannot be deactivated.',
                errorCode: 'PROTECTED_ROLE_IMMUTABLE',
            );
        }

        $updateData = [
            'display_name_en' => (string) $validated['display_name_en'],
            'display_name_ar' => (string) $validated['display_name_ar'],
            'description_en' => $validated['description_en'] ?? null,
            'description_ar' => $validated['description_ar'] ?? null,
            'scope' => AuthorizationScope::from((string) $validated['scope']),
            'is_active' => $role->is_protected ? true : (bool) ($validated['is_active'] ?? $role->is_active),
        ];

        if (! $role->is_system && isset($validated['name'])) {
            $updateData['name'] = (string) $validated['name'];
        }

        $role->update($updateData);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin.roles.show', $role)
            ->with('success', __('Role updated successfully.'));
    }

    public function duplicate(Role $role): RedirectResponse
    {
        $this->authorize('create', Role::class);

        $suffix = 1;
        $baseName = $role->name.' Copy';
        $candidate = $baseName;
        while (Role::query()->where('name', $candidate)->exists()) {
            $suffix++;
            $candidate = "{$baseName} {$suffix}";
        }

        /** @var Role $copy */
        $copy = DB::transaction(function () use ($role, $candidate): Role {
            $newRole = Role::query()->create([
                'name' => $candidate,
                'guard_name' => 'web',
                'display_name_en' => $candidate,
                'display_name_ar' => ($role->display_name_ar ?? $role->name).' (نسخة)',
                'description_en' => $role->description_en,
                'description_ar' => $role->description_ar,
                'scope' => $role->scope,
                'is_system' => false,
                'is_protected' => false,
                'is_active' => true,
            ]);

            $newRole->syncPermissions($role->permissions->pluck('name')->all());

            return $newRole;
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin.roles.show', $copy)
            ->with('success', __('Role duplicated successfully.'));
    }

    public function syncPermissions(Request $request, Role $role): RedirectResponse
    {
        $this->authorize('assignPermissions', $role);

        if ($role->is_protected) {
            throw new BusinessRuleViolationException(
                message: 'Permissions of the protected School Administrator role cannot be stripped.',
                errorCode: 'PROTECTED_ROLE_IMMUTABLE',
            );
        }

        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        /** @var list<string> $permissions */
        $permissions = array_values(array_map('strval', $validated['permissions']));
        $this->governance->assertNoPrivilegeEscalation($actor, [], $permissions);

        $role->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->authLogs->record(
            eventType: AuthEventType::PermissionsUpdated,
            result: 'success',
            user: $actor,
            request: $request,
            metadata: [
                'role_id' => $role->id,
                'role_name' => $role->name,
                'permissions_count' => count($permissions),
            ],
        );

        return back()->with('success', __('Role permissions updated.'));
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->authorize('delete', $role);
        $this->governance->assertRoleDeletable($role);

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin.roles.index')
            ->with('success', __('Custom role deleted successfully.'));
    }

    /**
     * @return array<string, list<array{id: int, name: string, module: string, display_name_en: string|null, display_name_ar: string|null}>>
     */
    private function groupedPermissions(): array
    {
        $grouped = [];
        $all = Permission::query()->orderBy('module')->orderBy('name')->get(['id', 'name', 'module', 'display_name_en', 'display_name_ar']);

        foreach ($all as $permission) {
            $grouped[$permission->module][] = [
                'id' => $permission->id,
                'name' => $permission->name,
                'module' => $permission->module,
                'display_name_en' => $permission->display_name_en,
                'display_name_ar' => $permission->display_name_ar,
            ];
        }

        return $grouped;
    }
}
