<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Timetable\Enums\ChangeRequestStatus;
use App\Modules\Timetable\Enums\ConflictSeverity;
use App\Modules\Timetable\Enums\DeliveryMode;
use App\Modules\Timetable\Enums\EntryType;
use App\Modules\Timetable\Models\TimetableChangeLog;
use App\Modules\Timetable\Models\TimetableChangeRequest;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableEntryTeacher;
use App\Modules\Timetable\Models\TimetableTemplatePeriod;
use App\Modules\Timetable\Models\TimetableVersion;
use App\Modules\Timetable\Services\DepartmentOwnershipService;
use App\Modules\Timetable\Services\TimetableConflictDetector;
use App\Modules\Timetable\Services\TimetableGeneratorService;
use App\Modules\Timetable\Services\TimetableQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class TimetableBuilderController extends Controller
{
    public function __construct(
        private readonly DepartmentOwnershipService $ownership,
        private readonly TimetableConflictDetector $conflictDetector,
        private readonly TimetableQueryService $queryService,
        private readonly TimetableGeneratorService $generator,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isSupervisory = $user ? $this->ownership->isSupervisoryAdmin($user) : false;
        $managedDeptIds = $user ? $this->ownership->managedDepartmentIds($user) : [];

        $versions = TimetableVersion::query()
            ->with(['branch:id,name_en,name_ar', 'academicYear:id,name_en,name_ar', 'academicTerm:id,name_en,name_ar', 'template:id,name_en,name_ar'])
            ->orderByDesc('id')
            ->get();

        $selectedVersionId = $request->integer('version_id') ?: ($versions->first()?->id ?? 0);
        $version = $versions->firstWhere('id', $selectedVersionId);

        $gradeLevels = GradeLevel::query()
            ->where('status', 'active')
            ->orderBy('display_order')
            ->get(['id', 'name_en', 'name_ar', 'code']);

        $classes = $version
            ? SchoolClass::query()
                ->with(['gradeLevel:id,name_en,name_ar,display_order', 'classroom:id,name,code'])
                ->where('branch_id', $version->branch_id)
                ->where('academic_year_id', $version->academic_year_id)
                ->where('status', RecordStatus::Active->value)
                ->orderBy('grade_level_id')
                ->orderBy('name_en')
                ->get()
            : collect();

        $selectedGradeId = $request->integer('grade_level_id') ?: ($classes->first()?->grade_level_id ?? null);
        $gradeClasses = $selectedGradeId ? $classes->where('grade_level_id', $selectedGradeId)->values() : $classes;
        $selectedClassId = $request->integer('school_class_id') ?: ($gradeClasses->first()?->id ?? ($classes->first()?->id ?? 0));
        $selectedClass = $classes->firstWhere('id', $selectedClassId);

        $scheduleData = ($version && $selectedClass)
            ? $this->queryService->forClass($version, $selectedClass->id)
            : null;

        // Subjects & pre-allocated teachers for the selected class
        $subjects = Subject::query()
            ->with('academicDepartment:id,name_en,name_ar')
            ->where('status', 'active')
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_ar', 'code', 'academic_department_id', 'display_color']);

        $classAssignments = ($version && $selectedClass)
            ? TeachingAssignment::query()
                ->with(['teacherProfile.staffProfile', 'subject:id,name_en,name_ar,academic_department_id'])
                ->where('school_class_id', $selectedClass->id)
                ->where('academic_year_id', $version->academic_year_id)
                ->where('is_active', true)
                ->get()
                ->map(fn (TeachingAssignment $a): array => [
                    'id' => $a->id,
                    'teacher_profile_id' => $a->teacher_profile_id,
                    'teacher_name_en' => $a->teacherProfile?->staffProfile?->full_name_en ?? '',
                    'teacher_name_ar' => $a->teacherProfile?->staffProfile?->full_name_ar ?? '',
                    'subject_id' => $a->subject_id,
                    'role' => $a->assignment_role?->value ?? 'primary',
                    'weekly_periods' => $a->weekly_periods,
                ])
                ->values()
            : collect();

        $classrooms = $version
            ? Classroom::query()
                ->where('branch_id', $version->branch_id)
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'room_type', 'capacity', 'building', 'floor'])
            : collect();

        return Inertia::render('timetable/builder', [
            'versions' => $versions,
            'selectedVersion' => $version,
            'gradeLevels' => $gradeLevels,
            'classes' => $classes->values(),
            'selectedGradeId' => $selectedGradeId,
            'selectedClass' => $selectedClass,
            'schedule' => $scheduleData,
            'subjects' => $subjects,
            'classAssignments' => $classAssignments,
            'classrooms' => $classrooms,
            'entryTypes' => array_map(static fn (EntryType $t): string => $t->value, EntryType::cases()),
            'deliveryModes' => array_map(static fn (DeliveryMode $m): string => $m->value, DeliveryMode::cases()),
            'ownership' => [
                'is_supervisory' => $isSupervisory,
                'managed_department_ids' => $managedDeptIds,
            ],
        ]);
    }

    public function availableClassrooms(Request $request, TimetableVersion $version): JsonResponse
    {
        $validated = $request->validate([
            'day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
            'period_id' => ['required', 'integer', 'exists:timetable_template_periods,id'],
            'ignore_entry_id' => ['nullable', 'integer'],
        ]);

        $period = TimetableTemplatePeriod::query()->findOrFail((int) $validated['period_id']);
        $rooms = $this->conflictDetector->availableClassrooms(
            $version,
            (int) $validated['day_of_week'],
            $period,
            isset($validated['ignore_entry_id']) ? (int) $validated['ignore_entry_id'] : null,
        );

        return response()->json([
            'classrooms' => $rooms->map(fn (Classroom $r): array => [
                'id' => $r->id,
                'name' => $r->name,
                'code' => $r->code,
                'room_type' => $r->room_type->value,
                'capacity' => $r->capacity,
            ])->values(),
        ]);
    }

    public function storeEntry(Request $request, TimetableVersion $version): RedirectResponse
    {
        if (! $version->isEditable()) {
            throw ValidationException::withMessages([
                'version' => 'This timetable version is published or archived and cannot be edited directly. Clone it to a new draft first.',
            ]);
        }

        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
            'timetable_template_period_id' => ['required', 'integer', 'exists:timetable_template_periods,id'],
            'entry_type' => ['required', Rule::enum(EntryType::class)],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'teacher_profile_ids' => ['array'],
            'teacher_profile_ids.*' => ['integer', 'exists:teacher_profiles,id'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'delivery_mode' => ['nullable', Rule::enum(DeliveryMode::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $entryType = EntryType::from($validated['entry_type']);
        $subject = isset($validated['subject_id']) ? Subject::query()->find((int) $validated['subject_id']) : null;

        // Enforce Department Ownership
        if ($subject && (! $user || ! $this->ownership->canManageSubject($user, $subject))) {
            abort(403, 'You can only schedule subjects belonging to your managed academic department.');
        }

        // Check if slot already occupied by another department
        $existing = TimetableEntry::query()
            ->where('timetable_version_id', $version->id)
            ->where('school_class_id', $validated['school_class_id'])
            ->where('day_of_week', $validated['day_of_week'])
            ->where('timetable_template_period_id', $validated['timetable_template_period_id'])
            ->first();

        if ($existing && (! $user || ! $this->ownership->canManageEntry($user, $existing))) {
            abort(403, 'This period is owned by another academic department. Submit a Schedule Change Request instead.');
        }

        $period = TimetableTemplatePeriod::query()->findOrFail((int) $validated['timetable_template_period_id']);
        $teacherIds = array_values(array_unique(array_map('intval', $validated['teacher_profile_ids'] ?? [])));

        if ($entryType === EntryType::Teaching && ($subject === null || $teacherIds === [])) {
            throw ValidationException::withMessages([
                'subject_id' => 'Teaching periods require both a subject and at least one assigned teacher.',
            ]);
        }

        // Real-time Conflict Detection
        $conflicts = $this->conflictDetector->detectForCandidate(
            $version,
            (int) $validated['school_class_id'],
            (int) $validated['day_of_week'],
            $period,
            $subject?->id,
            $teacherIds,
            isset($validated['classroom_id']) ? (int) $validated['classroom_id'] : null,
            $entryType,
            $existing?->id,
        );

        $hardConflicts = array_values(array_filter(
            $conflicts,
            static fn (array $c): bool => $c['severity'] === ConflictSeverity::Hard->value,
        ));

        if ($hardConflicts !== []) {
            $first = $hardConflicts[0];

            return back()
                ->withErrors(['conflict' => $first['message_en']])
                ->with('conflict_alert', $first);
        }

        DB::transaction(function () use ($version, $validated, $existing, $subject, $teacherIds, $entryType, $user): void {
            $before = $existing?->toArray();

            $entry = TimetableEntry::query()->updateOrCreate(
                [
                    'timetable_version_id' => $version->id,
                    'school_class_id' => $validated['school_class_id'],
                    'day_of_week' => $validated['day_of_week'],
                    'timetable_template_period_id' => $validated['timetable_template_period_id'],
                ],
                [
                    'subject_id' => $subject?->id,
                    'academic_department_id' => $subject?->academic_department_id,
                    'classroom_id' => $validated['classroom_id'] ?? null,
                    'entry_type' => $entryType,
                    'delivery_mode' => $validated['delivery_mode'] ?? DeliveryMode::InPerson->value,
                    'created_by' => $existing ? $existing->created_by : $user?->id,
                    'updated_by' => $user?->id,
                    'notes' => $validated['notes'] ?? null,
                ],
            );

            $entry->entryTeachers()->delete();
            foreach ($teacherIds as $idx => $tid) {
                $assignment = $subject
                    ? TeachingAssignment::query()
                        ->where('school_class_id', $entry->school_class_id)
                        ->where('subject_id', $subject->id)
                        ->where('teacher_profile_id', $tid)
                        ->where('academic_year_id', $version->academic_year_id)
                        ->where('is_active', true)
                        ->first()
                    : null;

                TimetableEntryTeacher::query()->create([
                    'timetable_entry_id' => $entry->id,
                    'teacher_profile_id' => $tid,
                    'teaching_assignment_id' => $assignment?->id,
                    'role' => $idx === 0 ? 'primary' : 'co_teacher',
                ]);
            }

            TimetableChangeLog::record(
                $existing ? 'entry.updated' : 'entry.created',
                $version->id,
                $entry->id,
                $user?->id,
                $before,
                $entry->fresh()->toArray(),
            );
        });

        return back()->with('success', 'Timetable slot saved.');
    }

    public function destroyEntry(Request $request, TimetableEntry $entry): RedirectResponse
    {
        $version = $entry->version;
        if (! $version || ! $version->isEditable()) {
            throw ValidationException::withMessages([
                'version' => 'Cannot remove entries from a published or archived version.',
            ]);
        }

        $user = $request->user();
        if (! $user || ! $this->ownership->canManageEntry($user, $entry)) {
            abort(403, 'This period belongs to another academic department. Submit a Schedule Change Request instead.');
        }

        $before = $entry->toArray();
        $versionId = $entry->timetable_version_id;
        $entryId = $entry->id;
        $entry->delete();

        TimetableChangeLog::record('entry.deleted', $versionId, $entryId, $user->id, $before, null);

        return back()->with('success', 'Timetable slot cleared.');
    }

    public function storeChangeRequest(Request $request, TimetableEntry $entry): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'suggested_day_of_week' => ['nullable', 'integer', 'min:0', 'max:6'],
            'suggested_period_id' => ['nullable', 'integer', 'exists:timetable_template_periods,id'],
        ]);

        $user = $request->user();
        $managedDepts = $user ? $this->ownership->managedDepartmentIds($user) : [];

        $changeReq = TimetableChangeRequest::query()->create([
            'timetable_version_id' => $entry->timetable_version_id,
            'timetable_entry_id' => $entry->id,
            'requested_by' => $user?->id,
            'requesting_department_id' => $managedDepts[0] ?? null,
            'target_department_id' => $entry->academic_department_id ?? $entry->subject?->academic_department_id,
            'reason' => $validated['reason'],
            'suggested_day_of_week' => $validated['suggested_day_of_week'] ?? null,
            'suggested_period_id' => $validated['suggested_period_id'] ?? null,
            'status' => ChangeRequestStatus::Pending,
        ]);

        TimetableChangeLog::record(
            'change_request.created',
            $entry->timetable_version_id,
            $entry->id,
            $user?->id,
            null,
            $changeReq->toArray(),
            $validated['reason'],
        );

        return back()->with('success', 'Schedule change request sent to the owning department.');
    }

    public function generateDraft(Request $request, TimetableVersion $version): RedirectResponse
    {
        $clear = $request->boolean('clear_existing', false);
        $result = $this->generator->generateDraft($version, $request->user(), $clear);

        return back()->with('generation_result', $result)->with('success', "Draft generated: {$result['scheduled_count']} periods placed.");
    }
}
