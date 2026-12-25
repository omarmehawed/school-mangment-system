<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use App\Models\User;
use App\Modules\Examinations\Enums\AttemptLifecycleStatus;
use App\Modules\Examinations\Enums\ExamQuestionScoreStatus;
use App\Modules\Examinations\Enums\ExamScoreStatus;
use App\Modules\Examinations\Enums\ExamScoringRule;
use App\Modules\Examinations\Enums\GradingLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamAttempt;
use App\Modules\Examinations\Models\ExamGradingLog;
use App\Modules\Examinations\Models\ExamPaperVersion;
use App\Modules\Examinations\Models\ExamQuestionScore;
use App\Modules\Examinations\Models\ExamScore;
use App\Modules\Examinations\StateMachines\AttemptLifecycleMachine;
use App\Modules\Examinations\StateMachines\GradingLifecycleMachine;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Models\Question;
use App\Modules\Students\Models\Student;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Handles objective auto-grading (MCQ, TrueFalse, Matching, FillInBlank, Numerical),
 * manual grading (by-question & by-student), anonymous grading codes,
 * attempt scoring rules (`best|latest|first|average`), and offline CSV/XLSX score entry & import.
 */
final class ExamGradingService
{
    public function __construct(
        private readonly GradingLifecycleMachine $gradingMachine,
        private readonly ExamSpreadsheetReader $spreadsheetReader,
        private readonly AttemptLifecycleMachine $attemptMachine = new AttemptLifecycleMachine,
    ) {}

