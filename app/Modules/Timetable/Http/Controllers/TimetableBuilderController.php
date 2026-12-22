<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Timetable\Models\ClassSubjectRequirement;
use App\Modules\Timetable\Models\TimetableChangeLog;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableEntryTeacher;
use App\Modules\Timetable\Models\TimetableVersion;
use App\Modules\Timetable\Services\TimetableConflictDetector;
use App\Modules\Timetable\Services\TimetableValidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class TimetableBuilderController extends Controller
{
    public function __construct(
        private readonly TimetableConflictDetector $detector,
        private readonly TimetableValidationService $validator,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        $versions = TimetableVersion::query()
            ->visibleTo($actor)
            ->with(['branch:id,name_en,name_ar', 'academicYear:id,name_en,name_ar', 'template:id,name_en,name_ar,code'])
            ->orderByDesc('id')
            ->get();

        $firstVersion = $versions->first();
        $selectedVersionId = $request->integer('version_id') ?: ($firstVersion !== null ? $firstVersion->id : 0);
        $selectedVersion = $versions->firstWhere('id', $selectedVersionId);

        $classes = $selectedVersion !== null
            ? SchoolClass::query()
                ->where('branch_id', $selectedVersion->branch_id)
                ->where('academic_year_id', $selectedVersion->academic_year_id)
                ->orderBy('name_en')
                ->get(['id', 'name_en', 'name_ar', 'code', 'capacity'])
            : collect();

        $firstClass = $classes->first();
        $selectedClassId = $request->integer('class_id') ?: ($firstClass !== null ? $firstClass->id : 0);

        $periods = $selectedVersion !== null && $selectedVersion->template !== null
            ? $selectedVersion->template->periods()->where('status', 'active')->get()
            : collect();

        $schedule = $selectedVersion !== null
            ? (SchoolSchedule::query()->where('branch_id', $selectedVersion->branch_id)->first()
                ?? SchoolSchedule::query()->whereNull('branch_id')->first())
            : null;

        $entries = ($selectedVersion !== null && $selectedClassId > 0)
            ? $selectedVersion->entries()
                ->where('school_class_id', $selectedClassId)
                ->with([
                    'period',
                    'requirement.subjectOffering.subject:id,name_en,name_ar,code',
                    'classroom:id,name,code,room_type,capacity',
                    'entryTeachers.teacherProfile.staffProfile:id,first_name_en,last_name_en,first_name_ar,last_name_ar',
                ])
                ->get()
            : collect();

        $requirements = $selectedClassId > 0
            ? ClassSubjectRequirement::query()
                ->where('school_class_id', $selectedClassId)
                ->where('status', 'active')
                ->with(['subjectOffering.subject:id,name_en,name_ar,code'])
                ->get()
            : collect();

        $assignments = ($selectedVersion !== null && $selectedClassId > 0)
            ? TeachingAssignment::query()
                ->where('school_class_id', $selectedClassId)
                ->where('academic_year_id', $selectedVersion->academic_year_id)
                ->where('is_active', true)
                ->where('status', 'active')
                ->with(['teacherProfile.staffProfile:id,first_name_en,last_name_en,first_name_ar,last_name_ar'])
                ->get()
            : collect();

        $classrooms = $selectedVersion !== null
            ? Classroom::query()->where('branch_id', $selectedVersion->branch_id)->where('status', RecordStatus::Active)->orderBy('name')->get(['id', 'name', 'code', 'room_type', 'capacity'])
            : collect();

        $scheduledByReq = [];
        foreach ($entries as $entry) {
            $scheduledByReq[$entry->class_subject_requirement_id] = ($scheduledByReq[$entry->class_subject_requirement_id] ?? 0) + 1;
        }

        $requirementProgress = $requirements->map(static function (ClassSubjectRequirement $req) use ($scheduledByReq): array {
            $scheduled = $scheduledByReq[$req->id] ?? 0;

            return [
                'requirement_id' => $req->id,
                'subject_name_en' => ($req->subjectOffering !== null && $req->subjectOffering->subject !== null) ? $req->subjectOffering->subject->name_en : '',
                'subject_name_ar' => ($req->subjectOffering !== null && $req->subjectOffering->subject !== null) ? $req->subjectOffering->subject->name_ar : '',
                'required' => $req->weekly_periods_required,
                'scheduled' => $scheduled,
                'remaining' => max(0, $req->weekly_periods_required - $scheduled),
            ];
        })->values()->all();

        return Inertia::render('timetable/builder', [
            'versions' => $versions,
            'selectedVersion' => $selectedVersion,
            'classes' => $classes,
            'selectedClassId' => $selectedClassId > 0 ? $selectedClassId : null,
            'workingDays' => $schedule !== null ? $schedule->working_days : [0, 1, 2, 3, 4],
            'periods' => $periods,
            'entries' => $entries,
            'requirements' => $requirements,
            'requirementProgress' => $requirementProgress,
            'assignments' => $assignments,
            'classrooms' => $classrooms,
            'validationSummary' => $selectedVersion !== null ? $this->validator->validateVersion($selectedVersion) : null,
        ]);
    }

    /**
     * Real-time slot availability check for the Interactive Builder.
     * Evaluates each class subject requirement's assigned teachers and branch classrooms
     * against TimetableConflictDetector for a specific (day_of_week, period_id) cell.
     */
    public function slotAvailability(Request $request, TimetableVersion $version): JsonResponse
    {
        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
            'timetable_template_period_id' => ['required', 'integer', 'exists:timetable_template_periods,id'],
        ]);

        $classId = (int) $validated['school_class_id'];
        $dayOfWeek = (int) $validated['day_of_week'];
        $periodId = (int) $validated['timetable_template_period_id'];

        $scheduledCounts = TimetableEntry::query()
            ->where('timetable_version_id', $version->id)
            ->where('school_class_id', $classId)
            ->selectRaw('class_subject_requirement_id, COUNT(*) as cnt')
            ->groupBy('class_subject_requirement_id')
            ->pluck('cnt', 'class_subject_requirement_id')
            ->all();

        $requirements = ClassSubjectRequirement::query()
            ->where('school_class_id', $classId)
            ->where('status', 'active')
            ->with([
                'subjectOffering.subject:id,name_en,name_ar,code',
                'teachingAssignments' => static fn ($q) => $q->where('is_active', true)->where('status', 'active')->with('teacherProfile.staffProfile:id,first_name_en,last_name_en,first_name_ar,last_name_ar'),
            ])
            ->get();

        $classrooms = Classroom::query()
            ->where('branch_id', $version->branch_id)
            ->where('status', RecordStatus::Active)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'room_type', 'capacity']);

        $requirementRows = [];
        foreach ($requirements as $req) {
            $scheduled = (int) ($scheduledCounts[$req->id] ?? 0);
            $teacherRows = [];

            foreach ($req->teachingAssignments as $ta) {
                $eval = $this->detector->evaluateEntry(
                    $version,
                    $classId,
                    $req->id,
                    $periodId,
                    $dayOfWeek,
                    null,
                    [$ta->id],
                );

                // Ignore classroom_required here since we evaluate classroom separately below
                $teacherHard = array_values(array_filter(
                    $eval['hard'],
                    static fn (array $issue): bool => $issue['code'] !== 'classroom_required',
                ));

                $staff = $ta->teacherProfile !== null ? $ta->teacherProfile->staffProfile : null;
                $teacherRows[] = [
                    'teaching_assignment_id' => $ta->id,
                    'teacher_profile_id' => $ta->teacher_profile_id,
                    'name_en' => $staff !== null ? trim(($staff->first_name_en ?? '').' '.($staff->last_name_en ?? '')) : '',
                    'name_ar' => $staff !== null ? trim(($staff->first_name_ar ?? '').' '.($staff->last_name_ar ?? '')) : '',
                    'available' => $teacherHard === [],
                    'conflict_message' => $teacherHard !== [] ? $teacherHard[0]['message'] : null,
                ];
            }

            $requirementRows[] = [
                'requirement_id' => $req->id,
                'subject_name_en' => ($req->subjectOffering !== null && $req->subjectOffering->subject !== null) ? $req->subjectOffering->subject->name_en : '',
                'subject_name_ar' => ($req->subjectOffering !== null && $req->subjectOffering->subject !== null) ? $req->subjectOffering->subject->name_ar : '',
                'required_periods' => $req->weekly_periods_required,
                'scheduled_periods' => $scheduled,
                'remaining_periods' => max(0, $req->weekly_periods_required - $scheduled),
                'requires_physical_classroom' => $req->requires_physical_classroom,
                'teachers' => $teacherRows,
            ];
        }

        // Evaluate classroom availability for this (day, period) across overlapping versions
        $overlappingIds = $this->detector->overlappingVersionIds($version);
        $bookedRoomIds = TimetableEntry::query()
            ->whereIn('timetable_version_id', $overlappingIds)
            ->where('day_of_week', $dayOfWeek)
            ->where('timetable_template_period_id', $periodId)
            ->whereNotNull('classroom_id')
            ->pluck('classroom_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $roomRows = $classrooms->map(static fn (Classroom $room): array => [
            'id' => $room->id,
            'name' => $room->name,
            'code' => $room->code,
            'room_type' => $room->room_type->value,
            'capacity' => $room->capacity,
            'available' => ! in_array($room->id, $bookedRoomIds, true),
        ])->values()->all();

        return response()->json([
            'requirements' => $requirementRows,
            'classrooms' => $roomRows,
        ]);
    }

    public function storeEntry(Request $request, TimetableVersion $version): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $version->status->isEditable()) {
            return back()->withErrors(['version' => __('Published or archived timetable versions cannot be modified directly. Clone to a new draft first.')]);
        }

        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'class_subject_requirement_id' => ['required', 'integer', 'exists:class_subject_requirements,id'],
            'timetable_template_period_id' => ['required', 'integer', 'exists:timetable_template_periods,id'],
            'day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'teaching_assignment_ids' => ['required', 'array', 'min:1'],
            'teaching_assignment_ids.*' => ['integer', 'exists:teaching_assignments,id'],
            'session_group_id' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $taIds = array_values(array_map('intval', $validated['teaching_assignment_ids']));
        $eval = $this->detector->evaluateEntry(
            $version,
            (int) $validated['school_class_id'],
            (int) $validated['class_subject_requirement_id'],
            (int) $validated['timetable_template_period_id'],
            (int) $validated['day_of_week'],
            isset($validated['classroom_id']) ? (int) $validated['classroom_id'] : null,
            $taIds,
        );

        if ($eval['hard'] !== []) {
            return back()->withErrors(['conflict' => $eval['hard'][0]['message']]);
        }

        $req = ClassSubjectRequirement::query()->findOrFail((int) $validated['class_subject_requirement_id']);

        DB::transaction(function () use ($version, $validated, $taIds, $req, $actor): void {
            $entry = TimetableEntry::query()->create([
                'timetable_version_id' => $version->id,
                'school_class_id' => (int) $validated['school_class_id'],
                'class_subject_requirement_id' => $req->id,
                'timetable_template_period_id' => (int) $validated['timetable_template_period_id'],
                'day_of_week' => (int) $validated['day_of_week'],
                'classroom_id' => isset($validated['classroom_id']) ? (int) $validated['classroom_id'] : null,
                'session_group_id' => $validated['session_group_id'] ?? null,
                'delivery_mode' => $req->delivery_mode,
                'notes' => $validated['notes'] ?? null,
            ]);

            $assignments = TeachingAssignment::query()->whereIn('id', $taIds)->get();
            foreach ($assignments as $ta) {
                TimetableEntryTeacher::query()->create([
                    'timetable_entry_id' => $entry->id,
                    'teaching_assignment_id' => $ta->id,
                    'teacher_profile_id' => $ta->teacher_profile_id,
                    'assignment_role' => $ta->assignment_role,
                ]);
            }

            TimetableChangeLog::query()->create([
                'timetable_version_id' => $version->id,
                'action' => 'entry_added',
                'actor_user_id' => $actor->id,
                'diff_summary' => ['entry_id' => $entry->id, 'day_of_week' => $entry->day_of_week, 'period_id' => $entry->timetable_template_period_id],
            ]);
        });

        return back()->with('success', __('Timetable session added successfully.'));
    }

    public function moveEntry(Request $request, TimetableEntry $entry): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $version = $entry->version;

        if ($version === null || ! $version->status->isEditable()) {
            return back()->withErrors(['version' => __('Published or archived timetable versions cannot be modified directly.')]);
        }

        $validated = $request->validate([
            'day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
            'timetable_template_period_id' => ['required', 'integer', 'exists:timetable_template_periods,id'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
        ]);

        $taIds = array_values($entry->entryTeachers()->pluck('teaching_assignment_id')->map(static fn (mixed $id): int => (int) $id)->all());
        $eval = $this->detector->evaluateEntry(
            $version,
            $entry->school_class_id,
            $entry->class_subject_requirement_id,
            (int) $validated['timetable_template_period_id'],
            (int) $validated['day_of_week'],
            array_key_exists('classroom_id', $validated) ? ($validated['classroom_id'] !== null ? (int) $validated['classroom_id'] : null) : $entry->classroom_id,
            $taIds,
            $entry->id,
        );

        if ($eval['hard'] !== []) {
            return back()->withErrors(['conflict' => $eval['hard'][0]['message']]);
        }

        $entry->update([
            'day_of_week' => (int) $validated['day_of_week'],
            'timetable_template_period_id' => (int) $validated['timetable_template_period_id'],
            'classroom_id' => array_key_exists('classroom_id', $validated) ? ($validated['classroom_id'] !== null ? (int) $validated['classroom_id'] : null) : $entry->classroom_id,
        ]);

        TimetableChangeLog::query()->create([
            'timetable_version_id' => $version->id,
            'action' => 'entry_moved',
            'actor_user_id' => $actor->id,
            'diff_summary' => ['entry_id' => $entry->id, 'day_of_week' => $entry->day_of_week, 'period_id' => $entry->timetable_template_period_id],
        ]);

        return back()->with('success', __('Timetable session moved successfully.'));
    }

    public function destroyEntry(Request $request, TimetableEntry $entry): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $version = $entry->version;

        if ($version === null || ! $version->status->isEditable()) {
            return back()->withErrors(['version' => __('Published or archived timetable versions cannot be modified directly.')]);
        }

        $entryId = $entry->id;
        $entry->delete();

        TimetableChangeLog::query()->create([
            'timetable_version_id' => $version->id,
            'action' => 'entry_deleted',
            'actor_user_id' => $actor->id,
            'diff_summary' => ['entry_id' => $entryId],
        ]);

        return back()->with('success', __('Timetable session removed from draft.'));
    }
}
