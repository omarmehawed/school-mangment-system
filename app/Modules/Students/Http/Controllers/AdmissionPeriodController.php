<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Enums\AdmissionPeriodStatus;
use App\Modules\Students\Models\AdmissionPeriod;
use App\Modules\Students\Models\StudentDocumentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class AdmissionPeriodController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('students/admission-periods', [
            'periods' => AdmissionPeriod::query()
                ->with(['academicYear:id,name_en,name_ar', 'branch:id,name_en,name_ar', 'eligibleGradeLevels:id,name_en,name_ar', 'documentRequirements.documentType:id,name_en,name_ar'])
                ->withCount('applications')
                ->orderByDesc('start_date')
                ->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar']),
            'branches' => Branch::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'gradeLevels' => GradeLevel::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'name_en', 'name_ar']),
            'documentTypes' => StudentDocumentType::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'statuses' => AdmissionPeriodStatus::values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:191'],
            'name_ar' => ['required', 'string', 'max:191'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'application_capacity' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', Rule::in(AdmissionPeriodStatus::values())],
            'description' => ['nullable', 'string', 'max:2000'],
            'grade_level_ids' => ['array'],
            'grade_level_ids.*' => ['integer', 'exists:grade_levels,id'],
        ]);

        $period = AdmissionPeriod::query()->create([
            'name_en' => $validated['name_en'],
            'name_ar' => $validated['name_ar'],
            'academic_year_id' => (int) $validated['academic_year_id'],
            'branch_id' => (int) $validated['branch_id'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'application_capacity' => $validated['application_capacity'] ?? null,
            'status' => AdmissionPeriodStatus::from($validated['status']),
            'description' => $validated['description'] ?? null,
            'created_by' => $actor->id,
        ]);

        if (! empty($validated['grade_level_ids'])) {
            $period->eligibleGradeLevels()->sync($validated['grade_level_ids']);
        }

        return back()->with('success', __('Admission period created successfully.'));
    }

    public function changeStatus(Request $request, AdmissionPeriod $period): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(AdmissionPeriodStatus::values())],
        ]);

        $period->update(['status' => AdmissionPeriodStatus::from($validated['status'])]);

        return back()->with('success', __('Admission period status updated.'));
    }

    public function storeRequirement(Request $request, AdmissionPeriod $period): RedirectResponse
    {
        $validated = $request->validate([
            'document_type_id' => ['required', 'integer', 'exists:student_document_types,id'],
            'grade_level_id' => ['nullable', 'integer', 'exists:grade_levels,id'],
            'is_required' => ['boolean'],
        ]);

        $period->documentRequirements()->updateOrCreate(
            [
                'document_type_id' => (int) $validated['document_type_id'],
                'grade_level_id' => isset($validated['grade_level_id']) ? (int) $validated['grade_level_id'] : null,
            ],
            [
                'is_required' => (bool) ($validated['is_required'] ?? true),
            ],
        );

        return back()->with('success', __('Admission document requirement saved.'));
    }
}
