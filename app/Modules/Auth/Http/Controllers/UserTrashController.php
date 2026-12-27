<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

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

        DB::transaction(static function () use ($user, $actor): void {
            $user->forceFill([
                'status' => AccountStatus::Disabled,
                'deleted_by' => $actor->id,
            ])->saveQuietly();
            $user->delete();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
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
}
