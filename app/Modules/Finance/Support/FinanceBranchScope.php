<?php

declare(strict_types=1);

namespace App\Modules\Finance\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class FinanceBranchScope
{
    /**
     * Returns null if the user has school-wide financial visibility,
     * or a list of allowed branch IDs if the user is branch-scoped.
     *
     * @return list<int>|null
     */
    public static function allowedBranchIds(User $user): ?array
    {
        if ($user->isSchoolAdministrator()) {
            return null;
        }

        $branchIds = [];
        if (Schema::hasTable('user_branch_assignments')) {
            $branchIds = DB::table('user_branch_assignments')
                ->where('user_id', $user->id)
                ->pluck('branch_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        if ($branchIds !== []) {
            return array_values($branchIds);
        }

        if ($user->hasRole('Branch Manager')) {
            return [];
        }

        return null;
    }

    /**
     * Resolves the effective branch IDs for a read/filter/report query.
     * Aborts with 403 if a branch-scoped user explicitly requests an unauthorized branch_id.
     *
     * @return list<int>|null
     */
    public static function resolveFilterBranchIds(User $user, ?int $requestedBranchId): ?array
    {
        $allowed = self::allowedBranchIds($user);

        // Fall back to Top-Bar SessionBranchContext when no explicit branch_id query param is provided
        if ($requestedBranchId === null) {
            $sessionBranchId = app(\App\Modules\Auth\Contracts\BranchContext::class)->activeBranchId();
            if ($sessionBranchId !== null) {
                if ($allowed === null || in_array($sessionBranchId, $allowed, true)) {
                    $requestedBranchId = $sessionBranchId;
                }
            }
        }

        if ($allowed === null) {
            return $requestedBranchId !== null ? [$requestedBranchId] : null;
        }

        if ($requestedBranchId !== null) {
            if (! in_array($requestedBranchId, $allowed, true)) {
                abort(403, 'Unauthorized branch access.');
            }

            return [$requestedBranchId];
        }

        return $allowed;
    }

    /**
     * Enforces that the user is authorized to access or mutate a resource in the given branch.
     */
    public static function assertBranchAccess(User $user, ?int $branchId): void
    {
        $allowed = self::allowedBranchIds($user);

        if ($allowed === null) {
            return;
        }

        if ($branchId === null || ! in_array($branchId, $allowed, true)) {
            abort(403, 'Unauthorized branch access.');
        }
    }

    /**
     * Applies a resolved branch scope (null = all, [] = none, list<int> = whereIn) to an Eloquent query.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<int>|null  $branchIds
     * @return Builder<TModel>
     */
    public static function applyToQuery(Builder $query, ?array $branchIds, string $column = 'branch_id'): Builder
    {
        if ($branchIds === null) {
            return $query;
        }

        if ($branchIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($column, $branchIds);
    }
}
