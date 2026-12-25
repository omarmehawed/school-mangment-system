<?php

declare(strict_types=1);

namespace App\Modules\Examinations\StateMachines;

use App\Models\User;
use App\Modules\Examinations\Enums\GradingLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamStateHistory;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

final class GradingLifecycleMachine
{
    /**
     * Explicit allowed transition table for the exam grading lifecycle.
     *
     * @var array<string, list<GradingLifecycleStatus>>
     */
    private const array TRANSITIONS = [
        GradingLifecycleStatus::NotStarted->value => [
            GradingLifecycleStatus::InProgress,
        ],
        GradingLifecycleStatus::InProgress->value => [
            GradingLifecycleStatus::Moderation,
            GradingLifecycleStatus::Approved,
        ],
        GradingLifecycleStatus::Moderation->value => [
            GradingLifecycleStatus::InProgress,
            GradingLifecycleStatus::Approved,
        ],
        GradingLifecycleStatus::Approved->value => [
            GradingLifecycleStatus::Published,
            GradingLifecycleStatus::Moderation,
        ],
        GradingLifecycleStatus::Published->value => [
            GradingLifecycleStatus::Locked,
            GradingLifecycleStatus::Moderation,
        ],
        GradingLifecycleStatus::Locked->value => [],
    ];

    public function canTransition(GradingLifecycleStatus $from, GradingLifecycleStatus $to): bool
    {
        return in_array($to, $this->allowedTransitions($from), true);
    }

    /**
     * @return list<GradingLifecycleStatus>
     */
    public function allowedTransitions(GradingLifecycleStatus $from): array
    {
        return self::TRANSITIONS[$from->value];
    }

    public function transition(
        Exam $exam,
        GradingLifecycleStatus $to,
        ?User $actor = null,
        ?string $reason = null,
    ): ExamStateHistory {
        $from = $exam->grading_status;

        if (! $this->canTransition($from, $to)) {
            throw new InvalidArgumentException(
                sprintf('Invalid grading lifecycle transition from "%s" to "%s".', $from->value, $to->value)
            );
        }

        $exam->grading_status = $to;

        if ($to === GradingLifecycleStatus::Published) {
            $exam->published_at ??= Carbon::now();
            $exam->published_by ??= $actor?->id;
        }

        $exam->save();

        return ExamStateHistory::query()->create([
            'exam_id' => $exam->id,
            'machine' => 'grading',
            'from_status' => $from->value,
            'to_status' => $to->value,
            'reason' => $reason,
            'actor_id' => $actor?->id,
        ]);
    }
}
