<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\EducationalStage;
use App\Shared\Exceptions\BusinessRuleViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EducationalStageController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $status = trim((string) $request->string('status'));

        $stages = EducationalStage::query()
            ->withCount('gradeLevels')
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('name_en', 'like', "%{$search}%")
                ->orWhere('name_ar', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        return Inertia::render('academic/stages', [
            'stages' => $stages,
            'statuses' => RecordStatus::values(),
            'filters' => ['search' => $search, 'status' => $status],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', 'unique:educational_stages,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'display_order' => ['required', 'integer', 'min:1'],
            'min_age' => ['nullable', 'integer', 'min:1', 'max:30'],
            'max_age' => ['nullable', 'integer', 'gte:min_age', 'max:30'],
        ]);

        EducationalStage::query()->create([...$validated, 'status' => RecordStatus::Active]);

        return back()->with('success', __('Educational stage created.'));
    }

    public function update(Request $request, EducationalStage $stage): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', Rule::unique('educational_stages', 'code')->ignore($stage->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'display_order' => ['required', 'integer', 'min:1'],
            'min_age' => ['nullable', 'integer', 'min:1', 'max:30'],
            'max_age' => ['nullable', 'integer', 'gte:min_age', 'max:30'],
            'status' => ['sometimes', Rule::in(RecordStatus::values())],
        ]);

        $stage->update($validated);

        return back()->with('success', __('Educational stage updated.'));
    }

    public function destroy(EducationalStage $stage): RedirectResponse
    {
        if ($stage->gradeLevels()->exists()) {
            throw new BusinessRuleViolationException(
                message: 'Cannot delete an educational stage referenced by grade levels. Archive it instead.',
                errorCode: 'STAGE_REFERENCED',
            );
        }

        $stage->delete();

        return back()->with('success', __('Educational stage deleted.'));
    }
}
