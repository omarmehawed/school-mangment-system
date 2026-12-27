<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\SystemAuditLog;
use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;

final class UserTrashController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $perPage = max(1, min((int) $request->integer('per_page', 25), 100));
        $search = trim((string) $request->query('search', ''));

        $query = User::onlyTrashed()
            ->with([
                'deleter' => static fn ($q) => $q->withTrashed()->select(['id', 'name', 'avatar_path']),
                'roles:id,name',
            ]);

        if ($search !== '') {
            $query->where(static function (Builder $q) use ($search): void {
                $like = "%{$search}%";
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('username', 'like', $like);
            });
        }

        $paginator = $query
            ->orderByDesc('deleted_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->through(static fn (User $u): array => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'avatar_url' => $u->avatar_thumb_url ?? $u->avatar_url,
            'roles' => $u->roles->pluck('name')->values()->all(),
            'deleted_at' => $u->deleted_at?->toIso8601String(),
            'deleted_by' => $u->deleter !== null ? [
                'id' => $u->deleter->id,
                'name' => $u->deleter->name,
                'avatar_url' => $u->deleter->avatar_thumb_url ?? $u->deleter->avatar_url,
            ] : null,
        ]);

        return Inertia::render('admin/users/trash', [
            'users' => $paginator,
            'filters' => ['search' => $search],
            'can' => [
                'restore' => $actor->can('users.trash.restore') || $actor->isSchoolAdministrator(),
                'force_delete' => $actor->can('users.trash.force_delete') || $actor->isSchoolAdministrator(),
            ],
        ]);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        if ($actor->id === $user->id) {
            return back()->with('error', __('You cannot delete your own account.'));
        }

        DB::transaction(static function () use ($user, $actor, $request): void {
            $user->forceFill([
                'status' => AccountStatus::Disabled,
                'deleted_by' => $actor->id,
            ])->saveQuietly();
            $user->delete();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            if (Schema::hasTable('system_audit_logs')) {
                SystemAuditLog::query()->create([
                    'actor_id' => $actor->id,
                    'action' => 'deleted',
                    'auditable_type' => User::class,
                    'auditable_id' => $user->id,
                    'entity_label' => "{$user->name} ({$user->username})",
                    'old_values' => ['email' => $user->email, 'username' => $user->username],
                    'new_values' => ['status' => AccountStatus::Disabled->value],
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            }
        });

        return back()->with('success', __('User moved to Trash and all active sessions revoked.'));
    }

    public function restore(Request $request, int $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $target = User::onlyTrashed()->findOrFail($user);
        $target->restore();
        $target->forceFill([
            'status' => AccountStatus::Active,
            'deleted_by' => null,
            'updated_by' => $actor->id,
        ])->saveQuietly();

        return back()->with('success', __('User restored cleanly from Trash.'));
    }

    public function forceDelete(Request $request, int $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $target = User::onlyTrashed()->with('roles:id,name')->findOrFail($user);

        if ($actor->id === $target->id) {
            return back()->with('error', __('You cannot permanently delete your own account.'));
        }

        try {
            DB::transaction(static function () use ($target, $actor, $request): void {
                if (Schema::hasTable('system_audit_logs')) {
                    SystemAuditLog::query()->create([
                        'actor_id' => $actor->id,
                        'action' => 'force_deleted',
                        'auditable_type' => User::class,
                        'auditable_id' => $target->id,
                        'entity_label' => "{$target->name} ({$target->username})",
                        'old_values' => [
                            'name' => $target->name,
                            'username' => $target->username,
                            'email' => $target->email,
                            'roles' => $target->roles->pluck('name')->values()->all(),
                        ],
                        'new_values' => null,
                        'ip_address' => $request->ip(),
                        'created_at' => now(),
                    ]);
                }

                $target->syncRoles([]);
                $target->syncPermissions([]);

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $target->id)->delete();
                }

                $target->forceDelete();
            });
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            if ($sqlState === '23000' || str_contains(strtolower($e->getMessage()), 'constraint')) {
                return back()->with(
                    'error',
                    $actor->preferred_locale?->value === 'ar'
                        ? 'لا يمكن الحذف النهائي لهذا المستخدم لارتباطه بسجلات مالية أو تاريخية محمية في النظام.'
                        : 'This user cannot be permanently deleted because they are referenced by protected accounting or historical records.'
                );
            }

            throw $e;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', __('User permanently deleted from the system.'));
    }
}