    /**
     * Idempotently auto-grades objective answers for a submitted/auto-submitted online ExamAttempt
     * against the approved frozen paper snapshot, writes normalized ExamQuestionScore rows,
     * updates ExamScore + append-only ExamGradingLog, and applies attempts_allowed + scoring_rule
     * (best|latest|first|average) across all completed non-invalidated attempts for this student.
     */
    public function gradeOnlineAttempt(ExamAttempt $attempt, ?User $actor = null): ExamScore
    {
        $exam = $attempt->exam()->firstOrFail();
        $frozenItems = $this->frozenQuestionsMap($exam);

        return DB::transaction(function () use ($exam, $attempt, $actor, $frozenItems): ExamScore {
            $this->ensureGradingStarted($exam, $actor);

            $score = ExamScore::query()->firstOrCreate(
                ['exam_id' => $exam->id, 'student_id' => $attempt->student_id],
                ['status' => ExamScoreStatus::Draft],
            );

            $completedAttempts = ExamAttempt::query()
                ->with('answers')
                ->where('exam_id', $exam->id)
                ->where('student_id', $attempt->student_id)
                ->whereIn('status', [
                    AttemptLifecycleStatus::Submitted->value,
                    AttemptLifecycleStatus::AutoSubmitted->value,
                    AttemptLifecycleStatus::Graded->value,
                ])
                ->orderBy('attempt_number')
                ->get();

            if ($completedAttempts->isEmpty()) {
                return $score->refresh();
            }

            $hasSubjectiveQuestions = false;
            /** @var array<int, array<string, mixed>> $objectiveDefs */
            $objectiveDefs = [];

            foreach ($frozenItems as $qId => $qDef) {
                $type = QuestionType::tryFrom((string) ($qDef['type'] ?? ''));
                if ($type !== null && $this->isObjectiveType($type)) {
                    $objectiveDefs[$qId] = $qDef;
                } else {
                    $hasSubjectiveQuestions = true;
                }
            }

            /** @var list<array{attempt: ExamAttempt, total: float, question_awards: array<int, array{awarded: float, max_points: float}>}> $evaluatedAttempts */
            $evaluatedAttempts = [];

            foreach ($completedAttempts as $compAttempt) {
                $answersByQuestion = $compAttempt->answers->keyBy('question_id');
                $defs = $objectiveDefs;

                // Fallback to live question definitions if exam has no approved frozen snapshot
                if ($defs === []) {
                    foreach ($compAttempt->answers as $ans) {
                        $liveDef = $this->liveQuestionDef($ans->question_id);
                        if ($liveDef === null) {
                            continue;
                        }
                        $type = QuestionType::tryFrom((string) $liveDef['type']);
                        if ($type !== null && $this->isObjectiveType($type)) {
                            $defs[$ans->question_id] = $liveDef;
                        } else {
                            $hasSubjectiveQuestions = true;
                        }
                    }
                }

                $attemptTotal = 0.0;
                $questionAwards = [];

                foreach ($defs as $qId => $qDef) {
                    $type = QuestionType::from((string) $qDef['type']);
                    $maxPoints = (float) ($qDef['points'] ?? 0);
                    $ansModel = $answersByQuestion->get($qId);
                    $submitted = $ansModel !== null
                        ? $this->extractOnlineAnswerValue($ansModel->answer_payload)
                        : null;

                    $awarded = $submitted !== null
                        ? $this->evaluateObjectiveQuestion($type, $qDef, $submitted, $maxPoints)
                        : 0.0;

                    $attemptTotal += $awarded;
                    $questionAwards[$qId] = [
                        'awarded' => round($awarded, 2),
                        'max_points' => round($maxPoints, 2),
                    ];
                }

                $evaluatedAttempts[] = [
                    'attempt' => $compAttempt,
                    'total' => round($attemptTotal, 2),
                    'question_awards' => $questionAwards,
                ];
            }

            // Apply scoring_rule across completed attempts
            $selected = $evaluatedAttempts[count($evaluatedAttempts) - 1];
            $computedObjectiveRaw = $selected['total'];

            if (count($evaluatedAttempts) > 1) {
                $totals = array_map(static fn (array $e): float => $e['total'], $evaluatedAttempts);

                switch ($exam->scoring_rule) {
                    case ExamScoringRule::Best:
                        $best = $evaluatedAttempts[0];
                        foreach ($evaluatedAttempts as $entry) {
                            if ($entry['total'] >= $best['total']) {
                                $best = $entry;
                            }
                        }
                        $selected = $best;
                        $computedObjectiveRaw = $best['total'];
                        break;

                    case ExamScoringRule::First:
                        $selected = $evaluatedAttempts[0];
                        $computedObjectiveRaw = $selected['total'];
                        break;

                    case ExamScoringRule::Latest:
                        $selected = $evaluatedAttempts[count($evaluatedAttempts) - 1];
                        $computedObjectiveRaw = $selected['total'];
                        break;

                    case ExamScoringRule::Average:
                        $selected = $evaluatedAttempts[count($evaluatedAttempts) - 1];
                        $computedObjectiveRaw = round(array_sum($totals) / count($totals), 2);
                        break;
                }
            }

            // Upsert objective ExamQuestionScore rows for the selected attempt
            foreach ($selected['question_awards'] as $qId => $awardInfo) {
                $existingQs = ExamQuestionScore::query()
                    ->where('exam_score_id', $score->id)
                    ->where('question_id', $qId)
                    ->first();

                if ($existingQs !== null && $existingQs->status === ExamQuestionScoreStatus::Cancelled) {
                    continue;
                }

                $oldPoints = $existingQs?->points_awarded;
                $newPointsStr = number_format($awardInfo['awarded'], 2, '.', '');

                ExamQuestionScore::query()->updateOrCreate(
                    [
                        'exam_score_id' => $score->id,
                        'question_id' => $qId,
                    ],
                    [
                        'points_awarded' => $newPointsStr,
                        'max_points' => number_format($awardInfo['max_points'], 2, '.', ''),
                        'status' => ExamQuestionScoreStatus::Graded,
                        'grader_id' => $actor?->id,
                        'note' => sprintf('Auto-graded online attempt #%d', $selected['attempt']->attempt_number),
                    ],
                );

                if ($oldPoints !== $newPointsStr) {
                    ExamGradingLog::query()->create([
                        'exam_score_id' => $score->id,
                        'question_id' => $qId,
                        'actor_id' => $actor?->id,
                        'action' => 'auto_graded',
                        'old_score' => $oldPoints,
                        'new_score' => $newPointsStr,
                        'reason' => sprintf('Online attempt #%d auto-graded', $selected['attempt']->attempt_number),
                    ]);
                }
            }

            // Include any already-graded subjective question scores in the final raw total
            $subjectiveRawSum = 0.0;
            if ($hasSubjectiveQuestions) {
                $objectiveIds = array_keys($selected['question_awards']);
                $subjectiveScores = ExamQuestionScore::query()
                    ->where('exam_score_id', $score->id)
                    ->where('status', '!=', ExamQuestionScoreStatus::Cancelled->value)
                    ->when($objectiveIds !== [], static fn ($q) => $q->whereNotIn('question_id', $objectiveIds))
                    ->get();

                foreach ($subjectiveScores as $subScore) {
                    $subjectiveRawSum += (float) ($subScore->points_awarded ?? 0);
                }
            }

            $finalRaw = round($computedObjectiveRaw + $subjectiveRawSum, 2);
            $denominator = $this->effectiveRawDenominator($exam);
            $normalized = $this->normalizeScore($exam, $finalRaw, $denominator);

            $oldRaw = $score->raw_score;
            $newRawStr = number_format($finalRaw, 2, '.', '');
            $newNormStr = number_format($normalized, 2, '.', '');

            $score->exam_attempt_id = $selected['attempt']->id;
            $score->raw_score = $newRawStr;
            $score->normalized_score = $newNormStr;
            if ($actor !== null) {
                $score->grader_id = $actor->id;
            }
            if (! $hasSubjectiveQuestions && $score->status === ExamScoreStatus::Draft) {
                $score->status = ExamScoreStatus::Graded;
            }
            $score->graded_at = Carbon::now();
            $score->save();

            // Record idempotent attempt-level grading audit log
            $attemptLogReason = sprintf(
                'Online attempt #%d auto-graded (rule: %s, attempts: %d)',
                $attempt->attempt_number,
                $exam->scoring_rule->value,
                count($evaluatedAttempts),
            );
            $alreadyLogged = ExamGradingLog::query()
                ->where('exam_score_id', $score->id)
                ->whereNull('question_id')
                ->where('action', 'online_attempt_auto_graded')
                ->where('new_score', $newRawStr)
                ->where('reason', $attemptLogReason)
                ->exists();

            if (! $alreadyLogged) {
                ExamGradingLog::query()->create([
                    'exam_score_id' => $score->id,
                    'question_id' => null,
                    'actor_id' => $actor?->id,
                    'action' => 'online_attempt_auto_graded',
                    'old_score' => $oldRaw,
                    'new_score' => $newRawStr,
                    'reason' => $attemptLogReason,
                ]);
            }

            if (! $hasSubjectiveQuestions && in_array($attempt->status, [
                AttemptLifecycleStatus::Submitted,
                AttemptLifecycleStatus::AutoSubmitted,
            ], true)) {
                $this->attemptMachine->transition(
                    attempt: $attempt,
                    to: AttemptLifecycleStatus::Graded,
                    actor: $actor,
                    reason: 'All objective questions auto-graded.',
                );
            }

            return $score->refresh();
        });
    }

