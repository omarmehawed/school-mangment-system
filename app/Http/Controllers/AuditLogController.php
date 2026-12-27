<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SystemAuditLog;
use App\Models\User;
use App\Modules\Auth\Contracts\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class AuditLogController extends Controller
{
    public function index(Request $request, BranchContext $branchContext): Response
    {
        $perPage = max(1, min((int) $request->integer('per_page', 30), 100));
        $search = trim((string) $request->query('search', ''));
        $action = trim((string) $request->query('action', 'all'));
        $actorId = $request->filled('actor_id') ? $request->integer('actor_id') : null;
        $module = trim((string) $request->query('module', 'all'));
        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));
        $activeBranchId = $branchContext->activeBranchId();

        $query = SystemAuditLog::query()
            ->with(['actor' => static fn ($q) => $q->withTrashed()->select(['id', 'name', 'email', 'avatar_path'])]);

        if ($activeBranchId !== null) {
            $query->where(static fn (Builder $q) => $q->whereNull('branch_id')->orWhere('branch_id', $activeBranchId));
        }
        if ($search !== '') {
            $query->where(static function (Builder $q) use ($search): void {
                $like = "%{$search}%";
                $q->where('entity_label', 'like', $like)
                    ->orWhere('auditable_type', 'like', $like);
            });
        }
        if (in_array($action, ['created', 'updated', 'deleted', 'restored', 'force_deleted'], true)) {
            $query->where('action', $action);
        }
        if ($actorId !== null) {
            $query->where('actor_id', $actorId);
        }
        if ($module !== '' && $module !== 'all') {
            $query->where('auditable_type', 'like', "%{$module}%");
        }
        if ($fromDate !== '') {
            $query->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate !== '') {
            $query->whereDate('created_at', '<=', $toDate);
        }

        $paginator = $query
            ->select(['id', 'branch_id', 'actor_id', 'action', 'auditable_type', 'auditable_id', 'entity_label', 'old_values', 'new_values', 'ip_address', 'created_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate($perPage)
            ->withQueryString();

        $paginator->through(static fn (SystemAuditLog $log): array => [
            'id' => $log->id,
            'action' => $log->action,
            'auditable_type' => class_basename($log->auditable_type),
            'auditable_id' => $log->auditable_id,
            'entity_label' => $log->entity_label,
            'old_values' => $log->old_values,
            'new_values' => $log->new_values,
            'ip_address' => $log->ip_address,
            'created_at' => $log->created_at?->toIso8601String(),
            'actor' => $log->actor !== null ? [
                'id' => $log->actor->id,
                'name' => $log->actor->name,
                'avatar_url' => $log->actor->avatar_thumb_url ?? $log->actor->avatar_url,
            ] : null,
        ]);

        $actors = User::query()
            ->orderBy('name')
            ->limit(150)
            ->get(['id', 'name']);

        return Inertia::render('admin/audit-logs', [
            'logs' => $paginator,
            'actors' => $actors,
            'filters' => [
                'search' => $search,
                'action' => $action,
                'actor_id' => $actorId ? (string) $actorId : '',
                'module' => $module,
                'from_date' => $fromDate,
                'to_date' => $toDate,
            ],
        ]);
    }
}
