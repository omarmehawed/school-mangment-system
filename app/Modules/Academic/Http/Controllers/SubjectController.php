<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Enums\SubjectType;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SubjectController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $categoryId = $request->integer('category_id');
        $departmentId = $request->integer('department_id');
        $status = trim((string) $request->string('status'));

        $subjects = Subject::query()
            ->with(['category:id,name_en,name_ar', 'academicDepartment:id,name_en,name_ar'])
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('name_en', 'like', "%{$search}%")
                ->orWhere('name_ar', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")))
            ->when($categoryId > 0, fn ($q) => $q->where('subject_category_id', $categoryId))
            ->when($departmentId > 0, fn ($q) => $q->where('academic_department_id', $departmentId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderBy('display_order')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('academic/subjects', [
            'subjects' => $subjects,
            'categories' => SubjectCategory::query()->orderBy('display_order')->get(['id', 'name_en', 'name_ar']),
            'departments' => AcademicDepartment::query()->orderBy('display_order')->get(['id', 'name_en', 'name_ar']),
            'subjectTypes' => SubjectType::values(),
            'statuses' => RecordStatus::values(),
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId ?: '',
                'department_id' => $departmentId ?: '',
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', 'unique:subjects,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'subject_category_id' => ['nullable', 'integer', 'exists:subject_categories,id'],
            'academic_department_id' => ['nullable', 'integer', 'exists:academic_departments,id'],
            'subject_type' => ['required', Rule::in(SubjectType::values())],
            'display_color' => ['nullable', 'string', 'max:20'],
            'display_order' => ['required', 'integer', 'min:1'],
        ]);

        Subject::query()->create([...$validated, 'status' => RecordStatus::Active]);

        return back()->with('success', __('Subject created.'));
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', Rule::unique('subjects', 'code')->ignore($subject->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'subject_category_id' => ['nullable', 'integer', 'exists:subject_categories,id'],
            'academic_department_id' => ['nullable', 'integer', 'exists:academic_departments,id'],
            'subject_type' => ['required', Rule::in(SubjectType::values())],
            'display_color' => ['nullable', 'string', 'max:20'],
            'display_order' => ['required', 'integer', 'min:1'],
            'status' => ['sometimes', Rule::in(RecordStatus::values())],
        ]);

        $subject->update($validated);

        return back()->with('success', __('Subject updated.'));
    }
}
