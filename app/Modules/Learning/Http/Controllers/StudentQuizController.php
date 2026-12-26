<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Learning\Enums\QuizAttemptStatus;
use App\Modules\Learning\Enums\QuizStatus;
use App\Modules\Learning\Models\LmsQuiz;
use App\Modules\Learning\Models\LmsQuizAttempt;
use App\Modules\Learning\Services\LmsQuizService;
use App\Modules\Students\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class StudentQuizController extends Controller
{
    public function __construct(
        private readonly LmsQuizService $quizService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $student = Student::query()->where('user_id', $user->id)->first();
        $now = Carbon::now();

        $quizzes = [];
        $attempts = [];

        if ($student !== null) {
            $publishedQuizzes = LmsQuiz::query()
                ->with(['subject', 'targetClasses:id'])
                ->where('status', QuizStatus::Published->value)
                ->orderByDesc('id')
                ->get();

            foreach ($publishedQuizzes as $quiz) {
                if (! $this->quizService->isStudentTargeted($quiz, $student)) {
                    continue;
                }

                $eligibility = $this->quizService->checkStudentEligibility($quiz, $student);
                $quizzes[] = [
                    'id' => $quiz->id,
                    'title' => $quiz->title,
                    'description' => $quiz->description,
                    'subject_name_en' => (string) ($quiz->subject->name_en ?? ''),
                    'subject_name_ar' => (string) ($quiz->subject->name_ar ?? ''),
                    'max_score' => (float) $quiz->max_score,
                    'pass_mark' => (float) $quiz->pass_mark,
                    'duration_minutes' => $quiz->duration_minutes,
                    'available_from' => $quiz->available_from?->toIso8601String(),
                    'available_until' => $quiz->available_until?->toIso8601String(),
                    'max_attempts' => $quiz->max_attempts,
                    'fullscreen_required' => $quiz->fullscreen_required,
                    'copy_paste_restricted' => $quiz->copy_paste_restricted,
                    'warnings_enabled' => $quiz->warnings_enabled,
                    'max_warnings' => $quiz->max_warnings,
                    'warning_action' => $quiz->warning_action->value,
                    'eligibility' => $eligibility,
                ];
            }

            $attempts = LmsQuizAttempt::query()
                ->with('quiz.subject')
                ->where('student_id', $student->id)
                ->orderByDesc('id')
                ->limit(30)
                ->get()
                ->map(static fn (LmsQuizAttempt $a): array => [
                    'id' => $a->id,
                    'lms_quiz_id' => $a->lms_quiz_id,
                    'quiz_title' => (string) ($a->quiz->title ?? ''),
                    'subject_name_en' => (string) ($a->quiz?->subject->name_en ?? ''),
                    'subject_name_ar' => (string) ($a->quiz?->subject->name_ar ?? ''),
                    'attempt_number' => $a->attempt_number,
                    'status' => $a->status->value,
                    'started_at' => $a->started_at?->toIso8601String(),
                    'submitted_at' => $a->submitted_at?->toIso8601String(),
                    'earned_score' => $a->status === QuizAttemptStatus::Published && $a->earned_score !== null
                        ? (float) $a->earned_score
                        : null,
                    'max_score' => (float) ($a->quiz->max_score ?? 0),
                    'teacher_feedback' => $a->status === QuizAttemptStatus::Published ? $a->teacher_feedback : null,
                ])
                ->values()
                ->all();
        }

        return Inertia::render('portals/student/learning/quizzes/index', [
            'quizzes' => $quizzes,
            'attempts' => $attempts,
            'server_time' => $now->toIso8601String(),
        ]);
    }

    public function start(Request $request, LmsQuiz $quiz): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = Student::query()->where('user_id', $user->id)->first();
        abort_if($student === null, 403, 'Student profile not found.');

        $attempt = $this->quizService->startOrResumeAttempt($quiz, $student);

        if ($request->wantsJson()) {
            return response()->json([
                'attempt_id' => $attempt->id,
                'status' => $attempt->status->value,
                'redirect_url' => route('student.learning.quizzes.take', $attempt),
            ]);
        }

        return redirect()->route('student.learning.quizzes.take', $attempt);
    }

    public function take(Request $request, LmsQuizAttempt $attempt): Response
    {
        $this->assertOwnership($request, $attempt);

        $quiz = $attempt->quiz()->with('subject')->firstOrFail();
        $now = Carbon::now();
        $isInProgress = $attempt->status === QuizAttemptStatus::InProgress;

        $questions = $isInProgress
            ? $this->quizService->buildStudentQuestionsForAttempt($attempt)
            : [];

        $savedAnswers = [];
        foreach ($attempt->answers()->get() as $ans) {
            $savedAnswers[(string) $ans->question_id] = [
                'question_id' => $ans->question_id,
                'selected_option_id' => $ans->selected_option_id,
                'text_answer' => $ans->text_answer,
                'answer_payload' => $ans->answer_payload,
                'sequence_number' => $ans->sequence_number,
                'saved_at' => $ans->saved_at?->toIso8601String(),
            ];
        }

        $remainingSeconds = $isInProgress && $attempt->deadline_at !== null
            ? max(0, (int) $now->diffInSeconds($attempt->deadline_at, false))
            : 0;

        return Inertia::render('portals/student/learning/quizzes/take', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'subject_name_en' => (string) ($quiz->subject->name_en ?? ''),
                'subject_name_ar' => (string) ($quiz->subject->name_ar ?? ''),
                'max_score' => (float) $quiz->max_score,
                'pass_mark' => (float) $quiz->pass_mark,
                'duration_minutes' => $quiz->duration_minutes,
                'fullscreen_required' => $quiz->fullscreen_required,
                'copy_paste_restricted' => $quiz->copy_paste_restricted,
                'warnings_enabled' => $quiz->warnings_enabled,
                'max_warnings' => $quiz->max_warnings,
                'warning_action' => $quiz->warning_action->value,
            ],
            'attempt' => [
                'id' => $attempt->id,
                'attempt_number' => $attempt->attempt_number,
                'status' => $attempt->status->value,
                'started_at' => $attempt->started_at?->toIso8601String(),
                'deadline_at' => $attempt->deadline_at?->toIso8601String(),
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                'last_sequence_number' => $attempt->last_sequence_number,
                'server_remaining_seconds' => $remainingSeconds,
                'warning_count' => $attempt->warning_count,
                'flagged_for_review' => $attempt->flagged_for_review,
                'earned_score' => $attempt->status === QuizAttemptStatus::Published && $attempt->earned_score !== null
                    ? (float) $attempt->earned_score
                    : null,
                'teacher_feedback' => $attempt->status === QuizAttemptStatus::Published ? $attempt->teacher_feedback : null,
            ],
            'questions' => $questions,
            'saved_answers' => $savedAnswers,
            'server_time' => $now->toIso8601String(),
        ]);
    }

    public function autosave(Request $request, LmsQuizAttempt $attempt): JsonResponse
    {
        $this->assertOwnership($request, $attempt);

        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'min:1'],
            'selected_option_id' => ['nullable', 'integer', 'exists:question_options,id'],
            'text_answer' => ['nullable', 'string'],
            'answer_payload' => ['nullable'],
            'sequence_number' => ['required', 'integer', 'min:1'],
        ]);

        $result = $this->quizService->saveAnswer(
            attempt: $attempt,
            questionId: (int) $validated['question_id'],
            selectedOptionId: isset($validated['selected_option_id']) ? (int) $validated['selected_option_id'] : null,
            textAnswer: isset($validated['text_answer']) ? (string) $validated['text_answer'] : null,
            answerPayload: $validated['answer_payload'] ?? null,
            sequenceNumber: (int) $validated['sequence_number'],
        );

        return response()->json($result);
    }

    public function event(Request $request, LmsQuizAttempt $attempt): JsonResponse
    {
        $this->assertOwnership($request, $attempt);

        $validated = $request->validate([
            'event_type' => [
                'required',
                'string',
                Rule::in([
                    'fullscreen_exit',
                    'visibility_change',
                    'tab_switch',
                    'page_blur',
                    'copy_attempt',
                    'paste_attempt',
                    'external_link_attempt',
                    'disconnected',
                    'reconnected',
                ]),
            ],
        ]);

        $result = $this->quizService->recordMonitoringEvent($attempt, (string) $validated['event_type']);

        return response()->json(array_merge($result, [
            'event_type' => (string) $validated['event_type'],
            'server_time' => Carbon::now()->toIso8601String(),
        ]));
    }

    public function submit(Request $request, LmsQuizAttempt $attempt): RedirectResponse|JsonResponse
    {
        $this->assertOwnership($request, $attempt);

        $submitted = $this->quizService->submitAttempt($attempt);

        if ($request->wantsJson()) {
            return response()->json([
                'attempt_id' => $submitted->id,
                'status' => $submitted->status->value,
                'submitted_at' => $submitted->submitted_at?->toIso8601String(),
            ]);
        }

        return redirect()
            ->route('student.learning.quizzes.take', $submitted)
            ->with('status', 'Quiz submitted successfully.');
    }

    private function assertOwnership(Request $request, LmsQuizAttempt $attempt): Student
    {
        /** @var User $user */
        $user = $request->user();
        $student = Student::query()->where('user_id', $user->id)->first();
        abort_if($student === null || $attempt->student_id !== $student->id, 403, 'You do not have access to this quiz attempt.');

        return $student;
    }
}
