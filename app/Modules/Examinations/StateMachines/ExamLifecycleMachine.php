<?php

declare(strict_types=1);

namespace App\Modules\Examinations\StateMachines;

use App\Models\User;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamStateHistory;
use InvalidArgumentException;

final class ExamLifecycleMachine
{
    /**
     * Explicit allowed transition table for the exam lifecycle.
     *
     * @var array<string, list<ExamLifecycleStatus>>
     */
    private const array TRANSITIONS = [
        ExamLifecycleStatus::Draft->value => [
            ExamLifecycleStatus::Scheduled,
            ExamLifecycleStatus::Cancelled,
        ],
        ExamLifecycleStatus::Scheduled->value => [
            ExamLifecycleStatus::Ready,
            ExamLifecycleStatus::Draft,
            ExamLifecycleStatus::Cancelled,
        ],
        ExamLifecycleStatus::Ready->value => [
            ExamLifecycleStatus::InProgress,
            ExamLifecycleStatus::Scheduled,
            ExamLifecycleStatus::Cancelled,
        ],
        ExamLifecycleStatus::InProgress->value => [
            ExamLifecycleStatus::Completed,
            ExamLifecycleStatus::Cancelled,
        ],
        ExamLifecycleStatus::Completed->value => [
            ExamLifecycleStatus::Archived,
        ],
        ExamLifecycleStatus::Cancelled->value => [
            ExamLifecycleStatus::Archived,
        ],
        ExamLifecycleStatus::Archived->value => [],
    ];

    public function canTransition(ExamLifecycleStatus $from, ExamLifecycleStatus $to): bool
    {
        return in_array($to, $this->allowedTransitions($from), true);
    }

    /**
     * @return list<ExamLifecycleStatus>
     */
    public function allowedTransitions(ExamLifecycleStatus $from): array
    {
        return self::TRANSITIONS[$from->value];
    }

    public function transition(
        Exam $exam,
        ExamLifecycleStatus $to,
        ?User $actor = null,
        ?string $reason = null,
    ): ExamStateHistory {
        $from = $exam->status;

        if (! $this->canTransition($from, $to)) {
            throw new InvalidArgumentException(
                sprintf('Invalid exam lifecycle transition from "%s" to "%s".', $from->value, $to->value)
            );
        }

        $exam->status = $to;
        $exam->save();

        return ExamStateHistory::query()->create([
            'exam_id' => $exam->id,
            'machine' => 'exam',
            'from_status' => $from->value,
            'to_status' => $to->value,
            'reason' => $reason,
            'actor_id' => $actor?->id,
        ]);
    }
}
