<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Contracts\BranchContext;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Services\AuthorizationScopeService;
use App\Modules\Examinations\Models\ExamTimetableEntry;
use App\Modules\Examinations\Models\ExamTimetableRevision;
use App\Modules\Examinations\Services\ExamTimetableService;
use App\Modules\Examinations\Services\ExamTimetableValidationService;
use App\Modules\Portals\Services\PortalAccessService;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Modules\Students\Services\ActiveEnrollmentResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

final class ExamTimetableController extends Controller
{
    public function __construct(
        private readonly ExamTimetableService $timetableService,
        private readonly ExamTimetableValidationService $validator,
        private readonly AuthorizationScopeService $scopeService,
        private readonly PortalAccessService $portalAccess,
        private readonly AcademicYearContext $yearContext,
        private readonly BranchContext $branchContext,
        private readonly ActiveEnrollmentResolver $enrollmentResolver,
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
        $defaultYearId = $this->yearContext->selectedYearId()
            ?? $years->firstWhere('is_current', true)->id
            ?? $years->first()?->id;
        $selectedYearId = $request->filled('academic_year_id')
            ? $request->integer('academic_year_id')
            : ($defaultYearId !== null ? (int) $defaultYearId : null);

        $selectedBranchId = $request->filled('branch_id')
            ? $request->integer('branch_id')
            : $this->branchContext->activeBranchId();

        $tz = $this->timetableService->schoolTimezone();

        $entries = ExamTimetableEntry::query()
            ->with(['subject:id,name_en,name_ar', 'gradeLevel:id,name_en,name_ar', 'branch:id,name_en,name_ar', 'academicTerm:id,name_en,name_ar', 'academicYear:id,name_en,name_ar'])
            ->when($allowedBranchIds !== null, static fn (Builder $q) => $allowedBranchIds === [] ? $q->whereRaw('1 = 0') : $q->whereIn('branch_id', $allowedBranchIds))
            ->when($selectedYearId !== null, static fn (Builder $q) => $q->where('academic_year_id', $selectedYearId))
            ->when($request->filled('academic_term_id'), static fn (Builder $q) => $q->where('academic_term_id', $request->integer('academic_term_id')))
            ->when($selectedBranchId !== null, static fn (Builder $q) => $q->where('branch_id', $selectedBranchId))
            ->when($request->filled('grade_level_id'), static fn (Builder $q) => $q->where('grade_level_id', $request->integer('grade_level_id')))
            ->when($request->filled('status'), static fn (Builder $q) => $q->where('status', (string) $request->string('status')))
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get()
            ->map(static fn (ExamTimetableEntry $e): array => $e->toTimelineItem($tz))
            ->values();

        $classrooms = Classroom::query()
            ->when($selectedBranchId !== null, static fn (Builder $q) => $q->where('branch_id', $selectedBranchId))
            ->orderBy('building')
            ->orderBy('floor')
            ->orderBy('code')
            ->get(['id', 'branch_id', 'name', 'code', 'building', 'floor', 'room_number', 'capacity']);

        return Inertia::render('examinations/timetable', [
            'entries' => $entries,
            'timezone' => $tz,
            'serverTime' => now($tz)->toIso8601String(),
            'filters' => [
                'academic_year_id' => $selectedYearId,
                'academic_term_id' => $request->filled('academic_term_id') ? $request->integer('academic_term_id') : null,
                'branch_id' => $selectedBranchId,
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
                'classrooms' => $classrooms,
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
            'exam_id' => ['nullable', 'integer', 'exists:exams,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'exam_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room_or_committee' => ['nullable', 'string', 'max:150'],
            'room_ids' => ['nullable', 'array'],
            'room_ids.*' => ['integer', 'exists:classrooms,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'string', 'in:draft,published'],
        ]);

        $this->assertBranchAuthorized($actor, (int) $validated['branch_id']);

        $roomIds = array_values(array_unique(array_map('intval', (array) ($validated['room_ids'] ?? []))));

        $this->validator->validateOrFail([
            'academic_year_id' => (int) $validated['academic_year_id'],
            'academic_term_id' => isset($validated['academic_term_id']) ? (int) $validated['academic_term_id'] : null,
            'branch_id' => (int) $validated['branch_id'],
            'grade_level_id' => (int) $validated['grade_level_id'],
            'subject_id' => (int) $validated['subject_id'],
            'exam_date' => (string) $validated['exam_date'],
            'start_time' => (string) $validated['start_time'],
            'end_time' => (string) $validated['end_time'],
            'room_ids' => $roomIds,
        ]);

        $roomSummary = trim((string) ($validated['room_or_committee'] ?? ''));
        if ($roomSummary === '' && $roomIds !== []) {
            $roomSummary = Classroom::query()
                ->whereIn('id', $roomIds)
                ->get(['building', 'floor', 'room_number', 'code', 'name'])
                ->map(static fn (Classroom $r): string => trim(implode(' ', array_filter([$r->building, $r->room_number ?? $r->code ?? $r->name]))))
                ->implode(', ');
        }

        DB::transaction(static function () use ($validated, $roomIds, $roomSummary, $actor): void {
            $entry = ExamTimetableEntry::query()->create([
                ...$validated,
                'room_ids' => $roomIds,
                'room_or_committee' => $roomSummary !== '' ? mb_substr($roomSummary, 0, 150) : null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            if (Schema::hasTable('exam_timetable_entry_rooms')) {
                $entry->rooms()->sync($roomIds);
            }

            if (Schema::hasTable('exam_timetable_revisions')) {
                ExamTimetableRevision::query()->create([
                    'exam_timetable_entry_id' => $entry->id,
                    'action' => $entry->status === ExamTimetableEntry::STATUS_PUBLISHED ? 'published' : 'created',
                    'changed_by' => $actor->id,
                    'reason' => null,
                    'before_snapshot' => null,
                    'after_snapshot' => $entry->only(['exam_id', 'academic_year_id', 'academic_term_id', 'branch_id', 'grade_level_id', 'subject_id', 'exam_date', 'start_time', 'end_time', 'room_ids', 'status']),
                ]);
            }
        });

        return back()->with('success', __('Exam timetable entry created.'));
    }

    public function update(Request $request, ExamTimetableEntry $entry): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->assertBranchAuthorized($actor, (int) $entry->branch_id);

        $validated = $request->validate([
            'exam_id' => ['nullable', 'integer', 'exists:exams,id'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'exam_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room_or_committee' => ['nullable', 'string', 'max:150'],
            'room_ids' => ['nullable', 'array'],
            'room_ids.*' => ['integer', 'exists:classrooms,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'string', 'in:draft,published,rescheduled,cancelled'],
            'change_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $roomIds = array_values(array_unique(array_map('intval', (array) ($validated['room_ids'] ?? []))));

        if ($validated['status'] !== ExamTimetableEntry::STATUS_CANCELLED) {
            $this->validator->validateOrFail([
                'academic_year_id' => (int) $entry->academic_year_id,
                'academic_term_id' => isset($validated['academic_term_id']) ? (int) $validated['academic_term_id'] : null,
                'branch_id' => (int) $entry->branch_id,
                'grade_level_id' => (int) $validated['grade_level_id'],
                'subject_id' => (int) $validated['subject_id'],
                'exam_date' => (string) $validated['exam_date'],
                'start_time' => (string) $validated['start_time'],
                'end_time' => (string) $validated['end_time'],
                'room_ids' => $roomIds,
            ], $entry->id);
        }

        $roomSummary = trim((string) ($validated['room_or_committee'] ?? ''));
        if ($roomSummary === '' && $roomIds !== []) {
            $roomSummary = Classroom::query()
                ->whereIn('id', $roomIds)
                ->get(['building', 'floor', 'room_number', 'code', 'name'])
                ->map(static fn (Classroom $r): string => trim(implode(' ', array_filter([$r->building, $r->room_number ?? $r->code ?? $r->name]))))
                ->implode(', ');
        }

        $beforeSnapshot = $entry->only(['exam_id', 'academic_year_id', 'academic_term_id', 'branch_id', 'grade_level_id', 'subject_id', 'exam_date', 'start_time', 'end_time', 'room_ids', 'status']);
        $dateTimeChanged = $entry->exam_date->toDateString() !== (string) $validated['exam_date']
            || substr((string) $entry->start_time, 0, 5) !== (string) $validated['start_time']
            || substr((string) $entry->end_time, 0, 5) !== (string) $validated['end_time'];

        $nextStatus = (string) $validated['status'];
        if ($dateTimeChanged && $entry->status === ExamTimetableEntry::STATUS_PUBLISHED && $nextStatus === ExamTimetableEntry::STATUS_PUBLISHED) {
            $nextStatus = ExamTimetableEntry::STATUS_RESCHEDULED;
        }

        $changeReason = isset($validated['change_reason']) ? trim((string) $validated['change_reason']) : null;
        unset($validated['change_reason']);

        DB::transaction(static function () use ($entry, $validated, $roomIds, $roomSummary, $nextStatus, $changeReason, $beforeSnapshot, $actor): void {
            $updates = [
                ...$validated,
                'status' => $nextStatus,
                'room_ids' => $roomIds,
                'room_or_committee' => $roomSummary !== '' ? mb_substr($roomSummary, 0, 150) : null,
                'updated_by' => $actor->id,
            ];

            if ($nextStatus === ExamTimetableEntry::STATUS_RESCHEDULED) {
                $updates['rescheduled_at'] = now();
            }

            if ($nextStatus === ExamTimetableEntry::STATUS_CANCELLED) {
                $updates['cancelled_at'] = now();
                $updates['cancelled_by'] = $actor->id;
                $updates['cancel_reason'] = $changeReason ?: $entry->cancel_reason;
            }

            $entry->update($updates);

            if (Schema::hasTable('exam_timetable_entry_rooms')) {
                $entry->rooms()->sync($roomIds);
            }

            if (Schema::hasTable('exam_timetable_revisions')) {
                $action = match ($nextStatus) {
                    ExamTimetableEntry::STATUS_CANCELLED => 'cancelled',
                    ExamTimetableEntry::STATUS_RESCHEDULED => 'rescheduled',
                    ExamTimetableEntry::STATUS_PUBLISHED => 'published',
                    default => 'updated',
                };

                ExamTimetableRevision::query()->create([
                    'exam_timetable_entry_id' => $entry->id,
                    'action' => $action,
                    'changed_by' => $actor->id,
                    'reason' => $changeReason ?: null,
                    'before_snapshot' => $beforeSnapshot,
                    'after_snapshot' => $entry->fresh()?->only(['exam_id', 'academic_year_id', 'academic_term_id', 'branch_id', 'grade_level_id', 'subject_id', 'exam_date', 'start_time', 'end_time', 'room_ids', 'status']),
                ]);
            }
        });

        return back()->with('success', __('Exam timetable entry updated.'));
    }

    public function destroy(Request $request, ExamTimetableEntry $entry): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->assertBranchAuthorized($actor, (int) $entry->branch_id);

        $reason = trim((string) $request->input('reason', ''));
        $beforeSnapshot = $entry->only(['exam_id', 'academic_year_id', 'academic_term_id', 'branch_id', 'grade_level_id', 'subject_id', 'exam_date', 'start_time', 'end_time', 'room_ids', 'status']);

        DB::transaction(static function () use ($entry, $actor, $reason, $beforeSnapshot): void {
            $entry->update([
                'status' => ExamTimetableEntry::STATUS_CANCELLED,
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
                'cancel_reason' => $reason !== '' ? $reason : __('Cancelled by administrator'),
                'updated_by' => $actor->id,
            ]);

            if (Schema::hasTable('exam_timetable_revisions')) {
                ExamTimetableRevision::query()->create([
                    'exam_timetable_entry_id' => $entry->id,
                    'action' => 'cancelled',
                    'changed_by' => $actor->id,
                    'reason' => $reason !== '' ? $reason : __('Cancelled by administrator'),
                    'before_snapshot' => $beforeSnapshot,
                    'after_snapshot' => $entry->fresh()?->only(['exam_id', 'academic_year_id', 'academic_term_id', 'branch_id', 'grade_level_id', 'subject_id', 'exam_date', 'start_time', 'end_time', 'room_ids', 'status', 'cancel_reason']),
                ]);
            }

            // Soft-delete preserves the historical record (X-4)
            $entry->delete();
        });

        return back()->with('success', __('Exam timetable entry cancelled and archived.'));
    }

    public function studentIndex(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $student = $this->portalAccess->resolveStudentForUser($actor);
        $tz = $this->timetableService->schoolTimezone();

        // X-8: Unified ActiveEnrollmentResolver (never latest('id'))
        $enr = $this->enrollmentResolver->current($student);
        $enr?->loadMissing(['gradeLevel:id,name_en,name_ar', 'academicYear:id,name_en,name_ar']);

        // X-8: Scope seat allocation strictly to the student's current academic year & branch
        $seatAllocation = ($enr !== null && Schema::hasTable('exam_seat_allocations'))
            ? DB::table('exam_seat_allocations')
                ->join('exams', 'exams.id', '=', 'exam_seat_allocations.exam_id')
                ->leftJoin('exam_committees', 'exam_committees.id', '=', 'exam_seat_allocations.exam_committee_id')
                ->leftJoin('classrooms', 'classrooms.id', '=', 'exam_seat_allocations.classroom_id')
                ->where('exam_seat_allocations.student_id', $student->id)
                ->where('exams.academic_year_id', $enr->academic_year_id)
                ->where('exams.branch_id', $enr->branch_id)
                ->orderByDesc('exam_seat_allocations.id')
                ->first([
                    'exam_seat_allocations.seat_number',
                    'exam_committees.name_en as committee_en',
                    'exam_committees.name_ar as committee_ar',
                    'classrooms.building',
                    'classrooms.floor',
                    'classrooms.room_number',
                    'classrooms.code as room_code',
                    'classrooms.name as room_name',
                ])
            : null;

        return Inertia::render('portals/student/exam-timetable', [
            'entries' => $this->timetableService->forStudent($student),
            'timezone' => $tz,
            'serverTime' => now($tz)->toIso8601String(),
            'examCard' => [
                'student_name_en' => $student->fullName('en'),
                'student_name_ar' => $student->fullName('ar'),
                'student_number' => $student->student_number,
                'avatar_url' => $student->avatar_url,
                'academic_year_en' => $enr !== null ? ($enr->academicYear->name_en ?? '—') : '—',
                'academic_year_ar' => $enr !== null ? ($enr->academicYear->name_ar ?? '—') : '—',
                'grade_en' => $enr !== null ? ($enr->gradeLevel->name_en ?? '—') : '—',
                'grade_ar' => $enr !== null ? ($enr->gradeLevel->name_ar ?? '—') : '—',
                'seat_announced' => $seatAllocation !== null && $seatAllocation->seat_number !== null,
                'seat_number' => $seatAllocation->seat_number ?? null,
                'committee_en' => $seatAllocation->committee_en ?? null,
                'committee_ar' => $seatAllocation->committee_ar ?? null,
                'building' => $seatAllocation->building ?? null,
                'floor' => $seatAllocation->floor ?? null,
                'room_number' => $seatAllocation->room_number ?? $seatAllocation->room_code ?? $seatAllocation->room_name ?? null,
                'verification_code' => 'EXM-'.strtoupper(substr(hash('sha256', "exam-card-{$student->id}-{$student->student_number}"), 0, 10)),
                'full_card_url' => '/portal/student/exam-card',
            ],
        ]);
    }

    public function teacherIndex(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $tz = $this->timetableService->schoolTimezone();

        return Inertia::render('teacher/exam-timetable', [
            'entries' => $this->timetableService->forTeacher($actor),
            'invigilation_assignments' => $this->timetableService->invigilationsForTeacher($actor),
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
