<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Services\AuthorizationScopeService;
use App\Modules\Examinations\Models\ExamTimetableEntry;
use App\Modules\Examinations\Services\ExamTimetableService;
use App\Modules\Portals\Services\PortalAccessService;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ExamTimetableController extends Controller
{
    public function __construct(
        private readonly ExamTimetableService $timetableService,
        private readonly AuthorizationScopeService $scopeService,
        private readonly PortalAccessService $portalAccess,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $scope = $this->scopeService->effectiveScope($actor);
        $allowedBranchIds = $scope === AuthorizationScope::SchoolWide
            ? null
            : $this->scopeService->assignedBranchIds($actor);

        $years = AcademicYear::query()->orderByDesc('is_current')->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar', 'is_current']);
        $defaultYearId = $years->firstWhere('is_current', true)?->id ?? $years->first()?->id;
        $selectedYearId = $request->filled('academic_year_id')
            ? $request->integer('academic_year_id')
            : ($defaultYearId !== null ? (int) $defaultYearId : null);

        $tz = $this->timetableService->schoolTimezone();

        $entries = ExamTimetableEntry::query()
            ->with(['subject:id,name_en,name_ar', 'gradeLevel:id,name_en,name_ar', 'branch:id,name_en,name_ar', 'academicTerm:id,name_en,name_ar', 'academicYear:id,name_en,name_ar'])
            ->when($allowedBranchIds !== null, static fn (Builder $q) => $allowedBranchIds === [] ? $q->whereRaw('1 = 0') : $q->whereIn('branch_id', $allowedBranchIds))
            ->when($selectedYearId !== null, static fn (Builder $q) => $q->where('academic_year_id', $selectedYearId))
            ->when($request->filled('academic_term_id'), static fn (Builder $q) => $q->where('academic_term_id', $request->integer('academic_term_id')))
            ->when($request->filled('branch_id'), static fn (Builder $q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('grade_level_id'), static fn (Builder $q) => $q->where('grade_level_id', $request->integer('grade_level_id')))
            ->when($request->filled('status'), static fn (Builder $q) => $q->where('status', (string) $request->string('status')))
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get()
            ->map(static fn (ExamTimetableEntry $e): array => $e->toTimelineItem($tz))
            ->values();

        return Inertia::render('examinations/timetable', [
            'entries' => $entries,
            'timezone' => $tz,
            'serverTime' => now($tz)->toIso8601String(),
            'filters' => [
                'academic_year_id' => $selectedYearId,
                'academic_term_id' => $request->filled('academic_term_id') ? $request->integer('academic_term_id') : null,
                'branch_id' => $request->filled('branch_id') ? $request->integer('branch_id') : null,
                'grade_level_id' => $request->filled('grade_level_id') ? $request->integer('grade_level_id') : null,
                'status' => $request->filled('status') ? (string) $request->string('status') : '',
            ],
            'options' => [
                'academicYears' => $years,
                'terms' => AcademicTerm::query()
                    ->when($selectedYearId !== null, static fn (Builder $q) => $q->where('academic_year_id', $selectedYearId))
                    ->orderBy('start_date')
                    ->get(['id', 'name_en', 'name_ar', 'academic_year_id']),
                'branches' => Branch::query()
                    ->when($allowedBranchIds !== null, static fn (Builder $q) => $allowedBranchIds === [] ? $q->whereRaw('1 = 0') : $q->whereIn('id', $allowedBranchIds))
                    ->orderBy('name_en')
                    ->get(['id', 'name_en', 'name_ar']),
                'grades' => GradeLevel::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
                'subjects' => Subject::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            ],
            'can' => [
                'manage' => $actor->can('examinations.manage') || $actor->isSchoolAdministrator(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'exam_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room_or_committee' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'string', 'in:draft,published'],
        ]);

        $this->assertBranchAuthorized($actor, (int) $validated['branch_id']);

        ExamTimetableEntry::query()->create([
            ...$validated,
            'created_by' => $actor->id,
        ]);

        return back()->with('success', __('Exam timetable entry created.'));
    }

    public function update(Request $request, ExamTimetableEntry $entry): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->assertBranchAuthorized($actor, (int) $entry->branch_id);

        $validated = $request->validate([
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'exam_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room_or_committee' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'string', 'in:draft,published'],
        ]);

        $entry->update($validated);

        return back()->with('success', __('Exam timetable entry updated.'));
    }

    public function destroy(Request $request, ExamTimetableEntry $entry): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->assertBranchAuthorized($actor, (int) $entry->branch_id);

        $entry->delete();

        return back()->with('success', __('Exam timetable entry deleted.'));
    }

    public function studentIndex(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $student = $this->portalAccess->resolveStudentForUser($actor);
        $tz = $this->timetableService->schoolTimezone();

        return Inertia::render('portals/student/exam-timetable', [
            'entries' => $this->timetableService->forStudent($student),
            'timezone' => $tz,
            'serverTime' => now($tz)->toIso8601String(),
        ]);
    }

    public function teacherIndex(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $tz = $this->timetableService->schoolTimezone();

        return Inertia::render('teacher/exam-timetable', [
            'entries' => $this->timetableService->forTeacher($actor),
            'timezone' => $tz,
            'serverTime' => now($tz)->toIso8601String(),
        ]);
    }

    private function assertBranchAuthorized(User $actor, int $branchId): void
    {
        if ($this->scopeService->effectiveScope($actor) === AuthorizationScope::SchoolWide) {
            return;
        }

        abort_unless(in_array($branchId, $this->scopeService->assignedBranchIds($actor), true), 403);
    }
}
