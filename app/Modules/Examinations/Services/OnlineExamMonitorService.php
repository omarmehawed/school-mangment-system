<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use App\Models\User;
use App\Modules\Examinations\Enums\AttemptLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamAccommodation;
use App\Modules\Examinations\Models\ExamAttempt;
use App\Modules\Examinations\Models\ExamAttemptAnswer;
use App\Modules\Examinations\Models\ExamAttemptEvent;
use App\Modules\Examinations\Models\ExamParticipation;
use App\Modules\Examinations\Models\ExamSeatAllocation;
use App\Modules\Examinations\StateMachines\AttemptLifecycleMachine;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Live monitoring & audited invigilator/officer controls for Stage 13B Online Examinations:
 * - Real-time per-student attempt status summary respecting ExamScopeService
 * - Audited extendTime, invalidateAttempt, and reopenAttempt actions
 */
final class OnlineExamMonitorService
{
    public function __construct(
        private readonly AttemptLifecycleMachine $attemptMachine,
        private readonly ExamScopeService $scopeService,
        private readonly OnlineExamEngineService $engineService,
    ) {}

    /**
     * Returns live monitor summary for an online exam, respecting ExamScopeService.
     *
     * @return array{
     *     exam_id: int,
     *     server_time: string,
     *     counts: array{
     *         total: int,
     *         not_started: int,
     *         in_progress: int,
     *         active: int,
     *         disconnected: int,
     *         pending_sync: int,
     *         submitted: int,
     *         auto_submitted: int,
     *         expired: int,
     *         graded: int,
     *         invalidated: int,
     *         warnings_total: int,
     *         flagged_count: int
     *     },
     *     students: list<array<string, mixed>>
     * }
     */
    public function getMonitorSummary(Exam $exam, User $actor): array
    {
        abort_unless($this->scopeService->canAccessExam($actor, $exam), 403);

        $now = Carbon::now();
        $studentIds = $this->collectTargetedStudentIds($exam);

        $students = Student::query()
            ->whereIn('id', $studentIds)
            ->orderBy('student_number')
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        $attempts = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->whereIn('student_id', $studentIds)
            ->orderByDesc('attempt_number')
            ->get()
            ->groupBy('student_id');

        /** @var list<int> $latestAttemptIds */
        $latestAttemptIds = [];
        foreach ($attempts as $studentAttempts) {
            $first = $studentAttempts->first();
            if ($first !== null) {
                $latestAttemptIds[] = $first->id;
            }
        }

        /** @var array<int, int> $answerCounts */
        $answerCounts = $latestAttemptIds !== []
            ? ExamAttemptAnswer::query()
                ->selectRaw('exam_attempt_id, COUNT(*) as aggregate_count')
                ->whereIn('exam_attempt_id', $latestAttemptIds)
                ->groupBy('exam_attempt_id')
                ->pluck('aggregate_count', 'exam_attempt_id')
                ->map(static fn ($c): int => (int) $c)
                ->all()
            : [];

        /** @var array<int, ExamAttemptEvent> $latestEvents */
        $latestEvents = [];
        /** @var array<int, list<array<string, mixed>>> $eventTimelines */
        $eventTimelines = [];
        if ($latestAttemptIds !== []) {
            $events = ExamAttemptEvent::query()
                ->whereIn('exam_attempt_id', $latestAttemptIds)
                ->orderByDesc('id')
                ->get();

            foreach ($events as $event) {
                if (! isset($latestEvents[$event->exam_attempt_id])) {
                    $latestEvents[$event->exam_attempt_id] = $event;
                }
                if (! isset($eventTimelines[$event->exam_attempt_id])) {
                    $eventTimelines[$event->exam_attempt_id] = [];
                }
                if (count($eventTimelines[$event->exam_attempt_id]) < 25) {
                    $eventTimelines[$event->exam_attempt_id][] = [
                        'id' => $event->id,
                        'event_type' => $event->event_type,
                        'payload' => $event->payload,
                        'created_at' => $event->created_at?->toIso8601String(),
                    ];
                }
            }
        }

        $accommodations = ExamAccommodation::query()
            ->whereIn('student_id', $studentIds)
            ->where('is_active', true)
            ->get()
            ->keyBy('student_id');

        $counts = [
            'total' => 0,
            'not_started' => 0,
            'in_progress' => 0,
            'active' => 0,
            'disconnected' => 0,
            'pending_sync' => 0,
            'submitted' => 0,
            'auto_submitted' => 0,
            'expired' => 0,
            'graded' => 0,
            'invalidated' => 0,
            'warnings_total' => 0,
            'flagged_count' => 0,
        ];

        $rows = [];

        foreach ($studentIds as $studentId) {
            /** @var Student|null $student */
            $student = $students->get($studentId);
            if ($student === null) {
                continue;
            }

            /** @var ExamAttempt|null $latestAttempt */
            $latestAttempt = $attempts->get($studentId)?->first();
            $latestEvent = $latestAttempt !== null ? ($latestEvents[$latestAttempt->id] ?? null) : null;
            /** @var ExamAccommodation|null $accommodation */
            $accommodation = $accommodations->get($studentId);

            $state = 'not_started';
            $isDisconnected = false;

            if ($latestAttempt !== null) {
                $state = $latestAttempt->status->value;
                if (
                    $latestAttempt->status === AttemptLifecycleStatus::InProgress
                    && $latestEvent !== null
                    && $latestEvent->event_type === ExamAttemptEvent::EVENT_DISCONNECTED
                ) {
                    $state = 'disconnected';
                    $isDisconnected = true;
                }
            }

            $counts['total']++;
            if (array_key_exists($state, $counts)) {
                $counts[$state]++;
            }
            if ($state === 'in_progress') {
                $counts['active']++;
            }
            if ($latestAttempt !== null) {
                if ($latestAttempt->pending_sync_at !== null) {
                    $counts['pending_sync']++;
                }
                $counts['warnings_total'] += $latestAttempt->warning_count;
                if ($latestAttempt->flagged_for_review) {
                    $counts['flagged_count']++;
                }
            }

            $remainingSeconds = null;
            if ($latestAttempt !== null && $latestAttempt->status === AttemptLifecycleStatus::InProgress && $latestAttempt->deadline_at !== null) {
                $remainingSeconds = max(0, (int) $now->diffInSeconds($latestAttempt->deadline_at, false));
            } elseif ($latestAttempt !== null) {
                $remainingSeconds = 0;
            }

            $nameEn = trim((string) ($student->first_name_en ?? '').' '.(string) ($student->last_name_en ?? ''));
            $nameAr = trim((string) ($student->first_name_ar ?? '').' '.(string) ($student->last_name_ar ?? ''));

            $accSummary = null;
            if ($accommodation !== null) {
                $parts = [];
                if ($accommodation->extra_time_multiplier !== null && (float) $accommodation->extra_time_multiplier > 1.0) {
                    $parts[] = (float) $accommodation->extra_time_multiplier.'x';
                }
                if ($accommodation->extra_time_minutes !== null && $accommodation->extra_time_minutes > 0) {
                    $parts[] = '+'.$accommodation->extra_time_minutes.'m';
                }
                $accSummary = implode(' ', $parts);
            }

            $rows[] = [
                'student_id' => $student->id,
                'student_number' => (string) ($student->student_number ?? ''),
                'student_name_en' => $nameEn !== '' ? $nameEn : "Student #{$student->id}",
                'student_name_ar' => $nameAr !== '' ? $nameAr : ($nameEn !== '' ? $nameEn : "Student #{$student->id}"),
                'attempt_id' => $latestAttempt?->id,
                'attempt_number' => $latestAttempt?->attempt_number,
                'status' => $state,
                'is_disconnected' => $isDisconnected,
                'started_at' => $latestAttempt?->started_at?->toIso8601String(),
                'deadline_at' => $latestAttempt?->deadline_at?->toIso8601String(),
                'submitted_at' => $latestAttempt?->submitted_at?->toIso8601String(),
                'pending_sync_at' => $latestAttempt?->pending_sync_at?->toIso8601String(),
                'local_finalized_at' => $latestAttempt?->local_finalized_at?->toIso8601String(),
                'extra_time_minutes' => $latestAttempt !== null ? $latestAttempt->extra_time_minutes : 0,
                'remaining_seconds' => $remainingSeconds,
                'answered_count' => $latestAttempt !== null ? ($answerCounts[$latestAttempt->id] ?? 0) : 0,
                'warning_count' => $latestAttempt !== null ? $latestAttempt->warning_count : 0,
                'flagged_for_review' => $latestAttempt !== null && (bool) $latestAttempt->flagged_for_review,
                'last_event_type' => $latestEvent?->event_type,
                'last_event_at' => $latestEvent?->created_at?->toIso8601String(),
                'event_timeline' => $latestAttempt !== null ? array_reverse($eventTimelines[$latestAttempt->id] ?? []) : [],
                'has_accommodation' => $accommodation !== null,
                'accommodation_summary' => $accSummary,
                'invalidation_reason' => $latestAttempt?->invalidation_reason,
                'reopen_reason' => $latestAttempt?->reopen_reason,
            ];
        }

        return [
            'exam_id' => $exam->id,
            'server_time' => $now->toIso8601String(),
            'counts' => $counts,
            'students' => $rows,
        ];
    }

