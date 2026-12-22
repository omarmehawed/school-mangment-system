<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\TimetableChangeLog;
use App\Modules\Timetable\Models\TimetableTemplate;
use App\Modules\Timetable\Models\TimetableVersion;
use App\Modules\Timetable\Services\TimetablePublishingService;
use App\Modules\Timetable\Services\TimetableValidationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class TimetableVersionController extends Controller
{
    public function __construct(
        private readonly TimetableValidationService $validator,
        private readonly TimetablePublishingService $publisher,
        private readonly AcademicYearContext $yearContext,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $selectedYearId = $this->yearContext->selectedYearId();

        $versions = TimetableVersion::query()
            ->visibleTo($actor)
            ->when($selectedYearId !== null, static fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->with(['branch:id,name_en,name_ar', 'academicYear:id,name_en,name_ar', 'academicTerm:id,name_en,name_ar', 'template:id,name_en,name_ar,code'])
            ->withCount('entries')
            ->orderByDesc('id')
            ->get();

        $firstVersion = $versions->first();
        $selectedId = $request->integer('version_id') ?: ($firstVersion !== null ? $firstVersion->id : 0);
        $selectedVersion = $versions->firstWhere('id', $selectedId);
        $validationReport = $selectedVersion !== null ? $this->validator->validateVersion($selectedVersion) : null;

        $compareId = $request->integer('compare_with_id');
        $diff = null;
        if ($selectedVersion !== null && $compareId > 0 && $compareId !== $selectedVersion->id) {
            $compareVersion = $versions->firstWhere('id', $compareId);
            if ($compareVersion !== null) {
                $diff = $this->publisher->compareVersions($compareVersion, $selectedVersion);
            }
        }

        return Inertia::render('timetable/versions', [
            'versions' => $versions,
            'selectedVersionId' => $selectedVersion?->id,
            'compareWithId' => $compareId > 0 ? $compareId : null,
            'validationReport' => $validationReport,
            'diff' => $diff,
            'branches' => Branch::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'academicYears' => AcademicYear::query()->orderByDesc('is_current')->get(['id', 'name_en', 'name_ar']),
            'academicTerms' => AcademicTerm::query()->orderBy('id')->get(['id', 'academic_year_id', 'name_en', 'name_ar']),
            'templates' => TimetableTemplate::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'branch_id', 'name_en', 'name_ar', 'code']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'timetable_template_id' => ['required', 'integer', 'exists:timetable_templates,id'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['required', 'date', 'after_or_equal:effective_from'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $template = TimetableTemplate::query()->findOrFail((int) $validated['timetable_template_id']);
        if ($template->branch_id !== (int) $validated['branch_id']) {
            return back()->withErrors(['timetable_template_id' => __('Selected timetable template belongs to a different branch.')]);
        }

        $nextNumber = ((int) TimetableVersion::query()
            ->where('branch_id', (int) $validated['branch_id'])
            ->where('academic_year_id', (int) $validated['academic_year_id'])
            ->max('version_number')) + 1;

        $version = TimetableVersion::query()->create([
            ...$validated,
            'code' => sprintf('TT-%d-%d-V%d-%s', (int) $validated['branch_id'], (int) $validated['academic_year_id'], $nextNumber, strtoupper(substr(md5((string) microtime(true)), 0, 4))),
            'version_number' => $nextNumber,
            'status' => TimetableVersionStatus::Draft,
            'created_by' => $actor->id,
        ]);

        TimetableChangeLog::query()->create([
            'timetable_version_id' => $version->id,
            'action' => 'created',
            'actor_user_id' => $actor->id,
            'reason' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', __('Draft timetable version created successfully.'));
    }

    public function cloneVersion(Request $request, TimetableVersion $version): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['required', 'date', 'after_or_equal:effective_from'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->publisher->cloneToDraft(
            $version,
            $actor,
            $validated['name'],
            $validated['effective_from'],
            $validated['effective_to'],
            $validated['reason'] ?? null,
        );

        return back()->with('success', __('New draft cloned from timetable version.'));
    }

    public function validateAction(Request $request, TimetableVersion $version): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->publisher->markValidated($version, $actor);

        return back()->with('success', __('Timetable validated with zero hard conflicts.'));
    }

    public function approve(Request $request, TimetableVersion $version): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $this->publisher->approve($version, $actor, $validated['reason'] ?? null);

        return back()->with('success', __('Timetable version approved.'));
    }

    public function publish(Request $request, TimetableVersion $version): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate(['override_reason' => ['nullable', 'string', 'max:500']]);
        $this->publisher->publish($version, $actor, $validated['override_reason'] ?? null);

        return back()->with('success', __('Timetable version published successfully.'));
    }

    public function archive(Request $request, TimetableVersion $version): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $version->update(['status' => TimetableVersionStatus::Archived]);
        TimetableChangeLog::query()->create([
            'timetable_version_id' => $version->id,
            'action' => 'archived',
            'actor_user_id' => $actor->id,
        ]);

        return back()->with('success', __('Timetable version archived.'));
    }

    public function destroyDraft(TimetableVersion $version): RedirectResponse
    {
        if ($version->status !== TimetableVersionStatus::Draft) {
            return back()->withErrors(['status' => __('Only Draft timetable versions can be deleted; published versions are preserved permanently.')]);
        }

        $version->entries()->delete();
        $version->changeLogs()->delete();
        $version->delete();

        return back()->with('success', __('Draft timetable version deleted.'));
    }
}
