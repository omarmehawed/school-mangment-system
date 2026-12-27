<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\SystemAuditLog;
use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Enums\AuthEventType;
use App\Modules\Auth\Http\Requests\StoreUserRequest;
use App\Modules\Auth\Http\Requests\UpdateUserRequest;
use App\Modules\Auth\Models\Permission;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Services\AuthenticationLogService;
use App\Modules\Auth\Services\RoleGovernanceService;
use App\Modules\Auth\Services\SessionManagementService;
use App\Shared\Enums\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly RoleGovernanceService $governance,
        private readonly SessionManagementService $sessions,
        private readonly AuthenticationLogService $authLogs,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $search = trim((string) $request->string('search'));
        $role = trim((string) $request->string('role'));
        $status = trim((string) $request->string('status'));
        $createdFrom = trim((string) $request->string('created_from'));
        $createdTo = trim((string) $request->string('created_to'));
        $lastLogin = trim((string) $request->string('last_login'));
        $hasDirectPerms = trim((string) $request->string('has_direct_permissions'));

        $query = User::query()
            ->with('roles:id,name,display_name_en,display_name_ar')
            ->withCount('permissions as direct_permissions_count');

        if ($hasDirectPerms === 'yes') {
            $query->has('permissions');
        } elseif ($hasDirectPerms === 'no') {
            $query->doesntHave('permissions');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role !== '') {
            $query->role($role);
        }

        if ($status !== '' && AccountStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        if ($createdFrom !== '') {
            $query->whereDate('created_at', '>=', $createdFrom);
        }

        if ($createdTo !== '') {
            $query->whereDate('created_at', '<=', $createdTo);
        }

        if ($lastLogin === 'never') {
            $query->whereNull('last_login_at');
        } elseif ($lastLogin === 'active_30d') {
            $query->where('last_login_at', '>=', now()->subDays(30));
        }

        $users = $query->latest('id')->paginate(15)->withQueryString();

        $stats = [
            'total' => User::query()->count(),
            'active' => User::query()->where('status', AccountStatus::Active->value)->count(),
            'pending_activation' => User::query()->where('status', AccountStatus::PendingActivation->value)->count(),
            'suspended' => User::query()->where('status', AccountStatus::Suspended->value)->count(),
            'disabled' => User::query()->where('status', AccountStatus::Disabled->value)->count(),
            'recent' => User::query()->where('created_at', '>=', now()->subDays(7))->count(),
        ];

        /** @var User $actor */
        $actor = $request->user();
        $canViewTrash = $actor->can('users.trash.view') || $actor->isSchoolAdministrator();
        $trashedCount = $canViewTrash ? User::onlyTrashed()->count() : 0;

        return Inertia::render('admin/users/index', [
            'users' => $users,
            'stats' => $stats,
            'trashedCount' => $trashedCount,
            'can' => [
                'view_trash' => $canViewTrash,
                'delete' => $actor->can('users.delete') || $actor->can('users.archive') || $actor->isSchoolAdministrator(),
            ],
            'roles' => Role::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'display_name_en', 'display_name_ar']),
            'statuses' => AccountStatus::values(),
            'filters' => [
                'search' => $search,
                'role' => $role,
                'status' => $status,
                'created_from' => $createdFrom,
                'created_to' => $createdTo,
                'last_login' => $lastLogin,
                'has_direct_permissions' => $hasDirectPerms,
            ],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', User::class);

        return Inertia::render('admin/users/create', [
            'roles' => Role::query()
                ->with('permissions:id,name')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'display_name_en', 'display_name_ar', 'description_en', 'description_ar', 'is_protected'])
                ->map(static fn (Role $r): array => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'display_name_en' => $r->display_name_en,
                    'display_name_ar' => $r->display_name_ar,
                    'description_en' => $r->description_en,
                    'description_ar' => $r->description_ar,
                    'is_protected' => $r->is_protected,
                    'permissions' => $r->permissions->pluck('name')->values()->all(),
                ])->values()->all(),
            'availablePermissions' => Permission::query()
                ->orderBy('module')
                ->orderBy('name')
                ->get(['id', 'name', 'module', 'display_name_en', 'display_name_ar']),
            'statuses' => AccountStatus::values(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        /** @var list<string> $roleNames */
        $roleNames = array_values(array_map('strval', $validated['roles'] ?? []));
        $this->governance->assertNoPrivilegeEscalation($actor, $roleNames);

        $email = isset($validated['email']) && trim((string) $validated['email']) !== ''
            ? Str::lower(trim((string) $validated['email']))
            : null;

        /** @var User $created */
        $created = DB::transaction(function () use ($validated, $email, $roleNames, $actor, $request): User {
            $user = User::query()->create([
                'name' => (string) $validated['name'],
                'username' => Str::lower(trim((string) $validated['username'])),
                'email' => $email,
                'email_verified_at' => $email !== null ? now() : null,
                'phone' => isset($validated['phone']) && trim((string) $validated['phone']) !== '' ? trim((string) $validated['phone']) : null,
                'preferred_locale' => Locale::from((string) $validated['preferred_locale']),
                'status' => AccountStatus::from((string) $validated['status']),
                'password' => (string) $validated['password'],
                'password_changed_at' => now(),
                'must_change_password' => (bool) ($validated['must_change_password'] ?? true),
            ]);

            if ($roleNames !== []) {
                $user->syncRoles($roleNames);
            }

            /** @var list<string> $directPermissions */
            $directPermissions = array_values(array_unique(array_map('strval', (array) $request->input('direct_permissions', []))));
            if ($directPermissions !== []) {
                $validDirect = Permission::query()->whereIn('name', $directPermissions)->pluck('name')->all();
                $user->syncPermissions($validDirect);
            }

            $this->authLogs->record(
                eventType: AuthEventType::AccountCreated,
                result: 'success',
                user: $user,
                request: $request,
                metadata: ['actor_id' => $actor->id, 'roles' => $roleNames, 'direct_permissions' => $directPermissions],
            );

            if (\Illuminate\Support\Facades\Schema::hasTable('system_audit_logs')) {
                SystemAuditLog::query()->create([
                    'actor_id' => $actor->id,
                    'action' => 'created',
                    'auditable_type' => User::class,
                    'auditable_id' => $user->id,
                    'entity_label' => "{$user->name} ({$user->username})",
                    'old_values' => null,
                    'new_values' => [
                        'roles' => $roleNames,
                        'direct_permissions' => $directPermissions,
                    ],
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            }

            return $user;
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin.users.show', $created)
            ->with('success', __('User account created successfully.'));
    }

    public function show(Request $request, User $user): Response
    {
        $this->authorize('view', $user);

        $user->load(['roles', 'permissions', 'creator:id,name,avatar_path', 'updater:id,name,avatar_path']);

        return Inertia::render('admin/users/show', [
            'targetUser' => $user,
            'audit' => $user->toAuditAttribution(),
            'assignedRoles' => $user->roles->pluck('name')->values()->all(),
            'directPermissions' => $user->getDirectPermissions()->pluck('name')->values()->all(),
            'effectivePermissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
            'availableRoles' => Role::query()
                ->with('permissions:id,name')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'display_name_en', 'display_name_ar', 'description_en', 'description_ar', 'is_protected'])
                ->map(static fn (Role $r): array => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'display_name_en' => $r->display_name_en,
                    'display_name_ar' => $r->display_name_ar,
                    'description_en' => $r->description_en,
                    'description_ar' => $r->description_ar,
                    'is_protected' => $r->is_protected,
                    'permissions' => $r->permissions->pluck('name')->values()->all(),
                ])->values()->all(),
            'availablePermissions' => Permission::query()->orderBy('module')->orderBy('name')->get(['id', 'name', 'module', 'display_name_en', 'display_name_ar']),
            'loginHistory' => $user->authenticationLogs()->limit(25)->get(),
            'activeSessions' => $this->sessions->listForUser($user, $request->session()->getId()),
            'statuses' => AccountStatus::values(),
        ]);
    }

    public function edit(User $user): Response
    {
        $this->authorize('update', $user);

        $user->load(['roles:id,name', 'permissions:id,name']);

        return Inertia::render('admin/users/edit', [
            'targetUser' => $user,
            'statuses' => AccountStatus::values(),
            'assignedRoles' => $user->roles->pluck('name')->values()->all(),
            'directPermissions' => $user->getDirectPermissions()->pluck('name')->values()->all(),
            'availableRoles' => Role::query()
                ->with('permissions:id,name')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'display_name_en', 'display_name_ar', 'description_en', 'description_ar', 'is_protected'])
                ->map(static fn (Role $r): array => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'display_name_en' => $r->display_name_en,
                    'display_name_ar' => $r->display_name_ar,
                    'description_en' => $r->description_en,
                    'description_ar' => $r->description_ar,
                    'is_protected' => $r->is_protected,
                    'permissions' => $r->permissions->pluck('name')->values()->all(),
                ])->values()->all(),
            'availablePermissions' => Permission::query()
                ->orderBy('module')
                ->orderBy('name')
                ->get(['id', 'name', 'module', 'display_name_en', 'display_name_ar']),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $newStatus = isset($validated['status'])
            ? AccountStatus::from((string) $validated['status'])
            : $user->status;

        $this->governance->assertNotLastSchoolAdministrator($user, null, $newStatus);

        $email = isset($validated['email']) && trim((string) $validated['email']) !== ''
            ? Str::lower(trim((string) $validated['email']))
            : null;

        $user->forceFill([
            'name' => (string) $validated['name'],
            'username' => Str::lower(trim((string) $validated['username'])),
            'email' => $email,
            'phone' => isset($validated['phone']) && trim((string) $validated['phone']) !== '' ? trim((string) $validated['phone']) : null,
            'preferred_locale' => Locale::from((string) $validated['preferred_locale']),
            'status' => $newStatus,
            'must_change_password' => (bool) ($validated['must_change_password'] ?? $user->must_change_password),
        ])->save();

        if ($request->has('roles')) {
            /** @var list<string> $roleNames */
            $roleNames = array_values(array_map('strval', $validated['roles'] ?? []));
            $this->governance->assertNoPrivilegeEscalation($actor, $roleNames);
            $this->governance->assertNotLastSchoolAdministrator($user, $roleNames, $newStatus);
            $user->syncRoles($roleNames);
        }

        if ($request->has('direct_permissions')) {
            /** @var list<string> $directPermissions */
            $directPermissions = array_values(array_unique(array_map('strval', (array) $request->input('direct_permissions', []))));
            $validDirect = $directPermissions !== []
                ? Permission::query()->whereIn('name', $directPermissions)->pluck('name')->all()
                : [];
            $user->syncPermissions($validDirect);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (! $newStatus->canAuthenticate()) {
            $this->sessions->revokeAllSessions($user, null, $request->user());
        }

        return redirect()->route('admin.users.show', $user)
            ->with('success', __('User account updated successfully.'));
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $this->authorize('updateStatus', $user);

        $validated = $request->validate([
            'status' => ['required', Rule::in(AccountStatus::values())],
        ]);

        $newStatus = AccountStatus::from((string) $validated['status']);
        $this->governance->assertNotLastSchoolAdministrator($user, null, $newStatus);

        $user->forceFill(['status' => $newStatus])->save();

        if (! $newStatus->canAuthenticate()) {
            $this->sessions->revokeAllSessions($user, null, $request->user());
        }

        $eventType = match ($newStatus) {
            AccountStatus::Active => AuthEventType::AccountActivated,
            AccountStatus::Suspended => AuthEventType::AccountSuspended,
            AccountStatus::Disabled => AuthEventType::AccountDisabled,
            AccountStatus::Archived => AuthEventType::AccountArchived,
            default => AuthEventType::AccountDisabled,
        };

        $this->authLogs->record(
            eventType: $eventType,
            result: 'success',
            user: $user,
            request: $request,
            metadata: ['actor_id' => $request->user()?->id, 'status' => $newStatus->value],
        );

        return back()->with('success', __('Account status updated.'));
    }

    public function syncRoles(Request $request, User $user): RedirectResponse
    {
        $this->authorize('assignRoles', $user);

        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'roles' => ['present', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
            'direct_permissions' => ['sometimes', 'array'],
            'direct_permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        /** @var list<string> $roleNames */
        $roleNames = array_values(array_map('strval', $validated['roles']));
        /** @var list<string> $directPermissions */
        $directPermissions = array_values(array_map('strval', $validated['direct_permissions'] ?? []));

        if ($directPermissions !== [] && ! $actor->can('users.assign_permissions')) {
            abort(403, 'Unauthorized to assign direct permissions.');
        }

        $this->governance->assertNoPrivilegeEscalation($actor, $roleNames, $directPermissions);
        $this->governance->assertNotLastSchoolAdministrator($user, $roleNames, null);

        DB::transaction(function () use ($user, $roleNames, $directPermissions, $validated, $actor, $request): void {
            $user->syncRoles($roleNames);

            if (array_key_exists('direct_permissions', $validated)) {
                $user->syncPermissions($directPermissions);
            }

            $this->authLogs->record(
                eventType: AuthEventType::RolesUpdated,
                result: 'success',
                user: $user,
                request: $request,
                metadata: [
                    'actor_id' => $actor->id,
                    'roles' => $roleNames,
                    'direct_permissions_count' => count($directPermissions),
                ],
            );
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', __('Roles and permissions updated.'));
    }

    public function revokeSessions(Request $request, User $user): RedirectResponse
    {
        $this->authorize('revokeSessions', $user);

        $sessionId = $request->filled('session_id') ? (string) $request->string('session_id') : null;

        if ($sessionId !== null) {
            $this->sessions->revokeSession($user, $sessionId, $request->user());
        } else {
            $except = $request->boolean('keep_current') && $request->user()?->id === $user->id
                ? $request->session()->getId()
                : null;
            $this->sessions->revokeAllSessions($user, $except, $request->user());
        }

        return back()->with('success', __('Sessions revoked successfully.'));
    }

    public function initiatePasswordReset(Request $request, User $user): RedirectResponse
    {
        $this->authorize('resetPassword', $user);

        $validated = $request->validate([
            'force_change' => ['boolean'],
            'revoke_sessions' => ['boolean'],
            'send_reset_link' => ['boolean'],
        ]);

        if ((bool) ($validated['force_change'] ?? true)) {
            $user->forceFill(['must_change_password' => true])->save();
        }

        if ((bool) ($validated['revoke_sessions'] ?? false)) {
            $this->sessions->revokeAllSessions($user, null, $request->user());
        }

        $linkSent = false;
        if ((bool) ($validated['send_reset_link'] ?? false) && $user->email !== null) {
            PasswordBroker::broker()->sendResetLink(['email' => $user->email]);
            $linkSent = true;
        }

        $this->authLogs->record(
            eventType: AuthEventType::PasswordResetRequested,
            result: 'success',
            user: $user,
            request: $request,
            metadata: [
                'actor_id' => $request->user()?->id,
                'force_change' => (bool) ($validated['force_change'] ?? true),
                'link_sent' => $linkSent,
            ],
        );

        return back()->with('success', __('Password reset procedure initiated.'));
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', User::class);

        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'user_ids' => ['required', 'array', 'min:1', 'max:200'],
            'user_ids.*' => ['integer'],
            'action' => ['required', 'string', 'in:activate,suspend,archive,revoke_sessions'],
        ]);

        $action = $validated['action'];
        $targets = User::query()->whereIn('id', $validated['user_ids'])->get();

        $affected = 0;
        $skippedProtected = 0;

        foreach ($targets as $target) {
            // Never allow self-suspension/archiving or bulk modifying protected School Administrator accounts
            if (in_array($action, ['suspend', 'archive'], true) && ($target->id === $actor->id || $target->isSchoolAdministrator())) {
                $skippedProtected++;

                continue;
            }

            if ($action === 'revoke_sessions') {
                $this->sessions->revokeAllSessions($target, $target->id === $actor->id ? $request->session()->getId() : null, $actor);
                $affected++;

                continue;
            }

            $newStatus = match ($action) {
                'activate' => AccountStatus::Active,
                'suspend' => AccountStatus::Suspended,
                'archive' => AccountStatus::Archived,
            };

            $target->forceFill(['status' => $newStatus])->save();

            if ($newStatus !== AccountStatus::Active) {
                $this->sessions->revokeAllSessions($target, null, $actor);
            }

            $eventType = match ($newStatus) {
                AccountStatus::Active => AuthEventType::AccountActivated,
                AccountStatus::Suspended => AuthEventType::AccountSuspended,
                default => AuthEventType::AccountArchived,
            };

            $this->authLogs->record(
                eventType: $eventType,
                result: 'success',
                user: $target,
                request: $request,
                metadata: [
                    'actor_id' => $actor->id,
                    'bulk' => true,
                    'action' => $action,
                ],
            );

            $affected++;
        }

        $message = __(':count account(s) updated.', ['count' => $affected]);
        if ($skippedProtected > 0) {
            $message .= ' '.__(':skipped protected account(s) skipped.', ['skipped' => $skippedProtected]);
        }

        return back()->with('success', $message);
    }
}