    /**
     * Audited time extension on an in-progress attempt.
     */
    public function extendTime(ExamAttempt $attempt, int $minutes, string $reason, User $actor): ExamAttempt
    {
        $exam = $attempt->exam()->firstOrFail();
        abort_unless($this->scopeService->canAccessExam($actor, $exam), 403);

        if ($minutes < 1 || $minutes > 240) {
            throw ValidationException::withMessages([
                'minutes' => 'Extension minutes must be between 1 and 240.',
            ]);
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'reason' => 'A reason is required to extend exam time.',
            ]);
        }

        if ($attempt->status !== AttemptLifecycleStatus::InProgress) {
            throw ValidationException::withMessages([
                'attempt' => 'Only in-progress attempts can have their time extended.',
            ]);
        }

        return DB::transaction(function () use ($attempt, $minutes, $cleanReason, $actor): ExamAttempt {
            /** @var ExamAttempt $locked */
            $locked = ExamAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            $baseDeadline = $locked->deadline_at ?? Carbon::now();
            $newDeadline = $baseDeadline->copy()->addMinutes($minutes);

            $locked->deadline_at = $newDeadline;
            $locked->extra_time_minutes = $locked->extra_time_minutes + $minutes;
            $locked->save();

            $this->attemptMachine->recordEvent(
                attempt: $locked,
                eventType: ExamAttemptEvent::EVENT_EXTENDED,
                actor: $actor,
                payload: [
                    'added_minutes' => $minutes,
                    'total_extra_time_minutes' => $locked->extra_time_minutes,
                    'new_deadline_at' => $newDeadline->toIso8601String(),
                    'reason' => $cleanReason,
                ],
            );

            return $locked->refresh();
        });
    }

    /**
     * Audited invalidation of an attempt.
     */
    public function invalidateAttempt(ExamAttempt $attempt, string $reason, User $actor): ExamAttempt
    {
        $exam = $attempt->exam()->firstOrFail();
        abort_unless($this->scopeService->canAccessExam($actor, $exam), 403);

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'reason' => 'A reason is required to invalidate an attempt.',
            ]);
        }

        if ($attempt->status === AttemptLifecycleStatus::Invalidated) {
            return $attempt;
        }

        return DB::transaction(function () use ($attempt, $cleanReason, $actor): ExamAttempt {
            /** @var ExamAttempt $locked */
            $locked = ExamAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            $this->attemptMachine->transition(
                attempt: $locked,
                to: AttemptLifecycleStatus::Invalidated,
                actor: $actor,
                reason: $cleanReason,
            );

            return $locked->refresh();
        });
    }

    /**
     * Audited reopen: creates a new in_progress attempt with incremented attempt_number,
     * stores reopen_reason, and logs `reopened` event.
     */
    public function reopenAttempt(ExamAttempt $attempt, string $reason, User $actor): ExamAttempt
    {
        $exam = $attempt->exam()->firstOrFail();
        abort_unless($this->scopeService->canAccessExam($actor, $exam), 403);

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'reason' => 'A reason is required to reopen an attempt.',
            ]);
        }

        $student = $attempt->student()->firstOrFail();

        return DB::transaction(function () use ($exam, $attempt, $student, $cleanReason, $actor): ExamAttempt {
            $now = Carbon::now();
            $deadlineInfo = $this->engineService->calculateServerDeadline($exam, $student, $now);

            $maxAttemptNumber = (int) ExamAttempt::query()
                ->where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->max('attempt_number');

            $newAttempt = ExamAttempt::query()->create([
                'exam_id' => $exam->id,
                'student_id' => $student->id,
                'attempt_number' => $maxAttemptNumber + 1,
                'status' => AttemptLifecycleStatus::InProgress,
                'started_at' => $now,
                'deadline_at' => $deadlineInfo['deadline_at'],
                'extra_time_minutes' => $deadlineInfo['extra_time_minutes'],
                'random_seed' => random_int(1, 2147483647),
                'last_sequence_number' => 0,
                'reopen_reason' => $cleanReason,
            ]);

            $this->attemptMachine->recordEvent(
                attempt: $newAttempt,
                eventType: ExamAttemptEvent::EVENT_REOPENED,
                actor: $actor,
                payload: [
                    'reopened_from_attempt_id' => $attempt->id,
                    'reason' => $cleanReason,
                    'deadline_at' => $deadlineInfo['deadline_at']->toIso8601String(),
                ],
            );

            $this->attemptMachine->recordEvent(
                attempt: $attempt,
                eventType: ExamAttemptEvent::EVENT_REOPENED,
                actor: $actor,
                payload: [
                    'new_attempt_id' => $newAttempt->id,
                    'reason' => $cleanReason,
                ],
            );

            return $newAttempt->refresh();
        });
    }

    /**
     * @return list<int>
     */
    private function collectTargetedStudentIds(Exam $exam): array
    {
        $ids = [];

        $participationIds = ExamParticipation::query()
            ->where('exam_id', $exam->id)
            ->pluck('student_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $ids = array_merge($ids, $participationIds);

        $seatIds = ExamSeatAllocation::query()
            ->where('exam_id', $exam->id)
            ->pluck('student_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $ids = array_merge($ids, $seatIds);

        $attemptIds = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->pluck('student_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $ids = array_merge($ids, $attemptIds);

        $targetClassIds = $exam->targetClasses()
            ->pluck('school_classes.id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $enrolledIds = StudentEnrollment::query()
            ->where('academic_year_id', $exam->academic_year_id)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->when($targetClassIds !== [], static fn ($q) => $q->whereIn('school_class_id', $targetClassIds))
            ->when($targetClassIds === [], static fn ($q) => $q->where('grade_level_id', $exam->grade_level_id)->where('branch_id', $exam->branch_id))
            ->pluck('student_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $ids = array_merge($ids, $enrolledIds);

        return array_values(array_unique($ids));
    }
}