    /**
     * Extracts the student's answer value from stored exam_attempt_answers.answer_payload JSON.
     *
     * @param  array<string, mixed>|null  $payload
     */
    private function extractOnlineAnswerValue(?array $payload): mixed
    {
        if ($payload === null) {
            return null;
        }

        if (array_key_exists('selected_option_ids', $payload)) {
            return $payload['selected_option_ids'];
        }

        if (array_key_exists('selected_option_id', $payload)) {
            return $payload['selected_option_id'];
        }

        if (array_key_exists('pairs', $payload)) {
            return $payload['pairs'];
        }

        if (array_key_exists('text', $payload)) {
            return $payload['text'];
        }

        if (array_key_exists('value', $payload)) {
            return $payload['value'];
        }

        return $payload;
    }

    /**
     * Auto-grades objective answers for a student against the approved frozen paper snapshot
     * (falling back to live Question records if no approved paper exists).
     *
     * @param  array<int|string, mixed>  $answers  Map of question_id => student answer (option_id, bool/string, pairs array, text, numeric)
     */
    public function autoGradeObjectiveAnswers(
        Exam $exam,
        int $studentId,
        array $answers,
        ?User $actor = null,
        int $attemptNumber = 1,
    ): ExamScore {
        if ($attemptNumber < 1 || $attemptNumber > max(1, $exam->attempts_allowed)) {
            throw ValidationException::withMessages([
                'attempt_number' => sprintf('Attempt #%d exceeds attempts_allowed (%d).', $attemptNumber, $exam->attempts_allowed),
            ]);
        }

        $frozenItems = $this->frozenQuestionsMap($exam);

        return DB::transaction(function () use ($exam, $studentId, $answers, $actor, $attemptNumber, $frozenItems): ExamScore {
            $this->ensureGradingStarted($exam, $actor);

            $score = ExamScore::query()->firstOrCreate(
                ['exam_id' => $exam->id, 'student_id' => $studentId],
                ['status' => ExamScoreStatus::Draft],
            );

            $attemptRawTotal = 0.0;

            foreach ($answers as $qIdKey => $submittedAnswer) {
                $qId = (int) $qIdKey;
                $qDef = $frozenItems[$qId] ?? $this->liveQuestionDef($qId);
                if ($qDef === null) {
                    continue;
                }

                $type = QuestionType::tryFrom((string) $qDef['type']);
                if ($type === null || ! $this->isObjectiveType($type)) {
                    continue;
                }

                $maxPoints = (float) $qDef['points'];
                $awarded = $this->evaluateObjectiveQuestion($type, $qDef, $submittedAnswer, $maxPoints);
                $attemptRawTotal += $awarded;

                $existingQs = ExamQuestionScore::query()
                    ->where('exam_score_id', $score->id)
                    ->where('question_id', $qId)
                    ->first();

                $oldPoints = $existingQs?->points_awarded;

                ExamQuestionScore::query()->updateOrCreate(
                    [
                        'exam_score_id' => $score->id,
                        'question_id' => $qId,
                    ],
                    [
                        'points_awarded' => number_format($awarded, 2, '.', ''),
                        'max_points' => number_format($maxPoints, 2, '.', ''),
                        'status' => ExamQuestionScoreStatus::Graded,
                        'grader_id' => $actor?->id,
                        'note' => "Auto-graded (attempt #{$attemptNumber})",
                    ],
                );

                ExamGradingLog::query()->create([
                    'exam_score_id' => $score->id,
                    'question_id' => $qId,
                    'actor_id' => $actor?->id,
                    'action' => 'auto_graded',
                    'old_score' => $oldPoints,
                    'new_score' => number_format($awarded, 2, '.', ''),
                    'reason' => "Auto-graded attempt #{$attemptNumber}",
                ]);
            }

            if ($exam->attempts_allowed > 1) {
                ExamGradingLog::query()->create([
                    'exam_score_id' => $score->id,
                    'question_id' => null,
                    'actor_id' => $actor?->id,
                    'action' => 'attempt_recorded',
                    'old_score' => $score->raw_score,
                    'new_score' => number_format($attemptRawTotal, 2, '.', ''),
                    'reason' => "Attempt #{$attemptNumber} auto-graded total",
                ]);

                return $this->applyAttemptScoringRule($exam, $score, $actor);
            }

            return $this->recalculateExamScore($score, $actor);
        });
    }

