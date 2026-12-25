<?php

declare(strict_types=1);

namespace App\Modules\Results\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Results\Enums\PromotionDecision;
use App\Modules\Results\Models\PromotionRun;
use App\Modules\Results\Models\PromotionRunItem;
use App\Modules\Results\Services\AcademicYearPromotionService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PromotionWizardController extends Controller
{
    public function __construct(
        private readonly AcademicYearPromotionService $promotionService,
    ) {}

    public function index(Request $request): Response
    {
        $runId = $request->integer('run_id') ?: null;
        $activeRun = $runId !== null
            ? PromotionRun::query()->with(['branch', 'fromAcademicYear', 'toAcademicYear', 'items.student', 'items.fromGradeLevel', 'items.toGradeLevel'])->find($runId)
            : PromotionRun::query()->with(['branch', 'fromAcademicYear', 'toAcademicYear', 'items.student', 'items.fromGradeLevel', 'items.toGradeLevel'])->latest('id')->first();

        return Inertia::render('results/promotion-wizard', [
            'activeRun' => $activeRun,
            'runs' => PromotionRun::query()
                ->with(['branch', 'fromAcademicYear', 'toAcademicYear'])
                ->orderByDesc('id')
                ->limit(15)
                ->get(),
            'lookups' => [
                'branches' => Branch::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
                'academicYears' => AcademicYear::query()->orderByDesc('id')->get(['id', 'name_en', 'name_ar', 'is_current']),
                'gradeLevels' => GradeLevel::query()->orderBy('id')->get(['id', 'name_en', 'name_ar']),
                'decisions' => array_map(static fn (PromotionDecision $d): string => $d->value, PromotionDecision::cases()),
            ],
        ]);
    }

    public function checklist(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'from_academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'to_academic_year_id' => ['required', 'integer', 'exists:academic_years,id', 'different:from_academic_year_id'],
        ]);

        $run = $this->promotionService->createOrRefreshChecklist(
            (int) $validated['branch_id'],
            (int) $validated['from_academic_year_id'],
            (int) $validated['to_academic_year_id'],
        );

        return redirect()->route('results.promotion.wizard', ['run_id' => $run->id])
            ->with('success', 'Promotion checklist evaluated.');
    }

    public function simulate(PromotionRun $promotionRun): RedirectResponse
    {
        $this->promotionService->simulate($promotionRun);

        return redirect()->route('results.promotion.wizard', ['run_id' => $promotionRun->id])
            ->with('success', 'Promotion simulation completed.');
    }

    public function override(Request $request, PromotionRunItem $item): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'string'],
            'to_grade_level_id' => ['nullable', 'integer', 'exists:grade_levels,id'],
            'override_reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $this->promotionService->overrideItem(
            $item,
            PromotionDecision::from((string) $validated['decision']),
            isset($validated['to_grade_level_id']) ? (int) $validated['to_grade_level_id'] : null,
            (string) $validated['override_reason'],
        );

        return back()->with('success', 'Promotion decision overridden.');
    }

    public function approve(Request $request, PromotionRun $promotionRun): RedirectResponse
    {
        $this->promotionService->approve($promotionRun, (int) $request->user()?->id);

        return back()->with('success', 'Promotion run approved.');
    }

    public function execute(Request $request, PromotionRun $promotionRun): RedirectResponse
    {
        $this->promotionService->dispatchExecution($promotionRun, (int) $request->user()?->id);

        return back()->with('success', 'Promotion execution queued.');
    }
}
