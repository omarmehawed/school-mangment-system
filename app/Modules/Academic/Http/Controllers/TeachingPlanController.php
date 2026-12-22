<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\CurriculumUnit;
use App\Modules\Academic\Models\CurriculumVersion;
use App\Modules\Academic\Models\SubjectOffering;
use App\Modules\Academic\Models\TeachingPlan;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Shared\Exceptions\BusinessRuleViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeachingPlanController extends Controller
{
    public function __construct(
        private readonly AcademicYearContext $yearContext,
    ) {}

    public function index(): Response
    {
        $selectedYearId = $this->yearContext->selectedYearId();

        return Inertia::render('academic/teaching-plans', [
            'plans' => TeachingPlan::query()
                ->when($selectedYearId !== null, fn ($q) => $q->where('academic_year_id', $selectedYearId))
                ->with([
                    'academicYear:id,name_en,name_ar',
                    'branch:id,name_en,name_ar',
                    'gradeLevel:id,name_en,name_ar',
                    'subjectOffering.subject:id,name_en,name_ar,code',
                    'curriculumVersion.curriculum:id,name_en,name_ar',
                    'items.unit:id,name_en,name_ar,code',
                ])
                ->latest('id')
                ->get(),
            'offerings' => SubjectOffering::query()
                ->when($selectedYearId !== null, fn ($q) => $q->where('academic_year_id', $selectedYearId))
                ->with(['academicYear:id,name_en', 'branch:id,name_en', 'gradeLevel:id,name_en', 'subject:id,name_en,name_ar'])
                ->get(),
            'versions' => CurriculumVersion::query()->with(['curriculum:id,name_en,name_ar,grade_level_id,subject_id', 'units:id,curriculum_version_id,name_en,name_ar,code'])->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject_offering_id' => ['required', 'integer', 'exists:subject_offerings,id'],
            'curriculum_version_id' => ['required', 'integer', 'exists:curriculum_versions,id'],
            'title' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var SubjectOffering $offering */
        $offering = SubjectOffering::query()->findOrFail((int) $validated['subject_offering_id']);
        /** @var CurriculumVersion $version */
        $version = CurriculumVersion::query()->with('curriculum')->findOrFail((int) $validated['curriculum_version_id']);

        if (
            $version->curriculum === null ||
            $version->curriculum->subject_id !== $offering->subject_id ||
            $version->curriculum->grade_level_id !== $offering->grade_level_id
        ) {
            throw new BusinessRuleViolationException(
                message: 'The selected curriculum version does not match the subject offering grade level and subject.',
                errorCode: 'CURRICULUM_OFFERING_MISMATCH',
            );
        }

        TeachingPlan::query()->create([
            'academic_year_id' => $offering->academic_year_id,
            'branch_id' => $offering->branch_id,
            'grade_level_id' => $offering->grade_level_id,
            'subject_offering_id' => $offering->id,
            'curriculum_version_id' => $version->id,
            'title' => (string) $validated['title'],
            'description' => $validated['description'] ?? null,
            'status' => 'draft',
        ]);

        return back()->with('success', __('Teaching plan created.'));
    }

    public function storeItem(Request $request, TeachingPlan $teachingPlan): RedirectResponse
    {
        $validated = $request->validate([
            'curriculum_unit_id' => ['required', 'integer', 'exists:curriculum_units,id'],
            'planned_start_date' => ['required', 'date'],
            'planned_end_date' => ['required', 'date', 'after_or_equal:planned_start_date'],
            'sequence_number' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var CurriculumUnit $unit */
        $unit = CurriculumUnit::query()->findOrFail((int) $validated['curriculum_unit_id']);
        if ($unit->curriculum_version_id !== $teachingPlan->curriculum_version_id) {
            throw new BusinessRuleViolationException(
                message: 'The selected curriculum unit does not belong to this teaching plan\'s curriculum version.',
                errorCode: 'UNIT_VERSION_MISMATCH',
            );
        }

        $teachingPlan->items()->create([...$validated, 'status' => 'planned']);

        return back()->with('success', __('Teaching plan item added.'));
    }
}