    /**
     * Manual grading of a single question for a student (used by both by-question and by-student views).
     */
    public function gradeQuestion(
        Exam $exam,
        int $studentId,
        int $questionId,
        float $pointsAwarded,
        ?User $actor = null,
        ?string $note = null,
        ?float $maxPointsOverride = null,
    ): ExamQuestionScore {
        $frozenItems = $this->frozenQuestionsMap($exam);
        $qDef = $frozenItems[$questionId] ?? $this->liveQuestionDef($questionId);

        $maxPoints = $maxPointsOverride
            ?? ($qDef !== null ? (float) $qDef['points'] : (float) $exam->max_score);

        if ($pointsAwarded < 0 || $pointsAwarded > $maxPoints + 0.001) {
            throw ValidationException::withMessages([
                'points_awarded' => sprintf('Points awarded (%.2f) must be between 0 and %.2f.', $pointsAwarded, $maxPoints),
            ]);
        }

        return DB::transaction(function () use ($exam, $studentId, $questionId, $pointsAwarded, $maxPoints, $actor, $note): ExamQuestionScore {
            $this->ensureGradingStarted($exam, $actor);

            $score = ExamScore::query()->firstOrCreate(
                ['exam_id' => $exam->id, 'student_id' => $studentId],
                ['status' => ExamScoreStatus::Draft],
            );

            $existing = ExamQuestionScore::query()
                ->where('exam_score_id', $score->id)
                ->where('question_id', $questionId)
                ->first();

            $oldPoints = $existing?->points_awarded;

            $qScore = ExamQuestionScore::query()->updateOrCreate(
                [
                    'exam_score_id' => $score->id,
                    'question_id' => $questionId,
                ],
                [
                    'points_awarded' => number_format($pointsAwarded, 2, '.', ''),
                    'max_points' => number_format($maxPoints, 2, '.', ''),
                    'status' => ExamQuestionScoreStatus::Graded,
                    'grader_id' => $actor?->id,
                    'note' => $note,
                ],
            );

            ExamGradingLog::query()->create([
                'exam_score_id' => $score->id,
                'question_id' => $questionId,
                'actor_id' => $actor?->id,
                'action' => $existing === null ? 'manual_graded' : 'score_updated',
                'old_score' => $oldPoints,
                'new_score' => number_format($pointsAwarded, 2, '.', ''),
                'reason' => $note,
            ]);

            $this->recalculateExamScore($score, $actor);

            return $qScore->refresh();
        });
    }

