<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Services\AuthorizationScopeService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class RoleAccessReviewController extends Controller
{
    public function __construct(
        private readonly AuthorizationScopeService $scopeService,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->orderBy('name')
            ->get()
            ->map(static fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'display_name_en' => $role->display_name_en,
                'display_name_ar' => $role->display_name_ar,
                'family' => AuthorizationScopeService::roleFamily($role),
                'scope' => $role->scope?->value ?? AuthorizationScope::ClassScoped->value,
                'is_system' => (bool) $role->is_system,
                'is_active' => (bool) $role->is_active,
                'users_count' => (int) $role->users_count,
                'permissions_count' => (int) $role->permissions_count,
            ])
            ->values();

        $allUsers = User::query()
            ->with('roles:id,name,display_name_en,display_name_ar,scope,is_active')
            ->get(['id', 'name', 'username', 'email', 'status', 'last_login_at']);

        $privilegedUsers = [];
        $unassignedBranchScopedUsers = [];
        $multiRoleUsers = [];

        foreach ($allUsers as $u) {
            $scope = $this->scopeService->effectiveScope($u);
            $roleNames = $u->roles->pluck('name')->values()->all();

            if ($scope === AuthorizationScope::SchoolWide) {
                $privilegedUsers[] = [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'username' => $u->username,
                    'roles' => $roleNames,
                    'status' => $u->status->value,
                ];
            }

            if ($scope === AuthorizationScope::BranchScoped && $this->scopeService->assignedBranchIds($u) === []) {
                $unassignedBranchScopedUsers[] = [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'username' => $u->username,
                    'roles' => $roleNames,
                    'status' => $u->status->value,
                ];
            }

            if (count($roleNames) > 1) {
                $multiRoleUsers[] = [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'username' => $u->username,
                    'roles' => $roleNames,
                    'effective_scope' => $scope->value,
                ];
            }
        }

        return Inertia::render('admin/roles/access-review', [
            'summary' => [
                'total_roles' => $roles->count(),
                'privileged_users' => count($privilegedUsers),
                'unassigned_branch_scoped' => count($unassignedBranchScopedUsers),
                'multi_role_users' => count($multiRoleUsers),
            ],
            'roles' => $roles,
            'privilegedUsers' => $privilegedUsers,
            'unassignedBranchScopedUsers' => $unassignedBranchScopedUsers,
            'multiRoleUsers' => $multiRoleUsers,
        ]);
    }
}
