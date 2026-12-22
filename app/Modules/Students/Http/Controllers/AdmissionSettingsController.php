<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\EducationalSystem;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use App\Modules\Students\Models\AcademicYearOpenGrade;
use App\Modules\Students\Models\AdmissionFormSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class AdmissionSettingsController extends Controller
{
    public function __construct(
        private readonly SchoolSetupService $schoolSetup,
    ) {}

    public function index(Request $request): Response
    {
        $academicYears = AcademicYear::query()->orderByDesc('is_current')->orderByDesc('start_date')->get(['id', 'code', 'name_en', 'name_ar', 'start_date', 'end_date', 'is_current', 'status']);
        $selectedYearId = (int) ($request->query('academic_year_id') ?: ($academicYears->first()?->id ?? 0));

        $openGrades = AcademicYearOpenGrade::query()
            ->where('academic_year_id', $selectedYearId)
            ->get()
            ->keyBy('grade_level_id');

        $grades = GradeLevel::query()
            ->with(['stage:id,name_en,name_ar', 'educationalSystem:id,name_en,name_ar,code'])
            ->where('status', 'active')
            ->orderBy('display_order')
            ->get()
            ->map(static function (GradeLevel $g) use ($openGrades): array {
                $og = $openGrades->get($g->id);

                return [
                    'id' => $g->id,
                    'code' => $g->code,
                    'name_en' => $g->name_en,
                    'name_ar' => $g->name_ar,
                    'stage_name_en' => $g->stage?->name_en,
                    'stage_name_ar' => $g->stage?->name_ar,
                    'educational_system_id' => $g->educational_system_id,
                    'is_open_for_admission' => $og ? $og->is_open_for_admission : true,
                    'capacity' => $og?->capacity ?? $g->default_capacity,
                ];
            });

        $currentYear = $academicYears->firstWhere('id', $selectedYearId) ?? $academicYears->first();

        return Inertia::render('students/admission-settings', [
            'settings' => AdmissionFormSetting::singleton(),
            'educationalSystems' => EducationalSystem::query()->orderBy('display_order')->orderBy('name_en')->get(),
            'academicYears' => $academicYears,
            'selectedYearId' => $selectedYearId,
            'publicApplyUrl' => $currentYear ? url('/apply/'.$currentYear->code) : url('/apply'),
            'grades' => $grades,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enabled_sections' => ['required', 'array'],
            'terms_version' => ['required', 'string', 'max:32'],
            'consent_data_collection_en' => ['required', 'string', 'max:2000'],
            'consent_data_collection_ar' => ['required', 'string', 'max:2000'],
            'consent_privacy_en' => ['required', 'string', 'max:2000'],
            'consent_privacy_ar' => ['required', 'string', 'max:2000'],
            'consent_school_rules_en' => ['required', 'string', 'max:2000'],
            'consent_school_rules_ar' => ['required', 'string', 'max:2000'],
            'consent_photos_en' => ['required', 'string', 'max:2000'],
            'consent_photos_ar' => ['required', 'string', 'max:2000'],
            'configured_documents' => ['required', 'array'],
            'second_language_options' => ['nullable', 'array'],
            'heard_about_options' => ['nullable', 'array'],
        ]);

        AdmissionFormSetting::singleton()->update($validated);

        return back()->with('success', __('Admission form settings saved successfully.'));
    }

    public function storeEducationalSystem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', 'unique:educational_systems,code'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $school = $this->schoolSetup->getOrInitializeSchool();

        EducationalSystem::query()->create([
            'school_profile_id' => $school->id,
            'name_en' => $validated['name_en'],
            'name_ar' => $validated['name_ar'],
            'code' => strtoupper(trim($validated['code'])),
            'description' => $validated['description'] ?? null,
            'display_order' => (int) EducationalSystem::query()->max('display_order') + 1,
            'status' => 'active',
        ]);

        return back()->with('success', __('Educational system added successfully.'));
    }

    public function destroyEducationalSystem(EducationalSystem $educationalSystem): RedirectResponse
    {
        $educationalSystem->delete();

        return back()->with('success', __('Educational system removed.'));
    }

    public function updateOpenGrades(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'grades' => ['required', 'array'],
            'grades.*.grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'grades.*.educational_system_id' => ['nullable', 'integer', 'exists:educational_systems,id'],
            'grades.*.is_open_for_admission' => ['required', 'boolean'],
            'grades.*.capacity' => ['nullable', 'integer', 'min:1', 'max:2000'],
        ]);

        foreach ($validated['grades'] as $row) {
            AcademicYearOpenGrade::query()->updateOrCreate(
                [
                    'academic_year_id' => (int) $validated['academic_year_id'],
                    'grade_level_id' => (int) $row['grade_level_id'],
                ],
                [
                    'educational_system_id' => $row['educational_system_id'] ?? null,
                    'is_open_for_admission' => (bool) $row['is_open_for_admission'],
                    'capacity' => $row['capacity'] ?? null,
                ],
            );

            if (array_key_exists('educational_system_id', $row)) {
                GradeLevel::query()
                    ->where('id', (int) $row['grade_level_id'])
                    ->update(['educational_system_id' => $row['educational_system_id']]);
            }
        }

        return back()->with('success', __('Open admission grades updated for the selected academic year.'));
    }
}