    /**
     * Records an offline total score for a student (applies attempts_allowed & scoring_rule).
     */
    public function recordOfflineScore(
        Exam $exam,
        int $studentId,
        float $rawScore,
        ?User $actor = null,
        ?string $reason = null,
        ?int $attemptNumber = null,
    ): ExamScore {
        $maxAllowed = $this->effectiveRawDenominator($exam);
        if ($rawScore < 0 || $rawScore > max($maxAllowed, (float) $exam->max_score) + 0.001) {
            throw ValidationException::withMessages([
                'raw_score' => sprintf('Score (%.2f) must be between 0 and %.2f.', $rawScore, max($maxAllowed, (float) $exam->max_score)),
            ]);
        }

        return DB::transaction(function () use ($exam, $studentId, $rawScore, $actor, $reason, $attemptNumber): ExamScore {
            $this->ensureGradingStarted($exam, $actor);

            $score = ExamScore::query()->firstOrCreate(
                ['exam_id' => $exam->id, 'student_id' => $studentId],
                ['status' => ExamScoreStatus::Draft],
            );

            $existingAttemptsCount = ExamGradingLog::query()
                ->where('exam_score_id', $score->id)
                ->where('action', 'attempt_recorded')
                ->count();

            if ($attemptNumber !== null && $attemptNumber > max(1, $exam->attempts_allowed)) {
                throw ValidationException::withMessages([
                    'attempt_number' => sprintf('Attempt #%d exceeds attempts_allowed (%d).', $attemptNumber, $exam->attempts_allowed),
                ]);
            }

            if ($exam->attempts_allowed > 1 && $existingAttemptsCount >= $exam->attempts_allowed && $attemptNumber === null) {
                throw ValidationException::withMessages([
                    'raw_score' => sprintf('Student has already reached attempts_allowed (%d).', $exam->attempts_allowed),
                ]);
            }

            $oldRaw = $score->raw_score;
            $action = $exam->attempts_allowed > 1 ? 'attempt_recorded' : 'offline_score_recorded';

            ExamGradingLog::query()->create([
                'exam_score_id' => $score->id,
                'question_id' => null,
                'actor_id' => $actor?->id,
                'action' => $action,
                'old_score' => $oldRaw,
                'new_score' => number_format($rawScore, 2, '.', ''),
                'reason' => $reason ?? 'Offline score entry',
            ]);

            if ($exam->attempts_allowed > 1) {
                return $this->applyAttemptScoringRule($exam, $score, $actor);
            }

            $normalized = $this->normalizeScore($exam, $rawScore, $this->effectiveRawDenominator($exam));

            $score->raw_score = number_format($rawScore, 2, '.', '');
            $score->normalized_score = number_format($normalized, 2, '.', '');
            $score->grader_id = $actor?->id;
            $score->status = ExamScoreStatus::Graded;
            $score->graded_at = Carbon::now();
            $score->save();

            return $score->refresh();
        });
    }

    /**
     * Generates unique anonymous grading codes for all exam scores / expected participants.
     */
    public function ensureAnonymousCodes(Exam $exam): int
    {
        $studentIds = $exam->participations()->pluck('student_id')->map(static fn ($id): int => (int) $id)->all();
        $generated = 0;

        foreach ($studentIds as $studentId) {
            $score = ExamScore::query()->firstOrCreate(
                ['exam_id' => $exam->id, 'student_id' => $studentId],
                ['status' => ExamScoreStatus::Draft],
            );

            if ($score->anonymous_code !== null && $score->anonymous_code !== '') {
                continue;
            }

            do {
                $code = 'ANON-'.$exam->id.'-'.strtoupper(Str::random(6));
            } while (ExamScore::query()->where('exam_id', $exam->id)->where('anonymous_code', $code)->exists());

            $score->anonymous_code = $code;
            $score->save();
            $generated++;
        }

        return $generated;
    }

