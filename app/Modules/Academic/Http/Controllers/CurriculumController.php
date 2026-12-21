<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\CurriculumVersionStatus;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\CurriculumUnit;
use App\Modules\Academic\Models\CurriculumVersion;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\Subject;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Shared\Exceptions\BusinessRuleViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CurriculumController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('academic/curricula', [
            'curricula' => Curriculum::query()
                ->with([
                    'stage:id,name_en,name_ar',
                    'gradeLevel:id,name_en,name_ar',
                    'subject:id,name_en,name_ar,code',
                    'versions.units.objectives',
                ])
                ->latest('id')
                ->get(),
            'stages' => EducationalStage::query()->orderBy('display_order')->get(['id', 'name_en', 'name_ar']),
            'gradeLevels' => GradeLevel::query()->orderBy('display_order')->get(['id', 'educational_stage_id', 'name_en', 'name_ar']),
            'subjects' => Subject::query()->orderBy('display_order')->get(['id', 'name_en', 'name_ar', 'code']),
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar']),
            'versionStatuses' => CurriculumVersionStatus::values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:191'],
            'name_en' => ['required', 'string', 'max:191'],
            'code' => ['required', 'string', 'max:64', 'unique:curricula,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'educational_stage_id' => ['required', 'integer', 'exists:educational_stages,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'education_system_reference' => ['nullable', 'string', 'max:120'],
        ]);

        /** @var GradeLevel $grade */
        $grade = GradeLevel::query()->findOrFail((int) $validated['grade_level_id']);
        if ($grade->educational_stage_id !== (int) $validated['educational_stage_id']) {
            throw new BusinessRuleViolationException(
                message: 'The selected grade level does not belong to the chosen educational stage.',
                errorCode: 'GRADE_STAGE_MISMATCH',
            );
        }

        Curriculum::query()->create([...$validated, 'status' => RecordStatus::Active]);

        return back()->with('success', __('Curriculum created.'));
    }

    public function storeVersion(Request $request, Curriculum $curriculum): RedirectResponse
    {
        $validated = $request->validate([
            'version_number' => ['required', 'string', 'max:32', Rule::unique('curriculum_versions', 'version_number')->where('curriculum_id', $curriculum->id)],
            'version_name' => ['required', 'string', 'max:191'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'change_notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['sometimes', Rule::in(CurriculumVersionStatus::values())],
        ]);

        $status = (string) ($validated['status'] ?? CurriculumVersionStatus::Draft->value);

        if ($status === CurriculumVersionStatus::Active->value) {
            $conflict = $curriculum->versions()
                ->where('status', CurriculumVersionStatus::Active->value)
                ->where('academic_year_id', $validated['academic_year_id'] ?? null)
                ->exists();

            if ($conflict) {
                throw new BusinessRuleViolationException(
                    message: 'An active curriculum version already exists for this scope. Retire the previous version first.',
                    errorCode: 'CONFLICTING_ACTIVE_VERSION',
                );
            }
        }

        $curriculum->versions()->create([...$validated, 'status' => $status]);

        return back()->with('success', __('Curriculum version created.'));
    }

    public function storeUnit(Request $request, CurriculumVersion $version): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:191'],
            'name_en' => ['required', 'string', 'max:191'],
            'code' => ['required', 'string', 'max:64', Rule::unique('curriculum_units', 'code')->where('curriculum_version_id', $version->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'sequence_number' => ['required', 'integer', 'min:1'],
            'estimated_duration' => ['nullable', 'string', 'max:64'],
        ]);

        $version->units()->create([...$validated, 'status' => RecordStatus::Active]);

        return back()->with('success', __('Curriculum unit created.'));
    }

    public function storeObjective(Request $request, CurriculumUnit $unit): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sequence_number' => ['required', 'integer', 'min:1'],
            'assessment_indicator' => ['nullable', 'string', 'max:500'],
        ]);

        $unit->objectives()->create([...$validated, 'status' => RecordStatus::Active]);

        return back()->with('success', __('Learning objective created.'));
    }
}
