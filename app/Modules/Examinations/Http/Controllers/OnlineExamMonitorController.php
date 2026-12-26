<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamAccommodation;
use App\Modules\Examinations\Models\ExamAttempt;
use App\Modules\Examinations\Services\ExamScopeService;
use App\Modules\Examinations\Services\OnlineExamEngineService;
use App\Modules\Examinations\Services\OnlineExamMonitorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class OnlineExamMonitorController extends Controller
{
    public function __construct(
        private readonly ExamScopeService $scopeService,
        private readonly OnlineExamMonitorService $monitorService,
        private readonly OnlineExamEngineService $engineService,
    ) {}

    public function show(Request $request, Exam $exam): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $exam->load(['subject', 'gradeLevel', 'branch']);
        $monitor = $this->monitorService->getMonitorSummary($exam, $user);
        $settings = $this->engineService->resolveSettings($exam);

        return Inertia::render('examinations/live-monitor', [
            'exam' => [
                'id' => $exam->id,
                'code' => $exam->code,
                'title' => $exam->title,
                'subject_name_en' => (string) ($exam->subject->name_en ?? ''),
                'subject_name_ar' => (string) ($exam->subject->name_ar ?? ''),
                'grade_level_name_en' => (string) ($exam->gradeLevel->name_en ?? ''),
                'grade_level_name_ar' => (string) ($exam->gradeLevel->name_ar ?? ''),
                'branch_name_en' => (string) ($exam->branch->name_en ?? ''),
                'branch_name_ar' => (string) ($exam->branch->name_ar ?? ''),
                'duration_minutes' => $exam->duration_minutes,
                'window_start_at' => $exam->window_start_at?->toIso8601String(),
                'window_end_at' => $exam->window_end_at?->toIso8601String(),
                'status' => $exam->status->value,
                'delivery_mode' => $exam->delivery_mode->value,
                'attempts_allowed' => $exam->attempts_allowed,
                'shuffle_questions' => (bool) $exam->shuffle_questions,
                'shuffle_options' => (bool) $exam->shuffle_options,
                'fullscreen_required' => (bool) $exam->fullscreen_required,
                'copy_paste_restricted' => (bool) $exam->copy_paste_restricted,
                'warnings_enabled' => (bool) $exam->warnings_enabled,
                'max_warnings' => (int) $exam->max_warnings,
                'warning_action' => (string) ($exam->warning_action ?: 'flag_only'),
            ],
            'monitor' => $monitor,
            'settings' => [
                'autosave_grace_seconds' => $settings->autosave_grace_seconds,
                'focus_loss_logging_enabled' => (bool) $settings->focus_loss_logging_enabled,
            ],
        ]);
    }

    public function poll(Request $request, Exam $exam): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        return response()->json($this->monitorService->getMonitorSummary($exam, $user));
    }

    public function extend(Request $request, ExamAttempt $attempt): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $exam = $attempt->exam()->firstOrFail();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'minutes' => ['required', 'integer', 'min:1', 'max:240'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $updated = $this->monitorService->extendTime(
            attempt: $attempt,
            minutes: (int) $validated['minutes'],
            reason: (string) $validated['reason'],
            actor: $user,
        );

        if ($request->wantsJson()) {
            return response()->json([
                'attempt_id' => $updated->id,
                'deadline_at' => $updated->deadline_at?->toIso8601String(),
                'extra_time_minutes' => $updated->extra_time_minutes,
            ]);
        }

        return back()->with('status', 'Attempt time extended.');
    }

    public function invalidate(Request $request, ExamAttempt $attempt): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $exam = $attempt->exam()->firstOrFail();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $updated = $this->monitorService->invalidateAttempt(
            attempt: $attempt,
            reason: (string) $validated['reason'],
            actor: $user,
        );

        if ($request->wantsJson()) {
            return response()->json([
                'attempt_id' => $updated->id,
                'status' => $updated->status->value,
                'invalidation_reason' => $updated->invalidation_reason,
            ]);
        }

        return back()->with('status', 'Attempt invalidated.');
    }

    public function reopen(Request $request, ExamAttempt $attempt): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $exam = $attempt->exam()->firstOrFail();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $newAttempt = $this->monitorService->reopenAttempt(
            attempt: $attempt,
            reason: (string) $validated['reason'],
            actor: $user,
        );

        if ($request->wantsJson()) {
            return response()->json([
                'attempt_id' => $newAttempt->id,
                'attempt_number' => $newAttempt->attempt_number,
                'status' => $newAttempt->status->value,
                'deadline_at' => $newAttempt->deadline_at?->toIso8601String(),
                'reopen_reason' => $newAttempt->reopen_reason,
            ], 201);
        }

        return back()->with('status', 'New attempt opened for student.');
    }

    public function indexAccommodations(Request $request): JsonResponse
    {
        $studentId = $request->integer('student_id');
        $activeOnly = $request->boolean('active_only', false);

        $accommodations = ExamAccommodation::query()
            ->with(['student', 'grantedBy:id,name'])
            ->when($studentId > 0, static fn ($q) => $q->where('student_id', $studentId))
            ->when($activeOnly, static fn ($q) => $q->where('is_active', true))
            ->orderByDesc('updated_at')
            ->get()
            ->map(static function (ExamAccommodation $acc): array {
                $student = $acc->student;
                $nameEn = $student !== null
                    ? trim((string) ($student->first_name_en ?? '').' '.(string) ($student->last_name_en ?? ''))
                    : '';
                $nameAr = $student !== null
                    ? trim((string) ($student->first_name_ar ?? '').' '.(string) ($student->last_name_ar ?? ''))
                    : '';

                return [
                    'id' => $acc->id,
                    'student_id' => $acc->student_id,
                    'student_number' => (string) ($student->student_number ?? ''),
                    'student_name_en' => $nameEn !== '' ? $nameEn : "Student #{$acc->student_id}",
                    'student_name_ar' => $nameAr !== '' ? $nameAr : ($nameEn !== '' ? $nameEn : "Student #{$acc->student_id}"),
                    'extra_time_multiplier' => $acc->extra_time_multiplier !== null ? (float) $acc->extra_time_multiplier : null,
                    'extra_time_minutes' => $acc->extra_time_minutes,
                    'reason' => $acc->reason,
                    'is_active' => (bool) $acc->is_active,
                    'granted_by' => $acc->grantedBy?->name,
                    'updated_at' => $acc->updated_at?->toIso8601String(),
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'data' => $accommodations,
        ]);
    }

    public function storeAccommodation(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'extra_time_multiplier' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'extra_time_minutes' => ['nullable', 'integer', 'min:0', 'max:300'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $multiplier = isset($validated['extra_time_multiplier']) ? (float) $validated['extra_time_multiplier'] : null;
        $minutes = isset($validated['extra_time_minutes']) ? (int) $validated['extra_time_minutes'] : null;

        if (($multiplier === null || $multiplier <= 1.0) && ($minutes === null || $minutes <= 0)) {
            throw ValidationException::withMessages([
                'extra_time_minutes' => 'Specify either an extra_time_multiplier greater than 1.0 or extra_time_minutes greater than 0.',
            ]);
        }

        /** @var User $user */
        $user = $request->user();

        $accommodation = ExamAccommodation::query()->updateOrCreate(
            ['student_id' => (int) $validated['student_id']],
            [
                'extra_time_multiplier' => $multiplier !== null ? number_format($multiplier, 2, '.', '') : null,
                'extra_time_minutes' => $minutes,
                'reason' => trim((string) $validated['reason']),
                'granted_by' => $user->id,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ],
        );

        if ($request->wantsJson()) {
            return response()->json([
                'id' => $accommodation->id,
                'student_id' => $accommodation->student_id,
                'extra_time_multiplier' => $accommodation->extra_time_multiplier !== null ? (float) $accommodation->extra_time_multiplier : null,
                'extra_time_minutes' => $accommodation->extra_time_minutes,
                'reason' => $accommodation->reason,
                'is_active' => (bool) $accommodation->is_active,
            ], 201);
        }

        return back()->with('status', 'Student exam accommodation saved.');
    }

    public function destroyAccommodation(Request $request, ExamAccommodation $accommodation): RedirectResponse|JsonResponse
    {
        $accommodation->delete();

        if ($request->wantsJson()) {
            return response()->json(['deleted' => true]);
        }

        return back()->with('status', 'Student exam accommodation removed.');
    }
}