    /**
     * Preview or commit CSV/XLSX offline score import.
     * Expected headers: `student_number` (or `student_id` or `anonymous_code`), `raw_score` (or `score`), optional `note`/`reason`.
     *
     * @return array{
     *     total_rows: int,
     *     valid_rows: int,
     *     imported: int,
     *     preview: list<array{row: int, student_id: int, student_number: string, student_name: string, raw_score: float, normalized_score: float}>,
     *     errors: list<array{row: int, message: string}>
     * }
     */
    public function previewOrImportScores(Exam $exam, UploadedFile $file, bool $commit = false, ?User $actor = null): array
    {
        $rows = $this->spreadsheetReader->read($file);
        $preview = [];
        $errors = [];
        $imported = 0;
        $maxCap = max($this->effectiveRawDenominator($exam), (float) $exam->max_score);

        foreach ($rows as $index => $row) {
            $rowNum = $index + 2;
            $student = null;

            if (! empty($row['anonymous_code'])) {
                $existingScore = ExamScore::query()
                    ->with('student')
                    ->where('exam_id', $exam->id)
                    ->where('anonymous_code', $row['anonymous_code'])
                    ->first();
                $student = $existingScore?->student;
            } elseif (! empty($row['student_id']) && is_numeric($row['student_id'])) {
                $student = Student::query()->find((int) $row['student_id']);
            } elseif (! empty($row['student_number'])) {
                $student = Student::query()->where('student_number', $row['student_number'])->first();
            }

            if ($student === null) {
                $errors[] = ['row' => $rowNum, 'message' => 'Student not found by student_number, student_id, or anonymous_code.'];

                continue;
            }

            $scoreRawStr = $row['raw_score'] ?? $row['score'] ?? '';
            if ($scoreRawStr === '' || ! is_numeric($scoreRawStr)) {
                $errors[] = ['row' => $rowNum, 'message' => 'Invalid or missing numeric score.'];

                continue;
            }

            $rawVal = (float) $scoreRawStr;
            if ($rawVal < 0 || $rawVal > $maxCap + 0.001) {
                $errors[] = ['row' => $rowNum, 'message' => sprintf('Score %.2f is out of valid range [0, %.2f].', $rawVal, $maxCap)];

                continue;
            }

            $normalized = $this->normalizeScore($exam, $rawVal, $this->effectiveRawDenominator($exam));
            $preview[] = [
                'row' => $rowNum,
                'student_id' => $student->id,
                'student_number' => (string) ($student->student_number ?? ''),
                'student_name' => trim((string) ($student->first_name_en ?? '').' '.(string) ($student->last_name_en ?? '')),
                'raw_score' => round($rawVal, 2),
                'normalized_score' => round($normalized, 2),
            ];

            if ($commit) {
                $this->recordOfflineScore($exam, $student->id, $rawVal, $actor, $row['reason'] ?? $row['note'] ?? 'Spreadsheet import');
                $imported++;
            }
        }

        return [
            'total_rows' => count($rows),
            'valid_rows' => count($preview),
            'imported' => $imported,
            'preview' => $preview,
            'errors' => $errors,
        ];
    }

    /**
     * Recomputes `raw_score` & `normalized_score` from non-cancelled `exam_question_scores`.
     */
    public function recalculateExamScore(ExamScore $score, ?User $actor = null): ExamScore
    {
        $exam = $score->exam()->firstOrFail();
        $qScores = $score->questionScores()->get();

        $activeScores = $qScores->filter(
            static fn (ExamQuestionScore $qs): bool => $qs->status !== ExamQuestionScoreStatus::Cancelled,
        );

        $rawSum = 0.0;
        $maxSum = 0.0;

        foreach ($activeScores as $qs) {
            $rawSum += (float) ($qs->points_awarded ?? 0);
            $maxSum += (float) $qs->max_points;
        }

        $denominator = $maxSum > 0 ? $maxSum : $this->effectiveRawDenominator($exam);
        $normalized = $this->normalizeScore($exam, $rawSum, $denominator);

        $score->raw_score = number_format($rawSum, 2, '.', '');
        $score->normalized_score = number_format($normalized, 2, '.', '');
        if ($actor !== null) {
            $score->grader_id = $actor->id;
        }
        if ($score->status === ExamScoreStatus::Draft) {
            $score->status = ExamScoreStatus::Graded;
        }
        $score->graded_at = Carbon::now();
        $score->save();

        return $score->refresh();
    }

