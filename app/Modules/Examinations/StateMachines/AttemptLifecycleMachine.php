<?php

declare(strict_types=1);

namespace App\Modules\Examinations\StateMachines;

use App\Models\User;
use App\Modules\Examinations\Enums\AttemptLifecycleStatus;
use App\Modules\Examinations\Models\ExamAttempt;
use App\Modules\Examinations\Models\ExamAttemptEvent;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

final class AttemptLifecycleMachine
{
    /**
     * Explicit allowed transition table for online exam attempts.
     *
     * @var array<string, list<AttemptLifecycleStatus>>
     */
    private const array TRANSITIONS = [
        AttemptLifecycleStatus::NotStarted->value => [
            AttemptLifecycleStatus::InProgress,
            AttemptLifecycleStatus::Expired,
            AttemptLifecycleStatus::Abandoned,
            AttemptLifecycleStatus::Invalidated,
        ],
        AttemptLifecycleStatus::InProgress->value => [
            AttemptLifecycleStatus::Submitted,
            AttemptLifecycleStatus::AutoSubmitted,
            AttemptLifecycleStatus::Expired,
            AttemptLifecycleStatus::Abandoned,
            AttemptLifecycleStatus::Invalidated,
        ],
        AttemptLifecycleStatus::Submitted->value => [
            AttemptLifecycleStatus::Graded,
            AttemptLifecycleStatus::InProgress,
            AttemptLifecycleStatus::Invalidated,
        ],
        AttemptLifecycleStatus::AutoSubmitted->value => [
            AttemptLifecycleStatus::Graded,
            AttemptLifecycleStatus::InProgress,
            AttemptLifecycleStatus::Invalidated,
        ],
        AttemptLifecycleStatus::Expired->value => [
            AttemptLifecycleStatus::AutoSubmitted,
            AttemptLifecycleStatus::InProgress,
            AttemptLifecycleStatus::Invalidated,
        ],
        AttemptLifecycleStatus::Abandoned->value => [
            AttemptLifecycleStatus::InProgress,
            AttemptLifecycleStatus::Invalidated,
        ],
        AttemptLifecycleStatus::Graded->value => [
            AttemptLifecycleStatus::InProgress,
            AttemptLifecycleStatus::Invalidated,
        ],
        AttemptLifecycleStatus::Invalidated->value => [],
    ];

    public function canTransition(AttemptLifecycleStatus $from, AttemptLifecycleStatus $to): bool
    {
        return in_array($to, $this->allowedTransitions($from), true);
    }

    /**
     * @return list<AttemptLifecycleStatus>
     */
    public function allowedTransitions(AttemptLifecycleStatus $from): array
    {
        return self::TRANSITIONS[$from->value];
    }

    /**
     * Transition an ExamAttempt to a new lifecycle status and append an ExamAttemptEvent.
     *
     * @param  array<string, mixed>|null  $payload
     */
    public function transition(
        ExamAttempt $attempt,
        AttemptLifecycleStatus $to,
        ?User $actor = null,
        ?string $reason = null,
        ?string $eventType = null,
        ?array $payload = null,
    ): ExamAttemptEvent {
        $from = $attempt->status;

        if (! $this->canTransition($from, $to)) {
            throw new InvalidArgumentException(
                sprintf('Invalid attempt lifecycle transition from "%s" to "%s".', $from->value, $to->value)
            );
        }

        $attempt->status = $to;

        if ($to === AttemptLifecycleStatus::InProgress) {
            if ($from === AttemptLifecycleStatus::NotStarted) {
                $attempt->started_at ??= Carbon::now();
            } elseif ($reason !== null) {
                $attempt->reopen_reason = $reason;
            }
        } elseif (in_array($to, [AttemptLifecycleStatus::Submitted, AttemptLifecycleStatus::AutoSubmitted], true)) {
            $attempt->submitted_at ??= Carbon::now();
        } elseif ($to === AttemptLifecycleStatus::Invalidated && $reason !== null) {
            $attempt->invalidation_reason = $reason;
        }

        $attempt->save();

        $eventPayload = array_merge(
            [
                'from_status' => $from->value,
                'to_status' => $to->value,
            ],
            $reason !== null ? ['reason' => $reason] : [],
            $payload ?? [],
        );

        return $this->recordEvent(
            attempt: $attempt,
            eventType: $eventType ?? $this->defaultEventType($from, $to),
            actor: $actor,
            payload: $eventPayload,
        );
    }

    /**
     * Record a light activity event on an ExamAttempt without changing its lifecycle status.
     *
     * @param  array<string, mixed>|null  $payload
     */
    public function recordEvent(
        ExamAttempt $attempt,
        string $eventType,
        ?User $actor = null,
        ?array $payload = null,
    ): ExamAttemptEvent {
        return ExamAttemptEvent::query()->create([
            'exam_attempt_id' => $attempt->id,
            'event_type' => $eventType,
            'payload' => $payload,
            'actor_id' => $actor?->id,
        ]);
    }

    private function defaultEventType(AttemptLifecycleStatus $from, AttemptLifecycleStatus $to): string
    {
        if ($to === AttemptLifecycleStatus::InProgress) {
            return $from === AttemptLifecycleStatus::NotStarted
                ? ExamAttemptEvent::EVENT_STARTED
                : ExamAttemptEvent::EVENT_REOPENED;
        }

        return match ($to) {
            AttemptLifecycleStatus::Submitted => ExamAttemptEvent::EVENT_SUBMITTED,
            AttemptLifecycleStatus::AutoSubmitted => ExamAttemptEvent::EVENT_AUTO_SUBMITTED,
            AttemptLifecycleStatus::Invalidated => ExamAttemptEvent::EVENT_INVALIDATED,
            default => $to->value,
        };
    }
}
