<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\AcademicDepartment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AcademicDepartmentController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));

        $departments = AcademicDepartment::query()
            ->withCount('subjects')
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('name_en', 'like', "%{$search}%")
                ->orWhere('name_ar', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")))
            ->orderBy('display_order')
            ->get();

        return Inertia::render('academic/departments', [
            'departments' => $departments,
            'statuses' => RecordStatus::values(),
            'filters' => ['search' => $search],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', 'unique:academic_departments,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'display_order' => ['required', 'integer', 'min:1'],
        ]);

        AcademicDepartment::query()->create([...$validated, 'status' => RecordStatus::Active]);

        return back()->with('success', __('Academic department created.'));
    }

    public function update(Request $request, AcademicDepartment $academicDepartment): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', Rule::unique('academic_departments', 'code')->ignore($academicDepartment->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'display_order' => ['required', 'integer', 'min:1'],
            'status' => ['sometimes', Rule::in(RecordStatus::values())],
        ]);

        $academicDepartment->update($validated);

        return back()->with('success', __('Academic department updated.'));
    }
}
