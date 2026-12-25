<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Examinations\Enums\ExamPeriodStatus;
use App\Modules\Examinations\Enums\TimetableBehavior;
use App\Modules\Examinations\Models\ExamPeriod;
use App\Modules\Examinations\Services\ExamScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class ExamPeriodController extends Controller
{
    public function __construct(
        private readonly ExamScopeService $scopeService,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'name_en' => ['required', 'string', 'max:180'],
            'name_ar' => ['required', 'string', 'max:180'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'timetable_behavior' => ['required', Rule::enum(TimetableBehavior::class)],
            'status' => ['sometimes', Rule::enum(ExamPeriodStatus::class)],
            'grade_level_ids' => ['sometimes', 'array'],
            'grade_level_ids.*' => ['integer', 'exists:grade_levels,id'],
        ]);

        abort_unless($this->scopeService->canAccessBranch($user, (int) $validated['branch_id']), 403);

        $gradeLevelIds = $validated['grade_level_ids'] ?? [];
        unset($validated['grade_level_ids']);

        $period = ExamPeriod::query()->create($validated);
        if (is_array($gradeLevelIds) && $gradeLevelIds !== []) {
            $period->gradeLevels()->sync($gradeLevelIds);
        }

        return back()->with('success', 'Exam period created successfully.');
    }

    public function update(Request $request, ExamPeriod $examPeriod): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessBranch($user, $examPeriod->branch_id), 403);

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'name_en' => ['required', 'string', 'max:180'],
            'name_ar' => ['required', 'string', 'max:180'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'timetable_behavior' => ['required', Rule::enum(TimetableBehavior::class)],
            'status' => ['sometimes', Rule::enum(ExamPeriodStatus::class)],
            'grade_level_ids' => ['sometimes', 'array'],
            'grade_level_ids.*' => ['integer', 'exists:grade_levels,id'],
        ]);

        abort_unless($this->scopeService->canAccessBranch($user, (int) $validated['branch_id']), 403);

        $gradeLevelIds = $validated['grade_level_ids'] ?? null;
        unset($validated['grade_level_ids']);

        $examPeriod->update($validated);
        if (is_array($gradeLevelIds)) {
            $examPeriod->gradeLevels()->sync($gradeLevelIds);
        }

        return back()->with('success', 'Exam period updated successfully.');
    }

    public function updateStatus(Request $request, ExamPeriod $examPeriod): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessBranch($user, $examPeriod->branch_id), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ExamPeriodStatus::class)],
        ]);

        $examPeriod->update(['status' => $validated['status']]);

        return back()->with('success', 'Exam period status updated.');
    }
}
