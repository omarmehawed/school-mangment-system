<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Examinations\Enums\ExamIncidentStatus;
use App\Modules\Examinations\Enums\ExamParticipationStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamIncident;
use App\Modules\Examinations\Models\ExamInvigilatorAssignment;
use App\Modules\Examinations\Models\ExamParticipation;
use App\Modules\Examinations\Models\ExamSeatAllocation;
use App\Modules\Examinations\Services\ExamParticipationSyncService;
use App\Modules\Examinations\Services\ExamScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class InvigilatorExamDayController extends Controller
{
    public function __construct(
        private readonly ExamScopeService $scopeService,
        private readonly ExamParticipationSyncService $participationSync,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $staff = $this->scopeService->staffProfileFor($user);
        $isManager = $user->can('examinations.committees.manage') || $user->can('examinations.manage');

        $assignmentsQuery = ExamInvigilatorAssignment::query()
            ->with(['exam.subject', 'exam.gradeLevel', 'committee.rooms.classroom', 'staffProfile', 'replacedByStaff'])
            ->orderByDesc('id');

        if (! $isManager && $staff !== null) {
            $assignmentsQuery->where(static function ($q) use ($staff): void {
                $q->where('staff_profile_id', $staff->id)
                    ->orWhere('replaced_by_staff_id', $staff->id);
            });
        } elseif (! $isManager) {
            $assignmentsQuery->whereRaw('1 = 0');
        }

        $assignments = $assignmentsQuery->limit(50)->get();

        $selectedAssignmentId = $request->integer('assignment_id') ?: ($assignments->first()->id ?? 0);
        /** @var ExamInvigilatorAssignment|null $activeAssignment */
        $activeAssignment = $assignments->firstWhere('id', $selectedAssignmentId) ?? $assignments->first();

        $roster = [];
        $incidents = [];

        if ($activeAssignment !== null) {
            $allocations = ExamSeatAllocation::query()
                ->with(['student', 'classroom'])
                ->where('exam_id', $activeAssignment->exam_id)
                ->where('exam_committee_id', $activeAssignment->exam_committee_id)
                ->orderBy('seat_number')
                ->get();

            $participations = ExamParticipation::query()
                ->where('exam_id', $activeAssignment->exam_id)
                ->get()
                ->keyBy('student_id');

            $roster = $allocations->map(static function (ExamSeatAllocation $alloc) use ($participations): array {
                /** @var ExamParticipation|null $p */
                $p = $participations->get($alloc->student_id);
                $student = $alloc->student;

                return [
                    'student_id' => $alloc->student_id,
                    'student_number' => (string) ($student->student_number ?? ''),
                    'student_name_en' => trim((string) ($student->first_name_en ?? '').' '.(string) ($student->last_name_en ?? '')),
                    'student_name_ar' => trim((string) ($student->first_name_ar ?? '').' '.(string) ($student->last_name_ar ?? '')),
                    'seat_number' => $alloc->seat_number,
                    'classroom_name' => $alloc->classroom->name ?? '',
                    'participation_id' => $p?->id,
                    'status' => $p?->status->value ?? ExamParticipationStatus::Expected->value,
                    'reason' => $p?->reason,
                    'attendance_excuse_id' => $p?->attendance_excuse_id,
                ];
            })->values()->all();

            $incidents = ExamIncident::query()
                ->with('student')
                ->where('exam_id', $activeAssignment->exam_id)
                ->where('exam_committee_id', $activeAssignment->exam_committee_id)
                ->orderByDesc('id')
                ->get()
                ->map(static fn (ExamIncident $inc): array => [
                    'id' => $inc->id,
                    'student_name' => $inc->student !== null
                        ? trim((string) ($inc->student->first_name_en ?? '').' '.(string) ($inc->student->last_name_en ?? ''))
                        : null,
                    'incident_type' => $inc->incident_type,
                    'description' => $inc->description,
                    'status' => $inc->status->value,
                    'created_at' => $inc->created_at?->toIso8601String(),
                ])
                ->values()
                ->all();
        }

        return Inertia::render('examinations/invigilator-day', [
            'assignments' => $assignments->map(static fn (ExamInvigilatorAssignment $a): array => [
                'id' => $a->id,
                'exam_id' => $a->exam_id,
                'exam_code' => $a->exam->code ?? '',
                'exam_title' => $a->exam->title ?? '',
                'subject_en' => $a->exam?->subject->name_en ?? '',
                'subject_ar' => $a->exam?->subject->name_ar ?? '',
                'window_start_at' => $a->exam?->window_start_at?->toIso8601String(),
                'exam_committee_id' => $a->exam_committee_id,
                'committee_en' => $a->committee->name_en ?? '',
                'committee_ar' => $a->committee->name_ar ?? '',
                'role' => $a->role,
                'end_report_note' => $a->end_report_note,
            ])->values(),
            'activeAssignmentId' => $activeAssignment?->id,
            'roster' => $roster,
            'incidents' => $incidents,
            'participationStatuses' => array_column(ExamParticipationStatus::cases(), 'value'),
        ]);
    }

    public function markRollCall(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'entries.*.status' => ['required', Rule::enum(ExamParticipationStatus::class)],
            'entries.*.reason' => ['nullable', 'string', 'max:500'],
            'entries.*.attendance_excuse_id' => ['nullable', 'integer', 'exists:attendance_excuses,id'],
        ]);

        $updated = $this->participationSync->bulkMarkAttendance($exam, $validated['entries'], $user);

        return back()->with('success', "Roll call saved ({$updated} students updated).");
    }

    public function updateParticipation(Request $request, ExamParticipation $participation): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $exam = $participation->exam()->firstOrFail();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ExamParticipationStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
            'attendance_excuse_id' => ['nullable', 'integer', 'exists:attendance_excuses,id'],
        ]);

        $this->participationSync->updateStatus(
            $participation,
            ExamParticipationStatus::from((string) $validated['status']),
            $user,
            $validated['reason'] ?? null,
            isset($validated['attendance_excuse_id']) ? (int) $validated['attendance_excuse_id'] : null,
        );

        return back()->with('success', 'Participation status updated.');
    }

    public function storeQuickIncident(Request $request, ExamInvigilatorAssignment $assignment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $exam = $assignment->exam()->firstOrFail();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'incident_type' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        ExamIncident::query()->create([
            'exam_id' => $assignment->exam_id,
            'exam_committee_id' => $assignment->exam_committee_id,
            'student_id' => $validated['student_id'] ?? null,
            'incident_type' => $validated['incident_type'],
            'description' => $validated['description'],
            'status' => ExamIncidentStatus::Open,
            'reported_by' => $user->id,
        ]);

        return back()->with('success', 'Incident logged.');
    }

    public function submitEndReport(Request $request, ExamInvigilatorAssignment $assignment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $exam = $assignment->exam()->firstOrFail();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'end_report_note' => ['required', 'string', 'max:3000'],
        ]);

        $assignment->update([
            'end_report_note' => $validated['end_report_note'],
        ]);

        return back()->with('success', 'Committee end report submitted.');
    }
}
