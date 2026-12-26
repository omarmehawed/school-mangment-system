<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Enums\QuizAttemptStatus;
use App\Modules\Learning\Enums\QuizStatus;
use App\Modules\Learning\Enums\WarningAction;
use App\Modules\Learning\Models\LmsQuiz;
use App\Modules\Learning\Models\LmsQuizAnswer;
use App\Modules\Learning\Models\LmsQuizAttempt;
use App\Modules\Learning\Models\LmsQuizQuestion;
use App\Modules\Learning\Models\LmsQuizTemplate;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\QuestionOption;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Random\Engine\Mt19937;
use Random\Randomizer;

final class LmsQuizService
{
    public const int AUTOSAVE_GRACE_SECONDS = 30;

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $targetClassIds
     */
    public function createQuiz(array $data, array $targetClassIds, User $actor): LmsQuiz
    {
        return DB::transaction(static function () use ($data, $targetClassIds, $actor): LmsQuiz {
            $quiz = LmsQuiz::query()->create([
                'title' => (string) $data['title'],
                'description' => isset($data['description']) ? (string) $data['description'] : null,
                'subject_id' => (int) $data['subject_id'],
                'academic_year_id' => (int) $data['academic_year_id'],
                'branch_id' => (int) $data['branch_id'],
                'created_by' => $actor->id,
                'max_score' => number_format((float) ($data['max_score'] ?? 10.0), 2, '.', ''),
                'pass_mark' => number_format((float) ($data['pass_mark'] ?? 5.0), 2, '.', ''),
                'duration_minutes' => max(1, (int) ($data['duration_minutes'] ?? 30)),
                'available_from' => ! empty($data['available_from']) ? Carbon::parse((string) $data['available_from']) : null,
                'available_until' => ! empty($data['available_until']) ? Carbon::parse((string) $data['available_until']) : null,
                'max_attempts' => max(1, min(10, (int) ($data['max_attempts'] ?? 1))),
                'status' => QuizStatus::Draft,
                'shuffle_questions' => (bool) ($data['shuffle_questions'] ?? false),
                'shuffle_options' => (bool) ($data['shuffle_options'] ?? false),
                'fullscreen_required' => (bool) ($data['fullscreen_required'] ?? false),
                'copy_paste_restricted' => (bool) ($data['copy_paste_restricted'] ?? false),
                'warnings_enabled' => (bool) ($data['warnings_enabled'] ?? false),
                'max_warnings' => max(0, min(3, (int) ($data['max_warnings'] ?? 0))),
                'warning_action' => WarningAction::tryFrom((string) ($data['warning_action'] ?? 'flag_only')) ?? WarningAction::FlagOnly,
                'manual_review_flag' => (bool) ($data['manual_review_flag'] ?? false),
            ]);

            if ($targetClassIds !== []) {
                $quiz->targetClasses()->sync(array_values(array_unique($targetClassIds)));
            }

            return $quiz->fresh(['targetClasses', 'subject', 'branch', 'academicYear']) ?? $quiz;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>|null  $targetClassIds
     */
    public function updateQuiz(LmsQuiz $quiz, array $data, ?array $targetClassIds = null): LmsQuiz
    {
        return DB::transaction(static function () use ($quiz, $data, $targetClassIds): LmsQuiz {
            $update = [];

            foreach (['title', 'description'] as $strField) {
                if (array_key_exists($strField, $data)) {
                    $update[$strField] = $data[$strField] !== null ? (string) $data[$strField] : null;
                }
            }

            foreach (['subject_id', 'academic_year_id', 'branch_id', 'duration_minutes', 'max_attempts', 'max_warnings'] as $intField) {
                if (array_key_exists($intField, $data) && $data[$intField] !== null) {
                    $val = (int) $data[$intField];
                    if ($intField === 'max_warnings') {
                        $val = max(0, min(3, $val));
                    } elseif ($intField === 'max_attempts') {
                        $val = max(1, min(10, $val));
                    } elseif ($intField === 'duration_minutes') {
                        $val = max(1, $val);
                    }
                    $update[$intField] = $val;
                }
            }

            if (array_key_exists('max_score', $data) && $data['max_score'] !== null) {
                $update['max_score'] = number_format((float) $data['max_score'], 2, '.', '');
            }
            if (array_key_exists('pass_mark', $data) && $data['pass_mark'] !== null) {
                $update['pass_mark'] = number_format((float) $data['pass_mark'], 2, '.', '');
            }
            if (array_key_exists('available_from', $data)) {
                $update['available_from'] = ! empty($data['available_from']) ? Carbon::parse((string) $data['available_from']) : null;
            }
            if (array_key_exists('available_until', $data)) {
                $update['available_until'] = ! empty($data['available_until']) ? Carbon::parse((string) $data['available_until']) : null;
            }

            foreach ([
                'shuffle_questions',
                'shuffle_options',
                'fullscreen_required',
                'copy_paste_restricted',
                'warnings_enabled',
                'manual_review_flag',
            ] as $boolField) {
                if (array_key_exists($boolField, $data)) {
                    $update[$boolField] = (bool) $data[$boolField];
                }
            }

            if (array_key_exists('warning_action', $data) && $data['warning_action'] !== null) {
                $update['warning_action'] = WarningAction::from((string) $data['warning_action']);
            }

            if ($update !== []) {
                $quiz->update($update);
            }

            if ($targetClassIds !== null) {
                $quiz->targetClasses()->sync(array_values(array_unique($targetClassIds)));
            }

            return $quiz->fresh(['targetClasses', 'subject', 'branch', 'academicYear']) ?? $quiz;
        });
    }

    /**
     * Attaches or updates questions from the shared Phase 12A `questions` bank in the given order.
     *
     * @param  list<array{question_id: int, points?: float|int|null, display_order?: int|null}>  $items
     */
    public function syncQuestions(LmsQuiz $quiz, array $items): LmsQuiz
    {
        return DB::transaction(static function () use ($quiz, $items): LmsQuiz {
            $questionIds = array_values(array_unique(array_map(
                static fn (array $item): int => (int) $item['question_id'],
                $items,
            )));

            $questionsById = Question::query()
                ->whereIn('id', $questionIds)
                ->get()
                ->keyBy('id');

            LmsQuizQuestion::query()
                ->where('lms_quiz_id', $quiz->id)
                ->whereNotIn('question_id', $questionIds)
                ->delete();

            $hasWritten = false;
            $totalPoints = 0.0;

            foreach ($items as $idx => $item) {
                $qId = (int) $item['question_id'];
                /** @var Question|null $question */
                $question = $questionsById->get($qId);
                if ($question === null) {
                    continue;
                }

                $points = isset($item['points']) && (float) $item['points'] > 0
                    ? (float) $item['points']
                    : max(0.5, (float) $question->default_points);
                $order = isset($item['display_order']) && (int) $item['display_order'] > 0
                    ? (int) $item['display_order']
                    : ($idx + 1);

                $totalPoints += $points;

                if ($question->type === QuestionType::Essay
                    || ($question->type === QuestionType::ShortAnswer && ($question->exact_match_answer === null || trim($question->exact_match_answer) === ''))) {
                    $hasWritten = true;
                }

                LmsQuizQuestion::query()->updateOrCreate(
                    [
                        'lms_quiz_id' => $quiz->id,
                        'question_id' => $qId,
                    ],
                    [
                        'display_order' => $order,
                        'points' => number_format($points, 2, '.', ''),
                    ],
                );
            }

            $quiz->manual_review_flag = $hasWritten;
            if ($totalPoints > 0) {
                $quiz->max_score = number_format($totalPoints, 2, '.', '');
                if ((float) $quiz->pass_mark > $totalPoints) {
                    $quiz->pass_mark = number_format(round($totalPoints * 0.5, 2), 2, '.', '');
                }
            }
            $quiz->save();

            return $quiz->fresh(['quizQuestions.question.options']) ?? $quiz;
        });
    }

    /**
     * Reorders existing quiz questions by ordered list of question IDs.
     *
     * @param  list<int>  $orderedQuestionIds
     */
    public function reorderQuestions(LmsQuiz $quiz, array $orderedQuestionIds): void
    {
        DB::transaction(static function () use ($quiz, $orderedQuestionIds): void {
            foreach ($orderedQuestionIds as $index => $questionId) {
                LmsQuizQuestion::query()
                    ->where('lms_quiz_id', $quiz->id)
                    ->where('question_id', $questionId)
                    ->update(['display_order' => $index + 1]);
            }
        });
    }

    public function publishQuiz(LmsQuiz $quiz): LmsQuiz
    {
        $questionCount = $quiz->quizQuestions()->count();
        if ($questionCount === 0) {
            throw ValidationException::withMessages([
                'questions' => 'Cannot publish a quiz without at least one question.',
            ]);
        }

        $quiz->status = QuizStatus::Published;
        $quiz->save();

        return $quiz->refresh();
    }

    public function closeQuiz(LmsQuiz $quiz): LmsQuiz
    {
        $quiz->status = QuizStatus::Closed;
        $quiz->save();

        return $quiz->refresh();
    }

    public function archiveQuiz(LmsQuiz $quiz): LmsQuiz
    {
        $quiz->status = QuizStatus::Archived;
        $quiz->save();

        return $quiz->refresh();
    }

    /**
     * Checks student eligibility for an LMS Quiz.
     *
     * @return array{eligible: bool, reason: string|null, attempts_used: int, attempts_remaining: int, active_attempt_id: int|null}
     */
    public function checkStudentEligibility(LmsQuiz $quiz, Student $student): array
    {
        $now = Carbon::now();

        $activeAttempt = LmsQuizAttempt::query()
            ->where('lms_quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->where('status', QuizAttemptStatus::InProgress->value)
            ->orderByDesc('attempt_number')
            ->first();

        $usedCount = LmsQuizAttempt::query()
            ->where('lms_quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->count();

        $maxAttempts = max(1, $quiz->max_attempts);
        $remaining = max(0, $maxAttempts - $usedCount);

        if ($quiz->status !== QuizStatus::Published && $activeAttempt === null) {
            return [
                'eligible' => false,
                'reason' => 'quiz_not_published',
                'attempts_used' => $usedCount,
                'attempts_remaining' => $remaining,
                'active_attempt_id' => null,
            ];
        }

        if ($quiz->available_from !== null && $now->lt($quiz->available_from)) {
            return [
                'eligible' => false,
                'reason' => 'not_yet_available',
                'attempts_used' => $usedCount,
                'attempts_remaining' => $remaining,
                'active_attempt_id' => $activeAttempt?->id,
            ];
        }

        if ($quiz->available_until !== null && $now->gt($quiz->available_until) && $activeAttempt === null) {
            return [
                'eligible' => false,
                'reason' => 'availability_ended',
                'attempts_used' => $usedCount,
                'attempts_remaining' => $remaining,
                'active_attempt_id' => null,
            ];
        }

        if (! $this->isStudentTargeted($quiz, $student)) {
            return [
                'eligible' => false,
                'reason' => 'not_enrolled',
                'attempts_used' => $usedCount,
                'attempts_remaining' => $remaining,
                'active_attempt_id' => $activeAttempt?->id,
            ];
        }

        if ($activeAttempt === null && $usedCount >= $maxAttempts) {
            return [
                'eligible' => false,
                'reason' => 'attempts_exhausted',
                'attempts_used' => $usedCount,
                'attempts_remaining' => 0,
                'active_attempt_id' => null,
            ];
        }

        return [
            'eligible' => true,
            'reason' => null,
            'attempts_used' => $usedCount,
            'attempts_remaining' => $remaining,
            'active_attempt_id' => $activeAttempt?->id,
        ];
    }

    public function startOrResumeAttempt(LmsQuiz $quiz, Student $student): LmsQuizAttempt
    {
        return DB::transaction(function () use ($quiz, $student): LmsQuizAttempt {
            /** @var LmsQuizAttempt|null $existing */
            $existing = LmsQuizAttempt::query()
                ->where('lms_quiz_id', $quiz->id)
                ->where('student_id', $student->id)
                ->where('status', QuizAttemptStatus::InProgress->value)
                ->lockForUpdate()
                ->orderByDesc('attempt_number')
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $eligibility = $this->checkStudentEligibility($quiz, $student);
            if (! $eligibility['eligible']) {
                throw ValidationException::withMessages([
                    'quiz' => 'You are not eligible to start this quiz ('.($eligibility['reason'] ?? 'unavailable').').',
                ]);
            }

            $now = Carbon::now();
            $deadline = $now->copy()->addMinutes(max(1, $quiz->duration_minutes));
            if ($quiz->available_until !== null && $deadline->gt($quiz->available_until)) {
                $deadline = $quiz->available_until->copy();
            }

            $maxAttemptNumber = (int) LmsQuizAttempt::query()
                ->where('lms_quiz_id', $quiz->id)
                ->where('student_id', $student->id)
                ->max('attempt_number');

            return LmsQuizAttempt::query()->create([
                'lms_quiz_id' => $quiz->id,
                'student_id' => $student->id,
                'attempt_number' => $maxAttemptNumber + 1,
                'status' => QuizAttemptStatus::InProgress,
                'started_at' => $now,
                'deadline_at' => $deadline,
                'last_sequence_number' => 0,
                'random_seed' => random_int(1, 2147483647),
                'warning_count' => 0,
                'flagged_for_review' => false,
            ]);
        });
    }

    /**
     * Builds the student-safe quiz paper (strips `is_correct`, `exact_match_answer`, `explanation`).
     *
     * @return list<array<string, mixed>>
     */
    public function buildStudentQuestionsForAttempt(LmsQuizAttempt $attempt): array
    {
        $quiz = $attempt->quiz()->with(['quizQuestions.question.options'])->firstOrFail();
        $randomizer = new Randomizer(new Mt19937(max(1, $attempt->random_seed)));

        $quizQuestions = $quiz->quizQuestions->all();
        if ($quiz->shuffle_questions && count($quizQuestions) > 1) {
            $quizQuestions = $randomizer->shuffleArray($quizQuestions);
        }

        $items = [];
        foreach (array_values($quizQuestions) as $idx => $qq) {
            $question = $qq->question;
            if ($question === null) {
                continue;
            }

            $options = $question->options->all();
            if ($quiz->shuffle_options && count($options) > 1) {
                $options = $randomizer->shuffleArray($options);
            }

            $sanitizedOptions = [];
            foreach (array_values($options) as $oIdx => $opt) {
                $sanitizedOptions[] = [
                    'id' => $opt->id,
                    'text' => $opt->text,
                    'display_order' => $oIdx + 1,
                ];
            }

            $items[] = [
                'order' => $idx + 1,
                'question_id' => $question->id,
                'type' => $question->type->value,
                'difficulty' => $question->difficulty->value,
                'text' => $question->text,
                'points' => (float) $qq->points,
                'options' => $sanitizedOptions,
            ];
        }

        return $items;
    }

    /**
     * Monotonic sequence-protected autosave for a quiz answer.
     *
     * @return array{accepted: bool, current_sequence: int, server_remaining_seconds: int, saved_at: string}
     */
    public function saveAnswer(
        LmsQuizAttempt $attempt,
        int $questionId,
        ?int $selectedOptionId,
        ?string $textAnswer,
        mixed $answerPayload,
        int $sequenceNumber,
    ): array {
        $now = Carbon::now();
        $graceDeadline = $attempt->deadline_at?->copy()->addSeconds(self::AUTOSAVE_GRACE_SECONDS);

        if ($attempt->status !== QuizAttemptStatus::InProgress || ($graceDeadline !== null && $now->gt($graceDeadline))) {
            throw ValidationException::withMessages([
                'deadline_exceeded' => 'The quiz attempt deadline has passed or the attempt is no longer in progress.',
            ]);
        }

        $belongs = LmsQuizQuestion::query()
            ->where('lms_quiz_id', $attempt->lms_quiz_id)
            ->where('question_id', $questionId)
            ->exists();

        if (! $belongs) {
            throw ValidationException::withMessages([
                'question_id' => 'This question does not belong to the quiz.',
            ]);
        }

        $normalizedPayload = match (true) {
            is_array($answerPayload) => $answerPayload,
            $answerPayload === null => null,
            default => ['value' => $answerPayload],
        };

        $encodedPayload = $normalizedPayload !== null
            ? json_encode($normalizedPayload, JSON_THROW_ON_ERROR)
            : null;

        return DB::transaction(static function () use (
            $attempt,
            $questionId,
            $selectedOptionId,
            $textAnswer,
            $encodedPayload,
            $sequenceNumber,
            $now,
        ): array {
            $updated = DB::table('lms_quiz_answers')
                ->where('lms_quiz_attempt_id', $attempt->id)
                ->where('question_id', $questionId)
                ->where('sequence_number', '<', $sequenceNumber)
                ->update([
                    'selected_option_id' => $selectedOptionId,
                    'text_answer' => $textAnswer,
                    'answer_payload' => $encodedPayload,
                    'sequence_number' => $sequenceNumber,
                    'saved_at' => $now,
                    'updated_at' => $now,
                ]);

            $accepted = $updated > 0;

            if (! $accepted) {
                $inserted = DB::table('lms_quiz_answers')->insertOrIgnore([
                    'lms_quiz_attempt_id' => $attempt->id,
                    'question_id' => $questionId,
                    'selected_option_id' => $selectedOptionId,
                    'text_answer' => $textAnswer,
                    'answer_payload' => $encodedPayload,
                    'sequence_number' => $sequenceNumber,
                    'saved_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if ($inserted > 0) {
                    $accepted = true;
                } else {
                    $retried = DB::table('lms_quiz_answers')
                        ->where('lms_quiz_attempt_id', $attempt->id)
                        ->where('question_id', $questionId)
                        ->where('sequence_number', '<', $sequenceNumber)
                        ->update([
                            'selected_option_id' => $selectedOptionId,
                            'text_answer' => $textAnswer,
                            'answer_payload' => $encodedPayload,
                            'sequence_number' => $sequenceNumber,
                            'saved_at' => $now,
                            'updated_at' => $now,
                        ]);

                    $accepted = $retried > 0;
                }
            }

            DB::table('lms_quiz_attempts')
                ->where('id', $attempt->id)
                ->where('last_sequence_number', '<', $sequenceNumber)
                ->update([
                    'last_sequence_number' => $sequenceNumber,
                    'updated_at' => $now,
                ]);

            /** @var LmsQuizAnswer|null $current */
            $current = LmsQuizAnswer::query()
                ->where('lms_quiz_attempt_id', $attempt->id)
                ->where('question_id', $questionId)
                ->first();

            $remainingSeconds = $attempt->deadline_at !== null
                ? max(0, (int) $now->diffInSeconds($attempt->deadline_at, false))
                : 0;

            return [
                'accepted' => $accepted,
                'current_sequence' => $current !== null ? $current->sequence_number : $sequenceNumber,
                'server_remaining_seconds' => $remainingSeconds,
                'saved_at' => ($current !== null && $current->saved_at !== null ? $current->saved_at : $now)->toIso8601String(),
            ];
        }, 5);
    }

    /**
     * Submits a student attempt idempotently, auto-grading objective types (`mcq`, `true_false`, `fill_in_blank`,
     * and exact-match `short_answer`) and flagging written answers for teacher manual review.
     */
    public function submitAttempt(LmsQuizAttempt $attempt, bool $autoSubmitted = false): LmsQuizAttempt
    {
        if (in_array($attempt->status, [
            QuizAttemptStatus::Submitted,
            QuizAttemptStatus::AutoSubmitted,
            QuizAttemptStatus::Graded,
            QuizAttemptStatus::Published,
        ], true)) {
            return $attempt;
        }

        return DB::transaction(static function () use ($attempt, $autoSubmitted): LmsQuizAttempt {
            /** @var LmsQuizAttempt $locked */
            $locked = LmsQuizAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, [
                QuizAttemptStatus::Submitted,
                QuizAttemptStatus::AutoSubmitted,
                QuizAttemptStatus::Graded,
                QuizAttemptStatus::Published,
            ], true)) {
                return $locked;
            }

            $quiz = $locked->quiz()->with(['quizQuestions.question.options'])->firstOrFail();
            $answersByQuestion = $locked->answers()->get()->keyBy('question_id');

            $autoScore = 0.0;
            $hasManualQuestion = false;
            $now = Carbon::now();

            foreach ($quiz->quizQuestions as $qq) {
                $question = $qq->question;
                if ($question === null) {
                    continue;
                }

                $points = (float) $qq->points;
                /** @var LmsQuizAnswer|null $answer */
                $answer = $answersByQuestion->get($question->id);

                if (in_array($question->type, [QuestionType::Mcq, QuestionType::TrueFalse], true)) {
                    $correctOptionIds = $question->options
                        ->where('is_correct', true)
                        ->pluck('id')
                        ->map(static fn ($id): int => (int) $id)
                        ->all();

                    $selectedId = $answer?->selected_option_id;
                    if ($selectedId === null && is_array($answer?->answer_payload) && isset($answer->answer_payload['selected_option_id'])) {
                        $selectedId = (int) $answer->answer_payload['selected_option_id'];
                    }

                    $isCorrect = $selectedId !== null && in_array($selectedId, $correctOptionIds, true);
                    $earned = $isCorrect ? $points : 0.0;
                    $autoScore += $earned;

                    if ($answer !== null) {
                        $answer->update([
                            'selected_option_id' => $selectedId,
                            'is_correct' => $isCorrect,
                            'earned_points' => number_format($earned, 2, '.', ''),
                            'graded_at' => $now,
                        ]);
                    }
                } elseif ($question->type === QuestionType::FillInBlank
                    || ($question->type === QuestionType::ShortAnswer && $question->exact_match_answer !== null && trim($question->exact_match_answer) !== '')) {
                    $expected = mb_strtolower(trim((string) $question->exact_match_answer));
                    $rawText = $answer?->text_answer;
                    if ($rawText === null && is_array($answer?->answer_payload) && isset($answer->answer_payload['text'])) {
                        $rawText = (string) $answer->answer_payload['text'];
                    }
                    $studentText = mb_strtolower(trim((string) ($rawText ?? '')));
                    $isCorrect = $expected !== '' && $studentText !== '' && $studentText === $expected;
                    $earned = $isCorrect ? $points : 0.0;
                    $autoScore += $earned;

                    if ($answer !== null) {
                        $answer->update([
                            'text_answer' => $rawText,
                            'is_correct' => $isCorrect,
                            'earned_points' => number_format($earned, 2, '.', ''),
                            'graded_at' => $now,
                        ]);
                    }
                } else {
                    // Written short_answer (without exact_match) or essay requires manual teacher grading
                    $hasManualQuestion = true;
                }
            }

            $locked->submitted_at = $now;
            $locked->auto_score = number_format($autoScore, 2, '.', '');
            $locked->pending_sync_at = null;

            if (! $hasManualQuestion && ! $quiz->manual_review_flag) {
                $locked->earned_score = $locked->auto_score;
                $locked->status = QuizAttemptStatus::Graded;
                $locked->graded_at = $now;
            } else {
                $locked->status = $autoSubmitted
                    ? QuizAttemptStatus::AutoSubmitted
                    : QuizAttemptStatus::Submitted;
            }

            $locked->save();

            return $locked->refresh();
        });
    }

    /**
     * Records a browser monitoring event on a quiz attempt (never treats disconnect/offline as cheating).
     *
     * @return array{warning_count: int, max_warnings: int, flagged_for_review: bool, auto_submitted: bool, status: string}
     */
    public function recordMonitoringEvent(LmsQuizAttempt $attempt, string $eventType): array
    {
        $quiz = $attempt->quiz()->firstOrFail();

        $violationEvents = [
            'fullscreen_exit',
            'visibility_change',
            'tab_switch',
            'page_blur',
            'copy_attempt',
            'paste_attempt',
            'external_link_attempt',
        ];

        $autoSubmitted = false;

        if ($attempt->status === QuizAttemptStatus::InProgress
            && in_array($eventType, $violationEvents, true)
            && $quiz->warnings_enabled) {
            $attempt->warning_count = min(255, $attempt->warning_count + 1);
            $threshold = max(1, $quiz->max_warnings);

            if ($quiz->warning_action === WarningAction::FlagOnly) {
                $attempt->flagged_for_review = true;
            } elseif ($quiz->warning_action === WarningAction::Warn && $attempt->warning_count >= $threshold) {
                $attempt->flagged_for_review = true;
            } elseif ($quiz->warning_action === WarningAction::AutoSubmit && $quiz->max_warnings > 0 && $attempt->warning_count >= $threshold) {
                $attempt->flagged_for_review = true;
                $attempt->save();
                $attempt = $this->submitAttempt($attempt, true);
                $autoSubmitted = true;
            }

            if (! $autoSubmitted) {
                $attempt->save();
            }
        }

        return [
            'warning_count' => $attempt->warning_count,
            'max_warnings' => $quiz->max_warnings,
            'flagged_for_review' => $attempt->flagged_for_review,
            'auto_submitted' => $autoSubmitted,
            'status' => $attempt->status->value,
        ];
    }

    /**
     * Teacher manual grading for written questions (`short_answer` / `essay`) + overall feedback & optional publication.
     *
     * @param  list<array{question_id: int, earned_points: float|int, teacher_feedback?: string|null}>  $grades
     */
    public function gradeAttempt(
        LmsQuizAttempt $attempt,
        array $grades,
        ?string $teacherFeedback,
        bool $publish,
        User $actor,
    ): LmsQuizAttempt {
        return DB::transaction(static function () use ($attempt, $grades, $teacherFeedback, $publish, $actor): LmsQuizAttempt {
            $quiz = $attempt->quiz()->with('quizQuestions')->firstOrFail();
            $pointsMap = $quiz->quizQuestions->pluck('points', 'question_id');
            $now = Carbon::now();

            foreach ($grades as $item) {
                $qId = (int) $item['question_id'];
                $maxPoints = (float) ($pointsMap->get($qId) ?? 0);
                $earned = (float) $item['earned_points'];

                if ($earned < 0 || ($maxPoints > 0 && $earned > $maxPoints)) {
                    throw ValidationException::withMessages([
                        'grades' => sprintf('Points for question #%d must be between 0 and %.2f.', $qId, $maxPoints),
                    ]);
                }

                LmsQuizAnswer::query()->updateOrCreate(
                    [
                        'lms_quiz_attempt_id' => $attempt->id,
                        'question_id' => $qId,
                    ],
                    [
                        'earned_points' => number_format($earned, 2, '.', ''),
                        'teacher_feedback' => isset($item['teacher_feedback']) ? (string) $item['teacher_feedback'] : null,
                        'graded_by' => $actor->id,
                        'graded_at' => $now,
                    ],
                );
            }

            $totalEarned = (float) LmsQuizAnswer::query()
                ->where('lms_quiz_attempt_id', $attempt->id)
                ->sum('earned_points');

            $attempt->earned_score = number_format($totalEarned, 2, '.', '');
            $attempt->teacher_feedback = $teacherFeedback;
            $attempt->graded_by = $actor->id;
            $attempt->graded_at = $now;
            $attempt->status = $publish ? QuizAttemptStatus::Published : QuizAttemptStatus::Graded;
            if ($publish) {
                $attempt->published_at = $now;
            }
            $attempt->save();

            return $attempt->fresh(['answers']) ?? $attempt;
        });
    }

    /**
     * Publishes all graded attempts for a quiz.
     */
    public function publishQuizGrades(LmsQuiz $quiz): int
    {
        return DB::transaction(static function () use ($quiz): int {
            $now = Carbon::now();
            $quiz->grades_published_at = $now;
            $quiz->save();

            return LmsQuizAttempt::query()
                ->where('lms_quiz_id', $quiz->id)
                ->where('status', QuizAttemptStatus::Graded->value)
                ->update([
                    'status' => QuizAttemptStatus::Published->value,
                    'published_at' => $now,
                    'updated_at' => $now,
                ]);
        });
    }

    /**
     * Saves a quiz as a reusable teacher template (strictly without student data).
     */
    public function saveAsTemplate(LmsQuiz $quiz, User $actor, ?string $title = null, bool $isShared = true): LmsQuizTemplate
    {
        $quiz->loadMissing(['quizQuestions.question.options']);

        $snapshot = [];
        foreach ($quiz->quizQuestions as $qq) {
            $q = $qq->question;
            if ($q === null) {
                continue;
            }

            $snapshot[] = [
                'order' => $qq->display_order,
                'type' => $q->type->value,
                'difficulty' => $q->difficulty->value,
                'text' => $q->text,
                'points' => (float) $qq->points,
                'exact_match_answer' => $q->exact_match_answer,
                'explanation' => $q->explanation,
                'options' => $q->options->map(static fn (QuestionOption $opt): array => [
                    'text' => $opt->text,
                    'is_correct' => $opt->is_correct,
                    'display_order' => $opt->display_order,
                ])->values()->all(),
            ];
        }

        return LmsQuizTemplate::query()->create([
            'title' => $title !== null && trim($title) !== '' ? trim($title) : $quiz->title,
            'description' => $quiz->description,
            'subject_id' => $quiz->subject_id,
            'branch_id' => $quiz->branch_id,
            'created_by' => $actor->id,
            'schema_version' => QuizTemplateExcelService::SCHEMA_VERSION,
            'config' => [
                'max_score' => (float) $quiz->max_score,
                'pass_mark' => (float) $quiz->pass_mark,
                'duration_minutes' => $quiz->duration_minutes,
                'max_attempts' => $quiz->max_attempts,
                'shuffle_questions' => $quiz->shuffle_questions,
                'shuffle_options' => $quiz->shuffle_options,
                'fullscreen_required' => $quiz->fullscreen_required,
                'copy_paste_restricted' => $quiz->copy_paste_restricted,
                'warnings_enabled' => $quiz->warnings_enabled,
                'max_warnings' => $quiz->max_warnings,
                'warning_action' => $quiz->warning_action->value,
            ],
            'questions_snapshot' => $snapshot,
            'is_shared' => $isShared,
        ]);
    }

    /**
     * Instantiates an independent unpublished (`draft`) quiz copy from a template for the receiving teacher.
     *
     * @param  list<int>  $targetClassIds
     */
    public function instantiateFromTemplate(
        LmsQuizTemplate $template,
        int $subjectId,
        int $academicYearId,
        int $branchId,
        array $targetClassIds,
        User $actor,
        ?string $customTitle = null,
    ): LmsQuiz {
        return DB::transaction(function () use ($template, $subjectId, $academicYearId, $branchId, $targetClassIds, $actor, $customTitle): LmsQuiz {
            $config = is_array($template->config) ? $template->config : [];

            $quiz = $this->createQuiz([
                'title' => $customTitle !== null && trim($customTitle) !== '' ? trim($customTitle) : $template->title,
                'description' => $template->description,
                'subject_id' => $subjectId,
                'academic_year_id' => $academicYearId,
                'branch_id' => $branchId,
                'max_score' => $config['max_score'] ?? 10.0,
                'pass_mark' => $config['pass_mark'] ?? 5.0,
                'duration_minutes' => $config['duration_minutes'] ?? 30,
                'max_attempts' => $config['max_attempts'] ?? 1,
                'shuffle_questions' => $config['shuffle_questions'] ?? false,
                'shuffle_options' => $config['shuffle_options'] ?? false,
                'fullscreen_required' => $config['fullscreen_required'] ?? false,
                'copy_paste_restricted' => $config['copy_paste_restricted'] ?? false,
                'warnings_enabled' => $config['warnings_enabled'] ?? false,
                'max_warnings' => $config['max_warnings'] ?? 0,
                'warning_action' => $config['warning_action'] ?? 'flag_only',
            ], $targetClassIds, $actor);

            $items = [];
            $snapshot = is_array($template->questions_snapshot) ? $template->questions_snapshot : [];

            foreach ($snapshot as $idx => $qData) {
                if (empty($qData['text'])) {
                    continue;
                }

                $type = QuestionType::tryFrom((string) ($qData['type'] ?? 'mcq')) ?? QuestionType::Mcq;
                $points = max(0.5, (float) ($qData['points'] ?? 1.0));

                $question = Question::query()->create([
                    'subject_id' => $subjectId,
                    'type' => $type,
                    'difficulty' => (string) ($qData['difficulty'] ?? 'medium'),
                    'text' => (string) $qData['text'],
                    'default_points' => number_format($points, 2, '.', ''),
                    'exact_match_answer' => isset($qData['exact_match_answer']) ? (string) $qData['exact_match_answer'] : null,
                    'explanation' => isset($qData['explanation']) ? (string) $qData['explanation'] : null,
                    'created_by' => $actor->id,
                    'status' => 'active',
                ]);

                if (is_array($qData['options'] ?? null)) {
                    foreach (array_values($qData['options']) as $oIdx => $opt) {
                        if (! is_array($opt) || ! isset($opt['text'])) {
                            continue;
                        }
                        QuestionOption::query()->create([
                            'question_id' => $question->id,
                            'text' => (string) $opt['text'],
                            'is_correct' => (bool) ($opt['is_correct'] ?? false),
                            'display_order' => (int) ($opt['display_order'] ?? ($oIdx + 1)),
                        ]);
                    }
                }

                $items[] = [
                    'question_id' => $question->id,
                    'points' => $points,
                    'display_order' => (int) ($qData['order'] ?? ($idx + 1)),
                ];
            }

            if ($items !== []) {
                $quiz = $this->syncQuestions($quiz, $items);
            }

            return $quiz;
        });
    }

    public function isStudentTargeted(LmsQuiz $quiz, Student $student): bool
    {
        $targetClassIds = $quiz->targetClasses()
            ->pluck('school_classes.id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $enrollments = StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $quiz->academic_year_id)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->get(['school_class_id', 'branch_id']);

        foreach ($enrollments as $enrollment) {
            if ($targetClassIds !== []) {
                if ($enrollment->school_class_id !== null && in_array((int) $enrollment->school_class_id, $targetClassIds, true)) {
                    return true;
                }
            } elseif ((int) $enrollment->branch_id === (int) $quiz->branch_id) {
                return true;
            }
        }

        return false;
    }
}
