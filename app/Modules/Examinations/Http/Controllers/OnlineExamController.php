<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Examinations\Enums\AttemptLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamAttempt;
use App\Modules\Examinations\Models\ExamAttemptEvent;
use App\Modules\Examinations\Models\ExamScore;
use App\Modules\Examinations\Services\OnlineExamEngineService;
use App\Modules\Students\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class OnlineExamController extends Controller
{
    public function __construct(
        private readonly OnlineExamEngineService $engineService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->engineService->resolveStudentForUser($user);
        $now = Carbon::now();

        $exams = $student !== null
            ? $this->engineService->eligibleExamsForStudent($student)->values()->all()
            : [];

        $recentAttempts = $student !== null
            ? ExamAttempt::query()
                ->with(['exam.subject'])
                ->where('student_id', $student->id)
                ->orderByDesc('updated_at')
                ->limit(20)
                ->get()
                ->map(static fn (ExamAttempt $a): array => [
                    'id' => $a->id,
                    'exam_id' => $a->exam_id,
                    'exam_code' => (string) ($a->exam->code ?? ''),
                    'exam_title' => (string) ($a->exam->title ?? ''),
                    'subject_name_en' => (string) ($a->exam?->subject->name_en ?? ''),
                    'subject_name_ar' => (string) ($a->exam?->subject->name_ar ?? ''),
                    'attempt_number' => $a->attempt_number,
                    'status' => $a->status->value,
                    'started_at' => $a->started_at?->toIso8601String(),
                    'deadline_at' => $a->deadline_at?->toIso8601String(),
                    'submitted_at' => $a->submitted_at?->toIso8601String(),
                ])
                ->values()
                ->all()
            : [];

        return Inertia::render('examinations/online/index', [
            'student' => $student !== null ? $this->formatStudent($student) : null,
            'exams' => $exams,
            'recent_attempts' => $recentAttempts,
            'server_time' => $now->toIso8601String(),
        ]);
    }

    public function ping(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'server_time' => Carbon::now()->toIso8601String(),
        ]);
    }

    public function readiness(Request $request, Exam $exam): Response
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->engineService->resolveStudentForUser($user);
        abort_if($student === null, 403, 'Student profile not found for this account.');

        $exam->load(['subject', 'gradeLevel']);
        $eligibility = $this->engineService->checkEligibility($exam, $student);
        $accommodation = $this->engineService->activeAccommodationForStudent($student->id);
        $extraMinutes = $this->engineService->calculateExtraTimeMinutes($exam, $student);
        $settings = $this->engineService->resolveSettings($exam);

        return Inertia::render('examinations/online/readiness', [
            'exam' => [
                'id' => $exam->id,
                'code' => $exam->code,
                'title' => $exam->title,
                'subject_name_en' => (string) ($exam->subject->name_en ?? ''),
                'subject_name_ar' => (string) ($exam->subject->name_ar ?? ''),
                'grade_level_name_en' => (string) ($exam->gradeLevel->name_en ?? ''),
                'grade_level_name_ar' => (string) ($exam->gradeLevel->name_ar ?? ''),
                'duration_minutes' => $exam->duration_minutes,
                'extra_time_minutes' => $extraMinutes,
                'effective_duration_minutes' => $exam->duration_minutes + $extraMinutes,
                'max_score' => (float) $exam->max_score,
                'pass_mark' => (float) $exam->pass_mark,
                'attempts_allowed' => $exam->attempts_allowed,
                'scoring_rule' => $exam->scoring_rule->value,
                'window_start_at' => $exam->window_start_at?->toIso8601String(),
                'window_end_at' => $exam->window_end_at?->toIso8601String(),
                'instructions' => $exam->instructions,
                'shuffle_questions' => (bool) $exam->shuffle_questions,
                'shuffle_options' => (bool) $exam->shuffle_options,
                'fullscreen_required' => (bool) $exam->fullscreen_required,
                'copy_paste_restricted' => (bool) $exam->copy_paste_restricted,
                'warnings_enabled' => (bool) $exam->warnings_enabled,
                'max_warnings' => (int) $exam->max_warnings,
                'warning_action' => (string) ($exam->warning_action ?: 'flag_only'),
                'status' => $exam->status->value,
            ],
            'eligibility' => $eligibility,
            'accommodation' => $accommodation !== null ? [
                'extra_time_multiplier' => $accommodation->extra_time_multiplier !== null ? (float) $accommodation->extra_time_multiplier : null,
                'extra_time_minutes' => $accommodation->extra_time_minutes,
                'computed_extra_minutes' => $extraMinutes,
                'reason' => $accommodation->reason,
            ] : null,
            'settings' => [
                'autosave_grace_seconds' => $settings->autosave_grace_seconds,
                'offline_sync_grace_seconds' => OnlineExamEngineService::OFFLINE_SYNC_GRACE_SECONDS,
                'focus_loss_logging_enabled' => (bool) $settings->focus_loss_logging_enabled,
            ],
            'server_time' => Carbon::now()->toIso8601String(),
        ]);
    }

    public function start(Request $request, Exam $exam): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->engineService->resolveStudentForUser($user);
        abort_if($student === null, 403, 'Student profile not found for this account.');

        $attempt = $this->engineService->startOrResumeAttempt(
            exam: $exam,
            student: $student,
            actor: $user,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'attempt_id' => $attempt->id,
                'status' => $attempt->status->value,
                'redirect_url' => route('examinations.online.take', $attempt),
            ]);
        }

        return redirect()->route('examinations.online.take', $attempt);
    }

    public function take(Request $request, ExamAttempt $attempt): Response
    {
        $student = $this->assertAttemptOwnership($request, $attempt);
        $exam = $attempt->exam()->with(['subject', 'gradeLevel'])->firstOrFail();
        $settings = $this->engineService->resolveSettings($exam);
        $now = Carbon::now();

        $isSubmitted = in_array($attempt->status, [
            AttemptLifecycleStatus::Submitted,
            AttemptLifecycleStatus::AutoSubmitted,
            AttemptLifecycleStatus::Graded,
        ], true);
        $isInvalidated = $attempt->status === AttemptLifecycleStatus::Invalidated;

        $paper = $attempt->status === AttemptLifecycleStatus::InProgress
            ? $this->engineService->buildShuffledPaperForAttempt($attempt)
            : null;

        $answers = $attempt->answers()->get();
        $savedAnswers = [];
        foreach ($answers as $ans) {
            $savedAnswers[(string) $ans->question_id] = [
                'question_id' => $ans->question_id,
                'answer_payload' => $ans->answer_payload,
                'sequence_number' => $ans->sequence_number,
                'flagged_for_review' => $ans->flagged_for_review,
                'saved_at' => $ans->saved_at?->toIso8601String(),
            ];
        }

        $remainingSeconds = $attempt->status === AttemptLifecycleStatus::InProgress && $attempt->deadline_at !== null
            ? max(0, (int) $now->diffInSeconds($attempt->deadline_at, false))
            : 0;

        $receipt = null;
        if ($isSubmitted) {
            $totalQuestions = 0;
            $approved = $this->engineService->approvedPaperVersion($exam);
            if ($approved !== null && is_array($approved->frozen_snapshot)) {
                $sections = is_array($approved->frozen_snapshot['sections'] ?? null)
                    ? $approved->frozen_snapshot['sections']
                    : [];
                foreach ($sections as $sec) {
                    if (is_array($sec['items'] ?? null)) {
                        $totalQuestions += count($sec['items']);
                    }
                }
            }

            $scorePublished = $exam->published_at !== null;
            $publishedScore = null;
            if ($scorePublished) {
                $examScore = ExamScore::query()
                    ->where('exam_id', $exam->id)
                    ->where('student_id', $student->id)
                    ->first();
                $publishedScore = $examScore?->normalized_score !== null
                    ? (float) $examScore->normalized_score
                    : null;
            }

            $receipt = [
                'attempt_number' => $attempt->attempt_number,
                'status' => $attempt->status->value,
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                'answered_count' => $answers->count(),
                'total_questions' => $totalQuestions,
                'score_published' => $scorePublished,
                'normalized_score' => $publishedScore,
                'max_score' => (float) $exam->max_score,
            ];
        }

        return Inertia::render('examinations/online/take', [
            'exam' => [
                'id' => $exam->id,
                'code' => $exam->code,
                'title' => $exam->title,
                'subject_name_en' => (string) ($exam->subject->name_en ?? ''),
                'subject_name_ar' => (string) ($exam->subject->name_ar ?? ''),
                'duration_minutes' => $exam->duration_minutes,
                'max_score' => (float) $exam->max_score,
                'pass_mark' => (float) $exam->pass_mark,
                'instructions' => $exam->instructions,
                'shuffle_questions' => (bool) $exam->shuffle_questions,
                'shuffle_options' => (bool) $exam->shuffle_options,
                'fullscreen_required' => (bool) $exam->fullscreen_required,
                'copy_paste_restricted' => (bool) $exam->copy_paste_restricted,
                'warnings_enabled' => (bool) $exam->warnings_enabled,
                'max_warnings' => (int) $exam->max_warnings,
                'warning_action' => (string) ($exam->warning_action ?: 'flag_only'),
                'published' => $exam->published_at !== null,
            ],
            'attempt' => [
                'id' => $attempt->id,
                'exam_id' => $attempt->exam_id,
                'attempt_number' => $attempt->attempt_number,
                'status' => $attempt->status->value,
                'started_at' => $attempt->started_at?->toIso8601String(),
                'deadline_at' => $attempt->deadline_at?->toIso8601String(),
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                'pending_sync_at' => $attempt->pending_sync_at?->toIso8601String(),
                'local_finalized_at' => $attempt->local_finalized_at?->toIso8601String(),
                'extra_time_minutes' => $attempt->extra_time_minutes,
                'last_sequence_number' => $attempt->last_sequence_number,
                'warning_count' => $attempt->warning_count,
                'flagged_for_review' => (bool) $attempt->flagged_for_review,
                'server_remaining_seconds' => $remainingSeconds,
                'is_submitted' => $isSubmitted,
                'is_invalidated' => $isInvalidated,
                'invalidation_reason' => $attempt->invalidation_reason,
            ],
            'paper' => $paper,
            'saved_answers' => $savedAnswers,
            'receipt' => $receipt,
            'settings' => [
                'autosave_grace_seconds' => $settings->autosave_grace_seconds,
                'offline_sync_grace_seconds' => OnlineExamEngineService::OFFLINE_SYNC_GRACE_SECONDS,
                'focus_loss_logging_enabled' => (bool) $settings->focus_loss_logging_enabled,
            ],
            'server_time' => $now->toIso8601String(),
        ]);
    }

    public function autosave(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->assertAttemptOwnership($request, $attempt);

        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'min:1'],
            'answer_payload' => ['nullable'],
            'sequence_number' => ['required', 'integer', 'min:1'],
            'flagged_for_review' => ['sometimes', 'boolean'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $result = $this->engineService->saveAnswer(
            attempt: $attempt,
            questionId: (int) $validated['question_id'],
            answerPayload: $validated['answer_payload'] ?? null,
            sequenceNumber: (int) $validated['sequence_number'],
            flaggedForReview: (bool) ($validated['flagged_for_review'] ?? false),
            actor: $user,
        );

        return response()->json($result);
    }

    public function event(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->assertAttemptOwnership($request, $attempt);

        $allowedEvents = array_merge(
            [
                ExamAttemptEvent::EVENT_DISCONNECTED,
                ExamAttemptEvent::EVENT_RECONNECTED,
                ExamAttemptEvent::EVENT_FOCUS_LOST,
            ],
            ExamAttemptEvent::MONITORING_VIOLATION_EVENTS,
        );

        $validated = $request->validate([
            'event_type' => ['required', 'string', Rule::in($allowedEvents)],
            'payload' => ['nullable', 'array'],
        ]);

        /** @var User $user */
        $user = $request->user();

        /** @var array<string, mixed> $payload */
        $payload = is_array($validated['payload'] ?? null) ? $validated['payload'] : [];

        $result = $this->engineService->recordMonitoringEvent(
            attempt: $attempt,
            eventType: (string) $validated['event_type'],
            actor: $user,
            payload: $payload,
        );

        return response()->json($result);
    }

    public function syncOffline(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->assertAttemptOwnership($request, $attempt);

        $validated = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer', 'min:1'],
            'answers.*.answer_payload' => ['nullable'],
            'answers.*.sequence_number' => ['required', 'integer', 'min:1'],
            'answers.*.flagged_for_review' => ['sometimes', 'boolean'],
            'local_finalized_at' => ['nullable', 'date'],
            'finalize' => ['sometimes', 'boolean'],
        ]);

        /** @var User $user */
        $user = $request->user();

        /** @var list<array{question_id: int, answer_payload?: mixed, sequence_number: int, flagged_for_review?: bool}> $answers */
        $answers = $validated['answers'];

        $result = $this->engineService->syncOfflineSubmission(
            attempt: $attempt,
            queuedAnswers: $answers,
            localFinalizedAt: isset($validated['local_finalized_at']) ? (string) $validated['local_finalized_at'] : null,
            finalize: (bool) ($validated['finalize'] ?? true),
            actor: $user,
        );

        return response()->json($result);
    }

    public function submit(Request $request, ExamAttempt $attempt): RedirectResponse|JsonResponse
    {
        $this->assertAttemptOwnership($request, $attempt);

        /** @var User $user */
        $user = $request->user();

        $submitted = $this->engineService->submitAttempt($attempt, $user);

        if ($request->wantsJson()) {
            return response()->json([
                'attempt_id' => $submitted->id,
                'status' => $submitted->status->value,
                'submitted_at' => $submitted->submitted_at?->toIso8601String(),
            ]);
        }

        return redirect()
            ->route('examinations.online.take', $submitted)
            ->with('status', 'Exam submitted successfully.');
    }

    /**
     * Strict IDOR ownership guard: only the student who owns the attempt may access it.
     */
    private function assertAttemptOwnership(Request $request, ExamAttempt $attempt): Student
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->engineService->resolveStudentForUser($user);

        abort_if($student === null || $attempt->student_id !== $student->id, 403, 'You do not have access to this exam attempt.');

        return $student;
    }

    /**
     * @return array{id: int, student_number: string, name_en: string, name_ar: string}
     */
    private function formatStudent(Student $student): array
    {
        $nameEn = trim((string) ($student->first_name_en ?? '').' '.(string) ($student->last_name_en ?? ''));
        $nameAr = trim((string) ($student->first_name_ar ?? '').' '.(string) ($student->last_name_ar ?? ''));

        return [
            'id' => $student->id,
            'student_number' => (string) ($student->student_number ?? ''),
            'name_en' => $nameEn !== '' ? $nameEn : "Student #{$student->id}",
            'name_ar' => $nameAr !== '' ? $nameAr : ($nameEn !== '' ? $nameEn : "Student #{$student->id}"),
        ];
    }
}
