<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Services\AuthorizationScopeService;
use App\Modules\Portals\Models\LostAndFoundItem;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class LostAndFoundAdminController extends Controller
{
    public function __construct(
        private readonly AuthorizationScopeService $scopeService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $scope = $this->scopeService->effectiveScope($actor);
        $allowedBranchIds = $scope === AuthorizationScope::SchoolWide
            ? null
            : $this->scopeService->assignedBranchIds($actor);

        $baseQuery = LostAndFoundItem::query()
            ->with(['branch:id,name_en,name_ar', 'publisher:id,name'])
            ->when($allowedBranchIds !== null, static function (Builder $q) use ($allowedBranchIds): void {
                if ($allowedBranchIds === []) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn('branch_id', $allowedBranchIds);
                }
            });

        $kpis = [
            'total' => (clone $baseQuery)->count(),
            'draft' => (clone $baseQuery)->where('status', LostAndFoundItem::STATUS_DRAFT)->count(),
            'published' => (clone $baseQuery)->where('status', LostAndFoundItem::STATUS_PUBLISHED)->count(),
            'returned' => (clone $baseQuery)->whereIn('status', [LostAndFoundItem::STATUS_CLAIMED, LostAndFoundItem::STATUS_RETURNED, LostAndFoundItem::STATUS_RESOLVED])->count(),
            'archived' => (clone $baseQuery)->where('status', LostAndFoundItem::STATUS_ARCHIVED)->count(),
        ];

        $items = (clone $baseQuery)
            ->when($request->filled('search'), static function (Builder $q) use ($request): void {
                $term = trim((string) $request->string('search'));
                $q->where(static function (Builder $sub) use ($term): void {
                    $sub->where('title', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")
                        ->orWhere('location_found', 'like', "%{$term}%")
                        ->orWhere('claimed_by_name', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('status'), static fn (Builder $q) => $q->where('status', (string) $request->string('status')))
            ->when($request->filled('branch_id'), static fn (Builder $q) => $q->where('branch_id', $request->integer('branch_id')))
            ->latest('found_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $branches = Branch::query()
            ->when($allowedBranchIds !== null, static fn (Builder $q) => $allowedBranchIds === [] ? $q->whereRaw('1 = 0') : $q->whereIn('id', $allowedBranchIds))
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_ar']);

        return Inertia::render('student-affairs/lost-and-found', [
            'kpis' => $kpis,
            'items' => $items,
            'branches' => $branches,
            'filters' => [
                'search' => (string) $request->string('search'),
                'status' => $request->filled('status') ? (string) $request->string('status') : '',
                'branch_id' => $request->filled('branch_id') ? $request->integer('branch_id') : null,
            ],
            'can' => [
                'manage' => $actor->can('lost_and_found.manage') || $actor->can('student_affairs.cases.manage') || $actor->isSchoolAdministrator(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:2000'],
            'found_date' => ['required', 'date'],
            'location_found' => ['required', 'string', 'max:255'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'string', 'in:draft,published'],
        ]);

        $this->assertBranchAuthorized($actor, (int) $validated['branch_id']);

        LostAndFoundItem::query()->create([
            ...$validated,
            'published_by' => $actor->id,
        ]);

        return back()->with('success', __('Lost & Found item recorded successfully.'));
    }

    public function update(Request $request, LostAndFoundItem $item): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->assertBranchAuthorized($actor, (int) $item->branch_id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:2000'],
            'found_date' => ['required', 'date'],
            'location_found' => ['required', 'string', 'max:255'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'string', 'in:draft,published,claimed,returned,resolved,archived'],
        ]);

        $item->update($validated);

        return back()->with('success', __('Lost & Found item updated.'));
    }

    public function recordReturn(Request $request, LostAndFoundItem $item): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->assertBranchAuthorized($actor, (int) $item->branch_id);

        $validated = $request->validate([
            'claimed_by_name' => ['required', 'string', 'max:150'],
            'claimed_by_contact' => ['nullable', 'string', 'max:150'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'string', 'in:claimed,returned,resolved'],
        ]);

        $item->update([
            'claimed_by_name' => $validated['claimed_by_name'],
            'claimed_by_contact' => $validated['claimed_by_contact'] ?? null,
            'internal_notes' => $validated['internal_notes'] ?? $item->internal_notes,
            'status' => $validated['status'],
            'returned_at' => now(),
            'returned_by' => $actor->id,
        ]);

        return back()->with('success', __('Claim / return recorded successfully.'));
    }

    private function assertBranchAuthorized(User $actor, int $branchId): void
    {
        if ($this->scopeService->effectiveScope($actor) === AuthorizationScope::SchoolWide) {
            return;
        }

        abort_unless(in_array($branchId, $this->scopeService->assignedBranchIds($actor), true), 403);
    }
}
