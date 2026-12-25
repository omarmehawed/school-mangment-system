<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Examinations\Models\ExamType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class ExamTypeController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:exam_types,code'],
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'allows_online' => ['boolean'],
            'allows_paper' => ['boolean'],
            'needs_committees' => ['boolean'],
            'needs_invigilators' => ['boolean'],
            'retake_allowed' => ['boolean'],
            'auto_grading_allowed' => ['boolean'],
            'grading_component_id' => ['nullable', 'integer', 'exists:grading_components,id'],
            'separate_pass_mark' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        ExamType::query()->create($validated);

        return back()->with('success', 'Exam type created successfully.');
    }

    public function update(Request $request, ExamType $examType): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('exam_types', 'code')->ignore($examType->id)],
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'allows_online' => ['boolean'],
            'allows_paper' => ['boolean'],
            'needs_committees' => ['boolean'],
            'needs_invigilators' => ['boolean'],
            'retake_allowed' => ['boolean'],
            'auto_grading_allowed' => ['boolean'],
            'grading_component_id' => ['nullable', 'integer', 'exists:grading_components,id'],
            'separate_pass_mark' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $examType->update($validated);

        return back()->with('success', 'Exam type updated successfully.');
    }

    public function toggleActive(ExamType $examType): RedirectResponse
    {
        $examType->update(['is_active' => ! $examType->is_active]);

        return back()->with('success', 'Exam type status updated.');
    }
}