    private function applyAttemptScoringRule(Exam $exam, ExamScore $score, ?User $actor): ExamScore
    {
        $attemptScores = ExamGradingLog::query()
            ->where('exam_score_id', $score->id)
            ->where('action', 'attempt_recorded')
            ->orderBy('id')
            ->pluck('new_score')
            ->filter(static fn ($v): bool => $v !== null)
            ->map(static fn ($v): float => (float) $v)
            ->values()
            ->all();

        if ($attemptScores === []) {
            return $score;
        }

        $computedRaw = match ($exam->scoring_rule) {
            ExamScoringRule::Best => max($attemptScores),
            ExamScoringRule::Latest => $attemptScores[count($attemptScores) - 1],
            ExamScoringRule::First => $attemptScores[0],
            ExamScoringRule::Average => array_sum($attemptScores) / count($attemptScores),
        };

        $normalized = $this->normalizeScore($exam, $computedRaw, $this->effectiveRawDenominator($exam));

        $score->raw_score = number_format($computedRaw, 2, '.', '');
        $score->normalized_score = number_format($normalized, 2, '.', '');
        $score->grader_id = $actor?->id;
        $score->status = ExamScoreStatus::Graded;
        $score->graded_at = Carbon::now();
        $score->save();

        return $score->refresh();
    }

    private function ensureGradingStarted(Exam $exam, ?User $actor): void
    {
        if ($exam->grading_status === GradingLifecycleStatus::NotStarted) {
            $this->gradingMachine->transition($exam, GradingLifecycleStatus::InProgress, $actor, 'Grading started');
        }
    }

    private function normalizeScore(Exam $exam, float $rawScore, float $denominator): float
    {
        $maxScore = (float) $exam->max_score;
        $approvedVersion = $this->approvedPaperVersion($exam);
        $shouldNormalize = $approvedVersion === null || $approvedVersion->normalize_to_max_score;

        if (! $shouldNormalize || $denominator <= 0) {
            return min($maxScore, round($rawScore, 2));
        }

        if (abs($denominator - $maxScore) < 0.001) {
            return round($rawScore, 2);
        }

        return round(($rawScore / $denominator) * $maxScore, 2);
    }

    private function effectiveRawDenominator(Exam $exam): float
    {
        $approvedVersion = $this->approvedPaperVersion($exam);
        if ($approvedVersion !== null && (float) $approvedVersion->total_points > 0) {
            return (float) $approvedVersion->total_points;
        }

        return (float) $exam->max_score;
    }

