<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\TimetableVersion;
use App\Modules\Timetable\Services\TimetableGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class TimetableGeneratorController extends Controller
{
    public function __construct(
        private readonly TimetableGeneratorService $generator,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        $draftVersions = TimetableVersion::query()
            ->visibleTo($actor)
            ->whereIn('status', [TimetableVersionStatus::Draft, TimetableVersionStatus::Validated])
            ->with(['branch:id,name_en,name_ar', 'academicYear:id,name_en,name_ar', 'template:id,name_en,name_ar,code'])
            ->orderByDesc('id')
            ->get();

        $classes = SchoolClass::query()
            ->orderBy('name_en')
            ->limit(250)
            ->get(['id', 'branch_id', 'academic_year_id', 'name_en', 'name_ar', 'code']);

        return Inertia::render('timetable/generator', [
            'draftVersions' => $draftVersions,
            'classes' => $classes,
            'generationReport' => $request->session()->get('timetable_generation_report'),
        ]);
    }

    public function run(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'timetable_version_id' => ['required', 'integer', 'exists:timetable_versions,id'],
            'school_class_ids' => ['nullable', 'array'],
            'school_class_ids.*' => ['integer', 'exists:school_classes,id'],
            'clear_existing' => ['boolean'],
        ]);

        $version = TimetableVersion::query()->findOrFail((int) $validated['timetable_version_id']);
        $classIds = isset($validated['school_class_ids']) && $validated['school_class_ids'] !== []
            ? array_values(array_map('intval', $validated['school_class_ids']))
            : null;

        $report = $this->generator->generateDraft(
            $version,
            $actor,
            $classIds,
            (bool) ($validated['clear_existing'] ?? true),
        );

        return back()
            ->with('timetable_generation_report', $report)
            ->with('success', __('Assisted timetable draft generation completed. Review the report before publishing.'));
    }
}
