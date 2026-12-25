<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use App\Models\User;
use App\Modules\Examinations\Enums\ExamQuestionScoreStatus;
use App\Modules\Examinations\Enums\ExamScoreStatus;
use App\Modules\Examinations\Enums\GradingLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamGradingLog;
use App\Modules\Examinations\Models\ExamQuestionScore;
use App\Modules\Examinations\Models\ExamScore;
use App\Modules\Examinations\Models\ExamStateHistory;
use App\Modules\Examinations\StateMachines\GradingLifecycleMachine;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Handles grading moderation, question cancellation/correction with impact recalculation
 * (preserving original scores in `exam_grading_logs`), approval, publication, and audited withdrawal.
 */
final class ExamModerationService
{
    public function __construct(
        private readonly GradingLifecycleMachine $gradingMachine,
        private readonly ExamGradingService $gradingService,
        private readonly ExamNotificationService $notificationService,
    ) {}

    public function submitForModeration(Exam $exam, User $actor, ?string $reason = null): ExamStateHistory
    {
        return $this->gradingMachine->transition($exam, GradingLifecycleStatus::Moderation, $actor, $reason);
    }

    public function moderateScore(ExamScore $score, float $newRawScore, string $reason, User $actor): ExamScore
    {
        $exam = $score->exam()->firstOrFail();
        $maxScore = (float) $exam->max_score;

        if ($newRawScore < 0 || $newRawScore > $maxScore + 0.001) {
            throw ValidationException::withMessages([
                'raw_score' => sprintf('Moderated score (%.2f) must be between 0 and %.2f.', $newRawScore, $maxScore),
            ]);
        }

        return DB::transaction(function () use ($score, $newRawScore, $reason, $actor): ExamScore {
            $oldRaw = $score->raw_score;
            $score->raw_score = number_format($newRawScore, 2, '.', '');
            $score->normalized_score = number_format($newRawScore, 2, '.', '');
            $score->status = ExamScoreStatus::Moderated;
            $score->grader_id = $actor->id;
            $score->graded_at = Carbon::now();
            $score->save();

            ExamGradingLog::query()->create([
                'exam_score_id' => $score->id,
                'question_id' => null,
                'actor_id' => $actor->id,
                'action' => 'moderated',
                'old_score' => $oldRaw,
                'new_score' => number_format($newRawScore, 2, '.', ''),
                'reason' => $reason,
            ]);

            return $score->refresh();
        });
    }

