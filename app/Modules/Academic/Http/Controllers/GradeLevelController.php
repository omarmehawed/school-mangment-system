<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Shared\Exceptions\BusinessRuleViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GradeLevelController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $stageId = $request->integer('stage_id');

        $grades = GradeLevel::query()
            ->with('stage:id,name_en,name_ar,code')
            ->withCount(['classes', 'subjectOfferings'])
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('name_en', 'like', "%{$search}%")
                ->orWhere('name_ar', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")))
            ->when($stageId > 0, fn ($q) => $q->where('educational_stage_id', $stageId))
            ->orderBy('educational_stage_id')
            ->orderBy('display_order')
            ->get();

        return Inertia::render('academic/grade-levels', [
            'gradeLevels' => $grades,
            'stages' => EducationalStage::query()->orderBy('display_order')->get(['id', 'name_en', 'name_ar']),
            'statuses' => RecordStatus::values(),
            'filters' => ['search' => $search, 'stage_id' => $stageId ?: ''],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'educational_stage_id' => ['required', 'integer', 'exists:educational_stages,id'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', 'unique:grade_levels,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'display_order' => ['required', 'integer', 'min:1'],
            'min_age' => ['nullable', 'integer', 'min:1', 'max:30'],
            'max_age' => ['nullable', 'integer', 'gte:min_age', 'max:30'],
            'default_capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        GradeLevel::query()->create([...$validated, 'status' => RecordStatus::Active]);

        return back()->with('success', __('Grade level created.'));
    }

    public function update(Request $request, GradeLevel $gradeLevel): RedirectResponse
    {
        $validated = $request->validate([
            'educational_stage_id' => ['required', 'integer', 'exists:educational_stages,id'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', Rule::unique('grade_levels', 'code')->ignore($gradeLevel->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'display_order' => ['required', 'integer', 'min:1'],
            'default_capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'status' => ['sometimes', Rule::in(RecordStatus::values())],
        ]);

        $gradeLevel->update($validated);

        return back()->with('success', __('Grade level updated.'));
    }

    public function destroy(GradeLevel $gradeLevel): RedirectResponse
    {
        if ($gradeLevel->classes()->exists() || $gradeLevel->subjectOfferings()->exists()) {
            throw new BusinessRuleViolationException(
                message: 'Cannot delete a grade level referenced by classes or subject offerings. Archive it instead.',
                errorCode: 'GRADE_LEVEL_REFERENCED',
            );
        }

        $gradeLevel->delete();

        return back()->with('success', __('Grade level deleted.'));
    }
}
