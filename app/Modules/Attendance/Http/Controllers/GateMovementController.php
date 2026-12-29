<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Attendance\Models\SchoolGateDevice;
use App\Modules\Attendance\Models\StudentGateMovement;
use App\Modules\Attendance\Services\GateMovementService;
use App\Modules\Auth\Contracts\BranchContext;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Services\AuthorizationScopeService;
use App\Modules\Portals\Enums\GuardianAbility;
use App\Modules\Portals\Policies\GuardianAccessPolicy;
use App\Modules\Portals\Services\PortalAccessService;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phase 9 (GA-3, GA-4): Staff daily gate movement log + manual fallback + exceptions report,
 * plus read-only Student Portal and Parent Portal gate movement views.
 */
final class GateMovementController extends Controller
{
    public function __construct(
        private readonly GateMovementService $gateService,
        private readonly AuthorizationScopeService $scopeService,
        private readonly BranchContext $branchContext,
        private readonly PortalAccessService $portalAccess,
        private readonly GuardianAccessPolicy $guardianPolicy,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $scope = $this->scopeService->effectiveScope($actor);
        $allowedBranchIds = $scope === AuthorizationScope::SchoolWide
            ? null
            : $this->scopeService->assignedBranchIds($actor);

        $branches = Branch::query()
            ->when($allowedBranchIds !== null, static fn ($q) => $allowedBranchIds === [] ? $q->whereRaw('1 = 0') : $q->whereIn('id', $allowedBranchIds))
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_ar']);

        $selectedBranchId = $request->filled('branch_id')
            ? $request->integer('branch_id')
            : ($this->branchContext->activeBranchId() ?? $branches->first()?->id);

        if ($selectedBranchId !== null && $allowedBranchIds !== null) {
            abort_unless(in_array($selectedBranchId, $allowedBranchIds, true), 403);
        }

        $date = $request->filled('date') ? (string) $request->string('date') : now()->toDateString();
        $direction = (string) $request->query('direction', 'all');
        $dayStart = Carbon::parse($date)->startOfDay();
        $dayEnd = Carbon::parse($date)->endOfDay();

        $movements = $selectedBranchId !== null
            ? StudentGateMovement::query()
                ->with([
                    'student:id,student_number,first_name,last_name,first_name_en,last_name_en,first_name_ar,last_name_ar',
                    'device:id,name,type',
                    'recorder:id,name',
                ])
                ->where('branch_id', $selectedBranchId)
                ->whereBetween('occurred_at', [$dayStart, $dayEnd])
                ->when(in_array($direction, ['in', 'out'], true), static fn ($q) => $q->where('direction', $direction))
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->paginate(max(1, min((int) $request->integer('per_page', 30), 100)))
                ->withQueryString()
            : null;

        $exceptions = $selectedBranchId !== null
            ? $this->gateService->dailyExceptionsReport($selectedBranchId, $date)
            : [
                'entered_no_lesson_attendance' => [],
                'entered_marked_absent' => [],
                'exited_without_early_departure' => [],
            ];

        $devices = $selectedBranchId !== null
            ? SchoolGateDevice::query()
                ->where('branch_id', $selectedBranchId)
                ->orderBy('name')
                ->get(['id', 'name', 'type', 'is_active', 'last_seen_at'])
            : collect();

        return Inertia::render('attendance/gate-movements', [
            'movements' => $movements,
            'exceptions' => $exceptions,
            'devices' => $devices,
            'filters' => [
                'branch_id' => $selectedBranchId,
                'date' => $date,
                'direction' => $direction,
            ],
            'options' => [
                'branches' => $branches,
            ],
            'can' => [
                'record' => $actor->can('attendance.gate.record') || $actor->isSchoolAdministrator(),
            ],
        ]);
    }

    public function storeManual(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'direction' => ['required', 'string', 'in:in,out'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'occurred_at' => ['nullable', 'date'],
        ]);

        $this->gateService->recordManual(
            actor: $actor,
            studentId: (int) $validated['student_id'],
            direction: (string) $validated['direction'],
            reason: (string) $validated['reason'],
            occurredAt: isset($validated['occurred_at']) ? Carbon::parse((string) $validated['occurred_at']) : null,
        );

        return back()->with('success', __('Gate movement recorded.'));
    }

    public function studentIndex(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $student = $this->portalAccess->resolveStudentForUser($actor);

        $movements = StudentGateMovement::query()
            ->with(['device:id,name,type', 'branch:id,name_en,name_ar'])
            ->where('student_id', $student->id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(max(1, min((int) $request->integer('per_page', 25), 100)))
            ->withQueryString();

        return Inertia::render('portals/student/gate-movements', [
            'movements' => $movements,
        ]);
    }

    public function parentIndex(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $guardian = $this->portalAccess->resolveGuardianForUser($actor);
        $rawChildId = $request->query('child_id');
        $requestedChildId = is_numeric($rawChildId) ? (int) $rawChildId : null;

        if ($requestedChildId !== null) {
            $this->guardianPolicy->assertCanAccess($actor, $requestedChildId, GuardianAbility::Academic);
        }

        $linkedStudents = $this->guardianPolicy
            ->linkedStudentsQuery($actor, GuardianAbility::Academic)
            ->orderBy('id')
            ->get(['id', 'student_number', 'first_name', 'last_name', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']);

        $selectedStudent = $requestedChildId !== null
            ? $linkedStudents->firstWhere('id', $requestedChildId)
            : $linkedStudents->first();

        $movements = $selectedStudent !== null
            ? StudentGateMovement::query()
                ->with(['device:id,name,type', 'branch:id,name_en,name_ar'])
                ->where('student_id', $selectedStudent->id)
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->paginate(max(1, min((int) $request->integer('per_page', 25), 100)))
                ->withQueryString()
            : null;

        return Inertia::render('portals/parent/gate-movements', [
            'guardian_id' => $guardian->id,
            'children' => $linkedStudents->map(static fn ($s): array => [
                'id' => $s->id,
                'student_number' => $s->student_number,
                'name_en' => trim(($s->first_name_en ?? $s->first_name ?? '').' '.($s->last_name_en ?? $s->last_name ?? '')),
                'name_ar' => trim(($s->first_name_ar ?? $s->first_name ?? '').' '.($s->last_name_ar ?? $s->last_name ?? '')),
            ])->values()->all(),
            'selected_child_id' => $selectedStudent?->id,
            'movements' => $movements,
        ]);
    }
}
