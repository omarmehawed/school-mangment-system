<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SchoolSetup\Enums\GradingSystem;
use App\Modules\SchoolSetup\Models\GradingPolicy;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use App\Shared\Exceptions\BusinessRuleViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GradingPolicyController extends Controller
{
    public function __construct(
        private readonly SchoolSetupService $setupService,
    ) {}

    public function index(): Response
    {
        $school = $this->setupService->getOrInitializeSchool();

        return Inertia::render('school-setup/grading', [
            'policies' => GradingPolicy::query()
                ->where('school_profile_id', $school->id)
                ->with(['scales', 'components', 'academicYear:id,name_en,name_ar'])
                ->latest('id')
                ->get(),
            'academicYears' => $school->academicYears()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar']),
            'gradingSystems' => GradingSystem::values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $school = $this->setupService->getOrInitializeSchool();

        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:191'],
            'name_ar' => ['required', 'string', 'max:191'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'grading_system' => ['required', Rule::in(GradingSystem::values())],
            'stage_scope' => ['nullable', 'string', 'max:64'],
            'min_score' => ['required', 'numeric', 'min:0'],
            'max_score' => ['required', 'numeric', 'gt:min_score'],
            'passing_score' => ['required', 'numeric', 'gte:min_score', 'lte:max_score'],
            'decimal_precision' => ['required', 'integer', 'min:0', 'max:4'],
            'rounding_rule' => ['required', Rule::in(['half_up', 'floor', 'ceil', 'none'])],
            'scales' => ['nullable', 'array'],
            'scales.*.label' => ['required_with:scales', 'string', 'max:40'],
            'scales.*.min_score' => ['required_with:scales', 'numeric'],
            'scales.*.max_score' => ['required_with:scales', 'numeric'],
            'scales.*.gpa_value' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'components' => ['nullable', 'array'],
            'components.*.name_en' => ['required_with:components', 'string', 'max:150'],
            'components.*.name_ar' => ['required_with:components', 'string', 'max:150'],
            'components.*.weight' => ['required_with:components', 'numeric', 'gt:0', 'lte:100'],
        ]);

        /** @var list<array{label: string, min_score: numeric-string|int|float, max_score: numeric-string|int|float, gpa_value?: numeric-string|int|float|null}> $scales */
        $scales = $validated['scales'] ?? [];
        $this->assertValidScales($scales, (float) $validated['min_score'], (float) $validated['max_score']);

        /** @var list<array{name_en: string, name_ar: string, weight: numeric-string|int|float}> $components */
        $components = $validated['components'] ?? [];
        if ($components !== []) {
            $totalWeight = array_sum(array_map(static fn (array $c): float => (float) $c['weight'], $components));
            if (abs($totalWeight - 100.0) > 0.01) {
                throw new BusinessRuleViolationException(
                    message: "Assessment component weights must sum to 100% (got {$totalWeight}%).",
                    errorCode: 'INVALID_COMPONENT_WEIGHTS',
                );
            }
        }

        DB::transaction(function () use ($school, $validated, $scales, $components): void {
            $policy = GradingPolicy::query()->create([
                'school_profile_id' => $school->id,
                'academic_year_id' => $validated['academic_year_id'] ?? null,
                'name_en' => (string) $validated['name_en'],
                'name_ar' => (string) $validated['name_ar'],
                'grading_system' => (string) $validated['grading_system'],
                'stage_scope' => $validated['stage_scope'] ?? null,
                'min_score' => $validated['min_score'],
                'max_score' => $validated['max_score'],
                'passing_score' => $validated['passing_score'],
                'decimal_precision' => (int) $validated['decimal_precision'],
                'rounding_rule' => (string) $validated['rounding_rule'],
                'status' => 'active',
            ]);

            foreach ($scales as $idx => $scale) {
                $policy->scales()->create([
                    'label' => $scale['label'],
                    'min_score' => $scale['min_score'],
                    'max_score' => $scale['max_score'],
                    'gpa_value' => $scale['gpa_value'] ?? null,
                    'sort_order' => $idx + 1,
                ]);
            }

            foreach ($components as $idx => $component) {
                $policy->components()->create([
                    'name_en' => $component['name_en'],
                    'name_ar' => $component['name_ar'],
                    'weight' => $component['weight'],
                    'sort_order' => $idx + 1,
                ]);
            }
        });

        return back()->with('success', __('Grading policy saved successfully.'));
    }

    /**
     * @param  list<array{label: string, min_score: numeric-string|int|float, max_score: numeric-string|int|float, gpa_value?: numeric-string|int|float|null}>  $scales
     */
    private function assertValidScales(array $scales, float $policyMin, float $policyMax): void
    {
        if ($scales === []) {
            return;
        }

        $sorted = $scales;
        usort($sorted, static fn (array $a, array $b): int => ((float) $a['min_score']) <=> ((float) $b['min_score']));

        $prevMax = null;
        foreach ($sorted as $scale) {
            $min = (float) $scale['min_score'];
            $max = (float) $scale['max_score'];
            if ($min > $max || $min < $policyMin || $max > $policyMax) {
                throw new BusinessRuleViolationException(
                    message: "Grade scale '{$scale['label']}' has invalid score boundaries.",
                    errorCode: 'INVALID_GRADE_SCALE_BOUNDS',
                );
            }
            if ($prevMax !== null && $min <= $prevMax) {
                throw new BusinessRuleViolationException(
                    message: "Grade scale '{$scale['label']}' overlaps with another scale range.",
                    errorCode: 'GRADE_SCALE_OVERLAP',
                );
            }
            $prevMax = $max;
        }
    }
}