    private function approvedPaperVersion(Exam $exam): ?ExamPaperVersion
    {
        return ExamPaperVersion::query()
            ->where('exam_id', $exam->id)
            ->where('status', 'approved')
            ->orderByDesc('version_number')
            ->first();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function frozenQuestionsMap(Exam $exam): array
    {
        $approved = $this->approvedPaperVersion($exam);
        if ($approved === null || ! is_array($approved->frozen_snapshot)) {
            return [];
        }

        $map = [];
        $sections = is_array($approved->frozen_snapshot['sections'] ?? null)
            ? $approved->frozen_snapshot['sections']
            : [];

        foreach ($sections as $section) {
            if (! is_array($section['items'] ?? null)) {
                continue;
            }
            foreach ($section['items'] as $item) {
                if (is_array($item) && isset($item['question_id'])) {
                    $map[(int) $item['question_id']] = $item;
                }
            }
        }

        return $map;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function liveQuestionDef(int $questionId): ?array
    {
        $q = Question::query()->with('options')->find($questionId);
        if ($q === null) {
            return null;
        }

        return [
            'question_id' => $q->id,
            'type' => $q->type->value,
            'points' => (float) $q->default_points,
            'exact_match_answer' => $q->exact_match_answer,
            'extensible_meta' => $q->extensible_meta,
            'options' => $q->options->map(static fn ($o): array => [
                'id' => $o->id,
                'text' => $o->text,
                'is_correct' => (bool) $o->is_correct,
            ])->values()->all(),
        ];
    }

    private function isObjectiveType(QuestionType $type): bool
    {
        return in_array($type, [
            QuestionType::Mcq,
            QuestionType::TrueFalse,
            QuestionType::Matching,
            QuestionType::FillInBlank,
            QuestionType::Numerical,
        ], true);
    }

    /**
     * @param  array<string, mixed>  $qDef
     */
    private function evaluateObjectiveQuestion(QuestionType $type, array $qDef, mixed $submitted, float $maxPoints): float
    {
        $rawOptions = is_array($qDef['options'] ?? null) ? $qDef['options'] : [];
        $options = [];
        foreach ($rawOptions as $opt) {
            if (is_array($opt)) {
                $options[] = $opt;
            }
        }
        $meta = is_array($qDef['extensible_meta'] ?? null) ? $qDef['extensible_meta'] : [];

        return match ($type) {
            QuestionType::Mcq, QuestionType::TrueFalse => $this->gradeMcqOrTrueFalse($options, $submitted, $maxPoints),
            QuestionType::FillInBlank => $this->gradeFillInBlank($qDef['exact_match_answer'] ?? null, $meta, $submitted, $maxPoints),
            QuestionType::Numerical => $this->gradeNumerical($qDef['exact_match_answer'] ?? null, $meta, $submitted, $maxPoints),
            QuestionType::Matching => $this->gradeMatching($meta, $submitted, $maxPoints),
            default => 0.0,
        };
    }

    /**
     * @param  list<array<string, mixed>>  $options
     */
    private function gradeMcqOrTrueFalse(array $options, mixed $submitted, float $maxPoints): float
    {
        $correctIds = [];
        $correctTexts = [];
        foreach ($options as $opt) {
            if (! empty($opt['is_correct'])) {
                $correctIds[] = (int) ($opt['id'] ?? 0);
                $correctTexts[] = strtolower(trim((string) ($opt['text'] ?? '')));
            }
        }

        if (is_array($submitted)) {
            $subIds = array_map('intval', $submitted);
            sort($subIds);
            sort($correctIds);

            return $subIds === $correctIds && $correctIds !== [] ? $maxPoints : 0.0;
        }

        if (is_numeric($submitted) && in_array((int) $submitted, $correctIds, true)) {
            return $maxPoints;
        }

        if (is_bool($submitted)) {
            $str = $submitted ? 'true' : 'false';

            return in_array($str, $correctTexts, true) ? $maxPoints : 0.0;
        }

        if (is_string($submitted)) {
            $norm = strtolower(trim($submitted));
            if (in_array($norm, $correctTexts, true)) {
                return $maxPoints;
            }
        }

        return 0.0;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function gradeFillInBlank(mixed $exactMatch, array $meta, mixed $submitted, float $maxPoints): float
    {
        $accepted = [];
        if (is_string($exactMatch) && trim($exactMatch) !== '') {
            $accepted[] = trim($exactMatch);
        }
        if (is_array($meta['accepted_answers'] ?? null)) {
            foreach ($meta['accepted_answers'] as $ans) {
                if (is_string($ans) && trim($ans) !== '') {
                    $accepted[] = trim($ans);
                }
            }
        }

        $subStr = strtolower(trim((string) (is_scalar($submitted) ? $submitted : '')));
        if ($subStr === '' || $accepted === []) {
            return 0.0;
        }

        foreach ($accepted as $cand) {
            if (strtolower($cand) === $subStr) {
                return $maxPoints;
            }
        }

        return 0.0;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function gradeNumerical(mixed $exactMatch, array $meta, mixed $submitted, float $maxPoints): float
    {
        if (! is_numeric($submitted)) {
            return 0.0;
        }

        $expectedRaw = $meta['correct_value'] ?? $exactMatch;
        if (! is_numeric($expectedRaw)) {
            return 0.0;
        }

        $tolerance = is_numeric($meta['tolerance'] ?? null) ? abs((float) $meta['tolerance']) : 0.0001;

        return abs((float) $submitted - (float) $expectedRaw) <= $tolerance ? $maxPoints : 0.0;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function gradeMatching(array $meta, mixed $submitted, float $maxPoints): float
    {
        if (! is_array($submitted) || ! is_array($meta['pairs'] ?? null) || $meta['pairs'] === []) {
            return 0.0;
        }

        $expectedPairs = [];
        foreach ($meta['pairs'] as $pair) {
            if (is_array($pair) && isset($pair['left'], $pair['right'])) {
                $expectedPairs[(string) $pair['left']] = (string) $pair['right'];
            }
        }

        $totalPairs = count($expectedPairs);
        if ($totalPairs === 0) {
            return 0.0;
        }

        $matched = 0;
        foreach ($expectedPairs as $left => $right) {
            if (isset($submitted[$left]) && (string) $submitted[$left] === $right) {
                $matched++;
            }
        }

        return round(($matched / $totalPairs) * $maxPoints, 2);
    }
}
