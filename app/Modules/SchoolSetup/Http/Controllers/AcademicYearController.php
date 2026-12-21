<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SchoolSetup\Enums\AcademicYearStatus;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use App\Shared\Exceptions\BusinessRuleViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AcademicYearController extends Controller
{
    public function __construct(
        private readonly SchoolSetupService $setupService,
    ) {}

    public function index(): Response
    {
        $school = $this->setupService->getOrInitializeSchool();

        return Inertia::render('school-setup/academic-years', [
            'academicYears' => $school->academicYears()->with('terms')->orderByDesc('start_date')->get(),
            'statuses' => AcademicYearStatus::values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $school = $this->setupService->getOrInitializeSchool();

        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', 'unique:academic_years,code'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'status' => ['sometimes', Rule::in(AcademicYearStatus::values())],
            'is_current' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $isCurrent = (bool) ($validated['is_current'] ?? false);

        DB::transaction(function () use ($school, $validated, $isCurrent): void {
            if ($isCurrent) {
                $school->academicYears()->update(['is_current' => false]);
            }

            $school->academicYears()->create([
                ...$validated,
                'status' => $validated['status'] ?? ($isCurrent ? AcademicYearStatus::Active->value : AcademicYearStatus::Draft->value),
                'is_current' => $isCurrent,
            ]);
        });

        return back()->with('success', __('Academic year created successfully.'));
    }

    public function update(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', Rule::unique('academic_years', 'code')->ignore($academicYear->id)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'status' => ['sometimes', Rule::in(AcademicYearStatus::values())],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $academicYear->update($validated);

        return back()->with('success', __('Academic year updated successfully.'));
    }

    public function setCurrent(AcademicYear $academicYear): RedirectResponse
    {
        if (in_array($academicYear->status, [AcademicYearStatus::Closed, AcademicYearStatus::Archived], true)) {
            throw new BusinessRuleViolationException(
                message: 'Closed or archived academic years cannot be set as the current year.',
                errorCode: 'INVALID_CURRENT_ACADEMIC_YEAR',
            );
        }

        DB::transaction(function () use ($academicYear): void {
            AcademicYear::query()
                ->where('school_profile_id', $academicYear->school_profile_id)
                ->update(['is_current' => false]);

            $academicYear->update([
                'is_current' => true,
                'status' => AcademicYearStatus::Active,
            ]);
        });

        return back()->with('success', __('Current academic year updated.'));
    }

    public function storeTerm(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', Rule::unique('academic_terms', 'code')->where('academic_year_id', $academicYear->id)],
            'sequence' => ['required', 'integer', 'min:1', 'max:12'],
            'start_date' => ['required', 'date', 'after_or_equal:'.$academicYear->start_date->toDateString(), 'before_or_equal:'.$academicYear->end_date->toDateString()],
            'end_date' => ['required', 'date', 'after:start_date', 'before_or_equal:'.$academicYear->end_date->toDateString()],
            'status' => ['sometimes', Rule::in(['draft', 'active', 'closed', 'archived'])],
        ]);

        $overlaps = $academicYear->terms()
            ->where('start_date', '<=', $validated['end_date'])
            ->where('end_date', '>=', $validated['start_date'])
            ->exists();

        if ($overlaps) {
            throw new BusinessRuleViolationException(
                message: 'Term date range overlaps with an existing term in this academic year.',
                errorCode: 'ACADEMIC_TERM_OVERLAP',
            );
        }

        $academicYear->terms()->create([
            ...$validated,
            'status' => $validated['status'] ?? 'draft',
        ]);

        return back()->with('success', __('Academic term created successfully.'));
    }

    public function updateTerm(Request $request, AcademicTerm $term): RedirectResponse
    {
        /** @var AcademicYear $year */
        $year = $term->academicYear;

        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'sequence' => ['required', 'integer', 'min:1', 'max:12'],
            'start_date' => ['required', 'date', 'after_or_equal:'.$year->start_date->toDateString(), 'before_or_equal:'.$year->end_date->toDateString()],
            'end_date' => ['required', 'date', 'after:start_date', 'before_or_equal:'.$year->end_date->toDateString()],
            'status' => ['required', Rule::in(['draft', 'active', 'closed', 'archived'])],
        ]);

        $overlaps = $year->terms()
            ->where('id', '!=', $term->id)
            ->where('start_date', '<=', $validated['end_date'])
            ->where('end_date', '>=', $validated['start_date'])
            ->exists();

        if ($overlaps) {
            throw new BusinessRuleViolationException(
                message: 'Term date range overlaps with another term in this academic year.',
                errorCode: 'ACADEMIC_TERM_OVERLAP',
            );
        }

        $term->update($validated);

        return back()->with('success', __('Academic term updated successfully.'));
    }
}
