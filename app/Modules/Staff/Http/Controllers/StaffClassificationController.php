<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SchoolSetup\Models\SchoolDepartment;
use App\Modules\Staff\Models\EmployeeDocumentType;
use App\Modules\Staff\Models\EmploymentType;
use App\Modules\Staff\Models\JobPosition;
use App\Modules\Staff\Models\StaffCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class StaffClassificationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('staff/classifications', [
            'categories' => StaffCategory::query()->withCount('jobPositions')->orderBy('display_order')->orderBy('name_en')->get(),
            'positions' => JobPosition::query()
                ->with(['category:id,name_en,name_ar,code', 'defaultDepartment:id,name_en,name_ar'])
                ->withCount('employmentRecords')
                ->orderBy('display_order')
                ->orderBy('name_en')
                ->get(),
            'employmentTypes' => EmploymentType::query()->withCount('employmentRecords')->orderBy('name_en')->get(),
            'documentTypes' => EmployeeDocumentType::query()->withCount('documents')->orderBy('name_en')->get(),
            'departments' => SchoolDepartment::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', 'unique:staff_categories,code'],
            'staff_type' => ['nullable', Rule::in(['teacher', 'administrative', 'support', 'other'])],
            'description' => ['nullable', 'string', 'max:1000'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        StaffCategory::query()->create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'staff_type' => $validated['staff_type'] ?? 'administrative',
            'display_order' => $validated['display_order'] ?? 0,
            'status' => 'active',
        ]);

        return back()->with('success', __('Staff category created successfully.'));
    }

    public function updateCategory(Request $request, StaffCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', Rule::unique('staff_categories', 'code')->ignore($category->id)],
            'staff_type' => ['nullable', Rule::in(['teacher', 'administrative', 'support', 'other'])],
            'description' => ['nullable', 'string', 'max:1000'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'status' => ['required', Rule::in(['active', 'archived'])],
        ]);

        $category->update([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'staff_type' => $validated['staff_type'] ?? $category->staff_type ?? 'administrative',
        ]);

        return back()->with('success', __('Staff category updated successfully.'));
    }

    public function destroyCategory(StaffCategory $category): RedirectResponse
    {
        if ($category->jobPositions()->exists()) {
            return back()->withErrors(['category' => __('Cannot delete a staff category referenced by job positions. Archive it instead.')]);
        }

        $category->delete();

        return back()->with('success', __('Staff category deleted successfully.'));
    }

    public function storePosition(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'staff_category_id' => ['required', 'integer', 'exists:staff_categories,id'],
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', 'unique:job_positions,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_school_department_id' => ['nullable', 'integer', 'exists:school_departments,id'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        JobPosition::query()->create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'display_order' => $validated['display_order'] ?? 0,
            'status' => 'active',
        ]);

        return back()->with('success', __('Job position created successfully.'));
    }

    public function updatePosition(Request $request, JobPosition $position): RedirectResponse
    {
        $validated = $request->validate([
            'staff_category_id' => ['required', 'integer', 'exists:staff_categories,id'],
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', Rule::unique('job_positions', 'code')->ignore($position->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_school_department_id' => ['nullable', 'integer', 'exists:school_departments,id'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'status' => ['required', Rule::in(['active', 'archived'])],
        ]);

        $position->update([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
        ]);

        return back()->with('success', __('Job position updated successfully.'));
    }

    public function destroyPosition(JobPosition $position): RedirectResponse
    {
        if ($position->employmentRecords()->exists()) {
            return back()->withErrors(['position' => __('Cannot delete a job position referenced by employment records. Archive it instead.')]);
        }

        $position->delete();

        return back()->with('success', __('Job position deleted successfully.'));
    }

    public function storeEmploymentType(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', 'unique:employment_types,code'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        EmploymentType::query()->create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'status' => 'active',
        ]);

        return back()->with('success', __('Employment type created successfully.'));
    }

    public function updateEmploymentType(Request $request, EmploymentType $employmentType): RedirectResponse
    {
        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', Rule::unique('employment_types', 'code')->ignore($employmentType->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'archived'])],
        ]);

        $employmentType->update([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
        ]);

        return back()->with('success', __('Employment type updated successfully.'));
    }

    public function destroyEmploymentType(EmploymentType $employmentType): RedirectResponse
    {
        if ($employmentType->employmentRecords()->exists()) {
            return back()->withErrors(['employment_type' => __('Cannot delete an employment type referenced by employment records. Archive it instead.')]);
        }

        $employmentType->delete();

        return back()->with('success', __('Employment type deleted successfully.'));
    }

    public function storeDocumentType(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', 'unique:employee_document_types,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'requires_expiry_date' => ['boolean'],
            'is_sensitive' => ['boolean'],
        ]);

        EmployeeDocumentType::query()->create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'requires_expiry_date' => (bool) ($validated['requires_expiry_date'] ?? false),
            'is_sensitive' => (bool) ($validated['is_sensitive'] ?? false),
            'status' => 'active',
        ]);

        return back()->with('success', __('Document type created successfully.'));
    }

    public function destroyDocumentType(EmployeeDocumentType $documentType): RedirectResponse
    {
        if ($documentType->documents()->exists()) {
            return back()->withErrors(['document_type' => __('Cannot delete a document type referenced by uploaded documents.')]);
        }

        $documentType->delete();

        return back()->with('success', __('Document type deleted successfully.'));
    }
}