    /**
     * Cancels or corrects a question across all student scores in an exam, preserving original scores
     * in append-only `exam_grading_logs` and recalculating every affected `ExamScore`.
     *
     * Modes:
     * - `cancel_exclude`: marks question score as `cancelled` so it is excluded from total & denominator.
     * - `cancel_full_credit`: grants full `max_points` to all students and marks as `adjusted`.
     * - `correct_key`: sets specified `points_awarded` (or recalculates) and marks as `adjusted`.
     *
     * @return array{affected_students: int, mode: string}
     */
    public function cancelOrCorrectQuestion(
        Exam $exam,
        int $questionId,
        string $mode,
        string $reason,
        User $actor,
        ?float $overridePoints = null,
    ): array {
        if (! in_array($mode, ['cancel_exclude', 'cancel_full_credit', 'correct_key'], true)) {
            throw ValidationException::withMessages([
                'mode' => 'Invalid question cancellation/correction mode.',
            ]);
        }

        $affected = 0;

        DB::transaction(function () use ($exam, $questionId, $mode, $reason, $actor, $overridePoints, &$affected): void {
            $scores = ExamScore::query()
                ->where('exam_id', $exam->id)
                ->with(['questionScores' => static fn ($q) => $q->where('question_id', $questionId)])
                ->get();

            foreach ($scores as $score) {
                /** @var ExamQuestionScore|null $qScore */
                $qScore = $score->questionScores->first();
                if ($qScore === null) {
                    continue;
                }

                $oldPoints = $qScore->points_awarded;

                if ($mode === 'cancel_exclude') {
                    $qScore->status = ExamQuestionScoreStatus::Cancelled;
                    $qScore->note = $reason;
                    $qScore->save();

                    ExamGradingLog::query()->create([
                        'exam_score_id' => $score->id,
                        'question_id' => $questionId,
                        'actor_id' => $actor->id,
                        'action' => 'question_cancelled_excluded',
                        'old_score' => $oldPoints,
                        'new_score' => null,
                        'reason' => $reason,
                    ]);
                } elseif ($mode === 'cancel_full_credit') {
                    $fullPts = (float) $qScore->max_points;
                    $qScore->points_awarded = number_format($fullPts, 2, '.', '');
                    $qScore->status = ExamQuestionScoreStatus::Adjusted;
                    $qScore->note = $reason;
                    $qScore->save();

                    ExamGradingLog::query()->create([
                        'exam_score_id' => $score->id,
                        'question_id' => $questionId,
                        'actor_id' => $actor->id,
                        'action' => 'question_cancelled_full_credit',
                        'old_score' => $oldPoints,
                        'new_score' => number_format($fullPts, 2, '.', ''),
                        'reason' => $reason,
                    ]);
                } else {
                    $newPts = $overridePoints !== null
                        ? min((float) $qScore->max_points, max(0.0, $overridePoints))
                        : (float) $qScore->max_points;

                    $qScore->points_awarded = number_format($newPts, 2, '.', '');
                    $qScore->status = ExamQuestionScoreStatus::Adjusted;
                    $qScore->note = $reason;
                    $qScore->save();

                    ExamGradingLog::query()->create([
                        'exam_score_id' => $score->id,
                        'question_id' => $questionId,
                        'actor_id' => $actor->id,
                        'action' => 'question_key_corrected',
                        'old_score' => $oldPoints,
                        'new_score' => number_format($newPts, 2, '.', ''),
                        'reason' => $reason,
                    ]);
                }

                $this->gradingService->recalculateExamScore($score, $actor);
                $affected++;
            }
        });

        return [
            'affected_students' => $affected,
            'mode' => $mode,
        ];
    }

    public function approveGrading(Exam $exam, User $actor, ?string $reason = null): ExamStateHistory
    {
        return DB::transaction(function () use ($exam, $actor, $reason): ExamStateHistory {
            ExamScore::query()
                ->where('exam_id', $exam->id)
                ->whereIn('status', [ExamScoreStatus::Graded->value, ExamScoreStatus::Moderated->value])
                ->update(['status' => ExamScoreStatus::Approved->value]);

            return $this->gradingMachine->transition($exam, GradingLifecycleStatus::Approved, $actor, $reason);
        });
    }

    public function publishResults(Exam $exam, User $actor, ?string $reason = null): ExamStateHistory
    {
        $history = DB::transaction(function () use ($exam, $actor, $reason): ExamStateHistory {
            return $this->gradingMachine->transition($exam, GradingLifecycleStatus::Published, $actor, $reason);
        });

        $this->notificationService->notifyScoresPublished($exam);

        return $history;
    }

    public function withdrawResults(Exam $exam, User $actor, string $reason): ExamStateHistory
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw ValidationException::withMessages([
                'reason' => 'A mandatory reason is required to withdraw published exam results.',
            ]);
        }

        return DB::transaction(function () use ($exam, $actor, $trimmed): ExamStateHistory {
            $history = $this->gradingMachine->transition($exam, GradingLifecycleStatus::Moderation, $actor, $trimmed);

            $exam->published_at = null;
            $exam->save();

            // Audit withdrawal on exam scores
            $scores = ExamScore::query()->where('exam_id', $exam->id)->get(['id', 'raw_score']);
            foreach ($scores as $score) {
                ExamGradingLog::query()->create([
                    'exam_score_id' => $score->id,
                    'question_id' => null,
                    'actor_id' => $actor->id,
                    'action' => 'publication_withdrawn',
                    'old_score' => $score->raw_score,
                    'new_score' => $score->raw_score,
                    'reason' => $trimmed,
                ]);
            }

            return $history;
        });
    }
}
