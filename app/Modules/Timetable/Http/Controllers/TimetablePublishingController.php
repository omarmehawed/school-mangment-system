<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\TimetableChangeLog;
use App\Modules\Timetable\Models\TimetableSetting;
use App\Modules\Timetable\Models\TimetableTemplate;
use App\Modules\Timetable\Models\TimetableVersion;
use App\Modules\Timetable\Services\TimetablePublishingService;
use App\Modules\Timetable\Services\TimetableValidationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class TimetablePublishingController extends Controller
{
    public function __construct(
        private readonly TimetableValidationService $validationService,
        private readonly TimetablePublishingService $publishingService,
    ) {}

    public function index(Request $request): Response
    {
        $versions = TimetableVersion::query()
            ->with([
                'branch:id,name_en,name_ar',
                'academicYear:id,name_en,name_ar',
                'academicTerm:id,name_en,name_ar',
                'template:id,name_en,name_ar',
                'creator:id,name',
                'approver:id,name',
                'publisher:id,name',
            ])
            ->withCount('entries')
            ->orderByDesc('id')
            ->get();

        $selectedVersionId = $request->integer('version_id') ?: ($versions->first()?->id ?? 0);
        $selectedVersion = $versions->firstWhere('id', $selectedVersionId);
        $validation = $selectedVersion ? $this->validationService->validate($selectedVersion) : null;

        return Inertia::render('timetable/publishing', [
            'versions' => $versions,
            'selectedVersion' => $selectedVersion,
            'validation' => $validation,
            'settings' => TimetableSetting::current(),
            'branches' => Branch::query()->where('status', 'active')->orderByDesc('is_default')->get(['id', 'name_en', 'name_ar']),
            'academicYears' => AcademicYear::query()->orderByDesc('is_current')->get(['id', 'name_en', 'name_ar']),
            'terms' => AcademicTerm::query()->orderBy('start_date')->get(['id', 'academic_year_id', 'name_en', 'name_ar']),
            'templates' => TimetableTemplate::query()->where('status', 'active')->orderByDesc('id')->get(['id', 'branch_id', 'name_en', 'name_ar']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'timetable_template_id' => ['required', 'integer', 'exists:timetable_templates,id'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_ar' => ['required', 'string', 'max:160'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $nextNumber = ((int) TimetableVersion::query()
            ->where('branch_id', $validated['branch_id'])
            ->where('academic_year_id', $validated['academic_year_id'])
            ->max('version_number')) + 1;

        $version = TimetableVersion::query()->create(array_merge($validated, [
            'version_number' => $nextNumber,
            'status' => TimetableVersionStatus::Draft,
            'created_by' => $request->user()?->id,
        ]));

        TimetableChangeLog::record('version.created', $version->id, null, $request->user()?->id, null, $version->toArray());

        return back()->with('success', 'Draft timetable version created.');
    }

    public function validateVersion(Request $request, TimetableVersion $version): RedirectResponse
    {
        $report = $this->publishingService->validateVersion($version, $request->user());

        $msg = $report['ready_to_publish']
            ? 'Validation passed! This version is complete and ready to publish.'
            : "Validation found {$report['missing_cells_count']} empty cells, ".count($report['subject_load_gaps'])." subject load gaps, and {$report['hard_conflicts_count']} hard conflicts.";

        return back()->with($report['ready_to_publish'] ? 'success' : 'error', $msg);
    }

    public function approve(Request $request, TimetableVersion $version): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->publishingService->approveVersion($version, $request->user(), $validated['note'] ?? null);

        return back()->with('success', 'Timetable version approved.');
    }

    public function publish(Request $request, TimetableVersion $version): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->publishingService->publishVersion($version, $request->user(), $validated['note'] ?? null);

        return back()->with('success', 'Timetable version published and now visible to teachers and students.');
    }

    public function clone(Request $request, TimetableVersion $version): RedirectResponse
    {
        $validated = $request->validate([
            'name_en' => ['nullable', 'string', 'max:160'],
            'name_ar' => ['nullable', 'string', 'max:160'],
        ]);

        $this->publishingService->cloneToDraft(
            $version,
            $request->user(),
            $validated['name_en'] ?? null,
            $validated['name_ar'] ?? null,
        );

        return back()->with('success', 'Timetable version cloned to a new draft.');
    }

    public function destroy(Request $request, TimetableVersion $version): RedirectResponse
    {
        if ($version->status !== TimetableVersionStatus::Draft) {
            throw ValidationException::withMessages([
                'version' => 'Only draft timetable versions can be deleted.',
            ]);
        }

        $before = $version->toArray();
        $version->delete();
        TimetableChangeLog::record('version.deleted', null, null, $request->user()?->id, $before, null);

        return back()->with('success', 'Draft timetable version deleted.');
    }
}
