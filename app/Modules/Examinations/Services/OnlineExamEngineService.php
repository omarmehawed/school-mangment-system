<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use App\Models\User;
use App\Modules\Examinations\Enums\AttemptLifecycleStatus;
use App\Modules\Examinations\Enums\ExamDeliveryMode;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Enums\ExamParticipationStatus;
use App\Modules\Examinations\Jobs\AutoGradeExamAttemptJob;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamAccommodation;
use App\Modules\Examinations\Models\ExamAttempt;
use App\Modules\Examinations\Models\ExamAttemptAnswer;
use App\Modules\Examinations\Models\ExamAttemptEvent;
use App\Modules\Examinations\Models\ExaminationSetting;
use App\Modules\Examinations\Models\ExamPaperVersion;
use App\Modules\Examinations\Models\ExamParticipation;
use App\Modules\Examinations\Models\ExamSeatAllocation;
use App\Modules\Examinations\StateMachines\AttemptLifecycleMachine;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Core Stage 13B Online Examination Engine:
 * - Student eligibility checks (delivery_mode=online, targetClasses/seat, ready/in_progress, window, participation, attempts_allowed)
 * - Accommodation extra time & server-side deadline calculation
 * - Deterministic seeded randomization (Mt19937) with strict answer-key stripping
 * - Atomic conditional upsert autosave with grace-period enforcement
 * - Idempotent submission & AutoGradeExamAttemptJob dispatch
 * - Light activity logging (disconnected, reconnected, optional focus_lost)
 */
final class OnlineExamEngineService
{
    /**
     * Documented offline-reconnection sync grace window (seconds) after server deadline_at
     * when the student finalized locally before the deadline while offline.
     */
    public const int OFFLINE_SYNC_GRACE_SECONDS = 300;

    public function __construct(
        private readonly AttemptLifecycleMachine $attemptMachine,
    ) {}

    public function resolveStudentForUser(User $user): ?Student
    {
        return Student::query()->where('user_id', $user->id)->first();
    }

    public function resolveSettings(Exam $exam): ExaminationSetting
    {
        $setting = ExaminationSetting::query()
            ->where('branch_id', $exam->branch_id)
            ->orWhereNull('branch_id')
            ->orderByRaw('branch_id IS NULL')
            ->first();

        if ($setting !== null) {
            return $setting;
        }

        $default = new ExaminationSetting;
        $default->autosave_grace_seconds = 15;
        $default->focus_loss_logging_enabled = false;

        return $default;
    }

    public function activeAccommodationForStudent(int $studentId): ?ExamAccommodation
    {
        return ExamAccommodation::query()
            ->where('student_id', $studentId)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Calculates extra time minutes from a student's active ExamAccommodation (multiplier + fixed minutes).
     */
    public function calculateExtraTimeMinutes(Exam $exam, Student $student): int
    {
        $accommodation = $this->activeAccommodationForStudent($student->id);
        if ($accommodation === null) {
            return 0;
        }

        $baseDuration = max(0, $exam->duration_minutes);
        $multiplierExtra = 0;

        if ($accommodation->extra_time_multiplier !== null) {
            $multiplier = (float) $accommodation->extra_time_multiplier;
            if ($multiplier > 1.0) {
                $multiplierExtra = (int) ceil($baseDuration * ($multiplier - 1.0));
            }
        }

        $fixedExtra = max(0, (int) ($accommodation->extra_time_minutes ?? 0));

        return max(0, $multiplierExtra + $fixedExtra);
    }

    /**
     * Computes server-side extra_time_minutes and deadline_at (never trusts client clock).
     *
     * @return array{extra_time_minutes: int, deadline_at: Carbon}
     */
    public function calculateServerDeadline(Exam $exam, Student $student, ?Carbon $startedAt = null): array
    {
        $start = ($startedAt ?? Carbon::now())->copy();
        $extraMinutes = $this->calculateExtraTimeMinutes($exam, $student);
        $deadline = $start->copy()->addMinutes(max(1, $exam->duration_minutes) + $extraMinutes);

        return [
            'extra_time_minutes' => $extraMinutes,
            'deadline_at' => $deadline,
        ];
    }

    /**
     * Checks whether a student is eligible to take an online exam right now.
     *
     * @return array{
     *     eligible: bool,
     *     reason: string|null,
     *     attempts_used: int,
     *     attempts_remaining: int,
     *     active_attempt_id: int|null,
     *     has_approved_paper: bool
     * }
     */
    public function checkEligibility(Exam $exam, Student $student): array
    {
        $now = Carbon::now();

        $activeAttempt = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->where('status', AttemptLifecycleStatus::InProgress->value)
            ->orderByDesc('attempt_number')
            ->first();

        $nonInvalidatedCount = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->where('status', '!=', AttemptLifecycleStatus::Invalidated->value)
            ->count();

        $attemptsAllowed = max(1, $exam->attempts_allowed);
        $attemptsRemaining = max(0, $attemptsAllowed - $nonInvalidatedCount);
        $hasApprovedPaper = $this->approvedPaperVersion($exam) !== null;

        if ($exam->delivery_mode !== ExamDeliveryMode::Online) {
            return $this->eligibilityResult(false, 'not_online_exam', $nonInvalidatedCount, $attemptsRemaining, $activeAttempt?->id, $hasApprovedPaper);
        }

        if (! in_array($exam->status, [ExamLifecycleStatus::Ready, ExamLifecycleStatus::InProgress], true)) {
            return $this->eligibilityResult(false, 'exam_not_active', $nonInvalidatedCount, $attemptsRemaining, $activeAttempt?->id, $hasApprovedPaper);
        }

        if ($exam->window_start_at !== null && $now->lt($exam->window_start_at)) {
            return $this->eligibilityResult(false, 'window_not_started', $nonInvalidatedCount, $attemptsRemaining, $activeAttempt?->id, $hasApprovedPaper);
        }

        if ($exam->window_end_at !== null && $now->gt($exam->window_end_at)) {
            return $this->eligibilityResult(false, 'window_ended', $nonInvalidatedCount, $attemptsRemaining, $activeAttempt?->id, $hasApprovedPaper);
        }

        if (! $this->isStudentEnrolledOrAllocated($exam, $student)) {
            return $this->eligibilityResult(false, 'not_enrolled', $nonInvalidatedCount, $attemptsRemaining, $activeAttempt?->id, $hasApprovedPaper);
        }

        $participation = ExamParticipation::query()
            ->where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if ($participation !== null && in_array($participation->status, [
            ExamParticipationStatus::Withdrawn,
            ExamParticipationStatus::Cancelled,
        ], true)) {
            return $this->eligibilityResult(false, 'participation_excluded', $nonInvalidatedCount, $attemptsRemaining, $activeAttempt?->id, $hasApprovedPaper);
        }

        if (! $hasApprovedPaper) {
            return $this->eligibilityResult(false, 'paper_not_approved', $nonInvalidatedCount, $attemptsRemaining, $activeAttempt?->id, false);
        }

        if ($activeAttempt === null && $nonInvalidatedCount >= $attemptsAllowed) {
            return $this->eligibilityResult(false, 'attempts_exhausted', $nonInvalidatedCount, 0, null, true);
        }

        return $this->eligibilityResult(true, null, $nonInvalidatedCount, $attemptsRemaining, $activeAttempt?->id, true);
    }

    /**
     * Lists ONLY eligible online exams for a student (delivery_mode=online, ready/in_progress,
     * inside window, active enrollment in targetClasses or seat allocation, participation not
     * withdrawn/cancelled, and non-invalidated attempts < attempts_allowed or an active in_progress attempt).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function eligibleExamsForStudent(Student $student): Collection
    {
        $now = Carbon::now();

        $activeEnrollments = StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->get(['academic_year_id', 'school_class_id', 'grade_level_id', 'branch_id']);

        $allocatedExamIds = ExamSeatAllocation::query()
            ->where('student_id', $student->id)
            ->pluck('exam_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $candidateExams = Exam::query()
            ->with(['subject', 'gradeLevel', 'targetClasses:id'])
            ->where('delivery_mode', ExamDeliveryMode::Online->value)
            ->whereIn('status', [ExamLifecycleStatus::Ready->value, ExamLifecycleStatus::InProgress->value])
            ->where(static function ($q) use ($now): void {
                $q->whereNull('window_start_at')->orWhere('window_start_at', '<=', $now);
            })
            ->where(static function ($q) use ($now): void {
                $q->whereNull('window_end_at')->orWhere('window_end_at', '>=', $now);
            })
            ->orderBy('window_start_at')
            ->orderBy('id')
            ->get();

        $results = collect();

        foreach ($candidateExams as $exam) {
            $isAllocated = in_array($exam->id, $allocatedExamIds, true);
            $isEnrolled = $this->matchesActiveEnrollment($exam, $activeEnrollments);

            if (! $isAllocated && ! $isEnrolled) {
                continue;
            }

            $eligibility = $this->checkEligibility($exam, $student);
            if (! $eligibility['eligible']) {
                continue;
            }

            $extraMinutes = $this->calculateExtraTimeMinutes($exam, $student);

            $latestAttempt = ExamAttempt::query()
                ->where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->orderByDesc('attempt_number')
                ->first();

            $results->push([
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
                'status' => $exam->status->value,
                'instructions' => $exam->instructions,
                'attempts_used' => $eligibility['attempts_used'],
                'attempts_remaining' => $eligibility['attempts_remaining'],
                'active_attempt_id' => $eligibility['active_attempt_id'],
                'latest_attempt_status' => $latestAttempt?->status->value,
                'can_start' => true,
                'has_approved_paper' => $eligibility['has_approved_paper'],
            ]);
        }

        return $results;
    }

    /**
     * Starts a new online exam attempt or resumes an existing in_progress attempt.
     */
    public function startOrResumeAttempt(
        Exam $exam,
        Student $student,
        User $actor,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): ExamAttempt {
        return DB::transaction(function () use ($exam, $student, $actor, $ipAddress, $userAgent): ExamAttempt {
            /** @var ExamAttempt|null $existingInProgress */
            $existingInProgress = ExamAttempt::query()
                ->where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->where('status', AttemptLifecycleStatus::InProgress->value)
                ->lockForUpdate()
                ->orderByDesc('attempt_number')
                ->first();

            if ($existingInProgress !== null) {
                return $existingInProgress;
            }

            $eligibility = $this->checkEligibility($exam, $student);
            if (! $eligibility['eligible']) {
                throw ValidationException::withMessages([
                    'exam' => $this->eligibilityErrorMessage($eligibility['reason']),
                ]);
            }

            $now = Carbon::now();
            $deadlineInfo = $this->calculateServerDeadline($exam, $student, $now);

            $maxAttemptNumber = (int) ExamAttempt::query()
                ->where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->max('attempt_number');

            $attempt = ExamAttempt::query()->create([
                'exam_id' => $exam->id,
                'student_id' => $student->id,
                'attempt_number' => $maxAttemptNumber + 1,
                'status' => AttemptLifecycleStatus::NotStarted,
                'deadline_at' => $deadlineInfo['deadline_at'],
                'extra_time_minutes' => $deadlineInfo['extra_time_minutes'],
                'random_seed' => random_int(1, 2147483647),
                'last_sequence_number' => 0,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 500) : null,
            ]);

            $this->attemptMachine->transition(
                attempt: $attempt,
                to: AttemptLifecycleStatus::InProgress,
                actor: $actor,
                payload: [
                    'deadline_at' => $deadlineInfo['deadline_at']->toIso8601String(),
                    'extra_time_minutes' => $deadlineInfo['extra_time_minutes'],
                ],
            );

            // Mark participation present if an expected row exists
            ExamParticipation::query()
                ->where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->where('status', ExamParticipationStatus::Expected->value)
                ->update([
                    'status' => ExamParticipationStatus::Present->value,
                    'recorded_at' => $now,
                ]);

            return $attempt->refresh();
        });
    }

    /**
     * Builds the deterministically shuffled paper for an ExamAttempt using Mt19937($attempt->random_seed)
     * from the approved frozen_snapshot, STRIPPING all answer keys (`is_correct`, `exact_match_answer`,
     * `explanation`, and solution keys inside `extensible_meta`) so answers NEVER reach the student client.
     *
     * @return array{
     *     exam_id: int,
     *     version_number: int,
     *     total_points: float,
     *     sections: list<array<string, mixed>>
     * }
     */
    public function buildShuffledPaperForAttempt(ExamAttempt $attempt): array
    {
        $exam = $attempt->exam()->firstOrFail();
        $approved = $this->approvedPaperVersion($exam);

        if ($approved === null || ! is_array($approved->frozen_snapshot)) {
            return [
                'exam_id' => $exam->id,
                'version_number' => 0,
                'total_points' => 0.0,
                'sections' => [],
            ];
        }

        $randomizer = new Randomizer(new Mt19937($attempt->random_seed));
        $rawSections = is_array($approved->frozen_snapshot['sections'] ?? null)
            ? $approved->frozen_snapshot['sections']
            : [];

        $shuffledSections = [];

        foreach ($rawSections as $sIdx => $section) {
            if (! is_array($section)) {
                continue;
            }

            $rawItems = is_array($section['items'] ?? null) ? array_values($section['items']) : [];
            $shouldShuffleQuestions = (bool) $exam->shuffle_questions;
            $shouldShuffleOptions = (bool) $exam->shuffle_options;
            $shuffledItems = ($shouldShuffleQuestions && $rawItems !== []) ? $randomizer->shuffleArray($rawItems) : $rawItems;

            $sanitizedItems = [];
            foreach ($shuffledItems as $iIdx => $item) {
                if (! is_array($item)) {
                    continue;
                }

                $rawOptions = is_array($item['options'] ?? null) ? array_values($item['options']) : [];
                $shuffledOptions = ($shouldShuffleOptions && $rawOptions !== []) ? $randomizer->shuffleArray($rawOptions) : $rawOptions;

                $sanitizedOptions = [];
                foreach ($shuffledOptions as $oIdx => $opt) {
                    if (! is_array($opt)) {
                        continue;
                    }
                    // Strictly strip `is_correct`
                    $sanitizedOptions[] = [
                        'id' => (int) ($opt['id'] ?? 0),
                        'text' => (string) ($opt['text'] ?? ''),
                        'display_order' => $oIdx + 1,
                    ];
                }

                // For matching questions, expose lefts and deterministically shuffled rights without leaking solved pairs
                $matching = null;
                $meta = is_array($item['extensible_meta'] ?? null) ? $item['extensible_meta'] : [];
                if (($item['type'] ?? '') === 'matching' && is_array($meta['pairs'] ?? null) && $meta['pairs'] !== []) {
                    $lefts = [];
                    $rights = [];
                    foreach ($meta['pairs'] as $pair) {
                        if (is_array($pair) && isset($pair['left'], $pair['right'])) {
                            $lefts[] = (string) $pair['left'];
                            $rights[] = (string) $pair['right'];
                        }
                    }
                    $matching = [
                        'lefts' => $lefts,
                        'rights' => $rights !== [] ? $randomizer->shuffleArray($rights) : [],
                    ];
                }

                $tags = [];
                if (is_array($item['tags'] ?? null)) {
                    foreach ($item['tags'] as $tag) {
                        if (is_array($tag)) {
                            $tags[] = [
                                'id' => (int) ($tag['id'] ?? 0),
                                'name' => (string) ($tag['name'] ?? ''),
                            ];
                        }
                    }
                }

                // Strictly strip `exact_match_answer`, `explanation`, and raw answer-bearing `extensible_meta`
                $sanitizedItems[] = [
                    'order' => $iIdx + 1,
                    'question_id' => (int) ($item['question_id'] ?? 0),
                    'type' => (string) ($item['type'] ?? ''),
                    'difficulty' => (string) ($item['difficulty'] ?? 'medium'),
                    'text' => (string) ($item['text'] ?? ''),
                    'points' => (float) ($item['points'] ?? 0),
                    'options' => $sanitizedOptions,
                    'matching' => $matching,
                    'tags' => $tags,
                ];
            }

            $shuffledSections[] = [
                'order' => (int) ($section['order'] ?? ($sIdx + 1)),
                'title' => (string) ($section['title'] ?? 'Section '.($sIdx + 1)),
                'instructions' => isset($section['instructions']) ? (string) $section['instructions'] : null,
                'items' => $sanitizedItems,
            ];
        }

        return [
            'exam_id' => $exam->id,
            'version_number' => $approved->version_number,
            'total_points' => (float) $approved->total_points,
            'sections' => $shuffledSections,
        ];
    }

    /**
     * Atomic conditional upsert autosave (Addendum #7).
     * Rejects with 422 (`deadline_exceeded`) if past `deadline_at + autosave_grace_seconds`
     * or if the attempt is not `in_progress`.
     * Updates ONLY IF `sequence_number < $sequenceNumber` so stale/duplicate/out-of-order
     * requests NEVER overwrite newer answers (works cleanly on both SQLite and MySQL).
     *
     * @return array{
     *     accepted: bool,
     *     server_remaining_seconds: int,
     *     current_sequence: int,
     *     saved_at: string
     * }
     */
    public function saveAnswer(
        ExamAttempt $attempt,
        int $questionId,
        mixed $answerPayload,
        int $sequenceNumber,
        bool $flaggedForReview = false,
        ?User $actor = null,
    ): array {
        $exam = $attempt->exam()->firstOrFail();
        $settings = $this->resolveSettings($exam);
        $now = Carbon::now();

        $graceDeadline = $attempt->deadline_at?->copy()->addSeconds(max(0, $settings->autosave_grace_seconds));

        if ($attempt->status !== AttemptLifecycleStatus::InProgress || ($graceDeadline !== null && $now->gt($graceDeadline))) {
            throw ValidationException::withMessages([
                'deadline_exceeded' => 'The exam attempt deadline has passed or the attempt is no longer in progress.',
            ]);
        }

        $paperQuestionIds = $this->approvedPaperQuestionIds($exam);
        if ($paperQuestionIds !== [] && ! in_array($questionId, $paperQuestionIds, true)) {
            throw ValidationException::withMessages([
                'question_id' => 'This question does not belong to the approved exam paper.',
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

        return DB::transaction(function () use ($attempt, $questionId, $encodedPayload, $sequenceNumber, $flaggedForReview, $actor, $now): array {
            // 1. Atomic conditional update when existing row has strictly lower sequence_number
            $updated = DB::table('exam_attempt_answers')
                ->where('exam_attempt_id', $attempt->id)
                ->where('question_id', $questionId)
                ->where('sequence_number', '<', $sequenceNumber)
                ->update([
                    'answer_payload' => $encodedPayload,
                    'sequence_number' => $sequenceNumber,
                    'flagged_for_review' => $flaggedForReview,
                    'saved_at' => $now,
                    'updated_at' => $now,
                ]);

            $accepted = $updated > 0;

            if (! $accepted) {
                // 2. Insert if missing (race-safe on both SQLite and MySQL)
                $inserted = DB::table('exam_attempt_answers')->insertOrIgnore([
                    'exam_attempt_id' => $attempt->id,
                    'question_id' => $questionId,
                    'answer_payload' => $encodedPayload,
                    'sequence_number' => $sequenceNumber,
                    'flagged_for_review' => $flaggedForReview,
                    'saved_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if ($inserted > 0) {
                    $accepted = true;
                } else {
                    // 3. Concurrent insert may have won the race; retry conditional update once
                    $retried = DB::table('exam_attempt_answers')
                        ->where('exam_attempt_id', $attempt->id)
                        ->where('question_id', $questionId)
                        ->where('sequence_number', '<', $sequenceNumber)
                        ->update([
                            'answer_payload' => $encodedPayload,
                            'sequence_number' => $sequenceNumber,
                            'flagged_for_review' => $flaggedForReview,
                            'saved_at' => $now,
                            'updated_at' => $now,
                        ]);

                    $accepted = $retried > 0;
                }
            }

            // Monotonically advance exam_attempts.last_sequence_number
            DB::table('exam_attempts')
                ->where('id', $attempt->id)
                ->where('last_sequence_number', '<', $sequenceNumber)
                ->update([
                    'last_sequence_number' => $sequenceNumber,
                    'updated_at' => $now,
                ]);

            if ($accepted) {
                $this->attemptMachine->recordEvent(
                    attempt: $attempt,
                    eventType: ExamAttemptEvent::EVENT_AUTOSAVED,
                    actor: $actor,
                    payload: [
                        'question_id' => $questionId,
                        'sequence_number' => $sequenceNumber,
                        'flagged_for_review' => $flaggedForReview,
                    ],
                );
            }

            /** @var ExamAttemptAnswer|null $currentAnswer */
            $currentAnswer = ExamAttemptAnswer::query()
                ->where('exam_attempt_id', $attempt->id)
                ->where('question_id', $questionId)
                ->first();

            $remainingSeconds = $attempt->deadline_at !== null
                ? max(0, (int) $now->diffInSeconds($attempt->deadline_at, false))
                : 0;

            return [
                'accepted' => $accepted,
                'server_remaining_seconds' => $remainingSeconds,
                'current_sequence' => $currentAnswer !== null ? (int) $currentAnswer->sequence_number : $sequenceNumber,
                'saved_at' => ($currentAnswer !== null && $currentAnswer->saved_at !== null ? $currentAnswer->saved_at : $now)->toIso8601String(),
            ];
        }, 5);
    }

    /**
     * Idempotent attempt submission: if already submitted/auto_submitted/graded, returns safely.
     * Otherwise transitions in_progress -> submitted via AttemptLifecycleMachine and dispatches
     * AutoGradeExamAttemptJob.
     */
    public function submitAttempt(ExamAttempt $attempt, ?User $actor = null): ExamAttempt
    {
        if (in_array($attempt->status, [
            AttemptLifecycleStatus::Submitted,
            AttemptLifecycleStatus::AutoSubmitted,
            AttemptLifecycleStatus::Graded,
        ], true)) {
            return $attempt;
        }

        if ($attempt->status !== AttemptLifecycleStatus::InProgress) {
            throw ValidationException::withMessages([
                'attempt' => sprintf('Cannot submit an attempt in "%s" status.', $attempt->status->value),
            ]);
        }

        $shouldDispatch = DB::transaction(function () use ($attempt, $actor): bool {
            /** @var ExamAttempt $locked */
            $locked = ExamAttempt::query()
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($locked->status, [
                AttemptLifecycleStatus::Submitted,
                AttemptLifecycleStatus::AutoSubmitted,
                AttemptLifecycleStatus::Graded,
            ], true)) {
                return false;
            }

            $this->attemptMachine->transition(
                attempt: $locked,
                to: AttemptLifecycleStatus::Submitted,
                actor: $actor,
            );

            return true;
        });

        if ($shouldDispatch) {
            AutoGradeExamAttemptJob::dispatch($attempt->id);
        }

        return $attempt->refresh();
    }

    /**
     * Offline-submission sync endpoint backing logic:
     * - Validates attempt state (idempotent if already submitted/auto_submitted/graded)
     * - Validates deadline + documented grace window (OFFLINE_SYNC_GRACE_SECONDS)
     * - Applies only strictly newer monotonic sequence_number answers idempotently
     * - Marks attempt submitted cleanly and dispatches AutoGradeExamAttemptJob when $finalize is true
     *
     * @param  list<array{question_id: int, answer_payload?: mixed, sequence_number: int, flagged_for_review?: bool}>  $queuedAnswers
     * @return array{
     *     attempt_id: int,
     *     status: string,
     *     synced_count: int,
     *     skipped_stale_count: int,
     *     last_sequence_number: int,
     *     submitted_at: string|null,
     *     local_finalized_at: string|null,
     *     server_time: string
     * }
     */
    public function syncOfflineSubmission(
        ExamAttempt $attempt,
        array $queuedAnswers,
        ?string $localFinalizedAt = null,
        bool $finalize = true,
        ?User $actor = null,
    ): array {
        $now = Carbon::now();

        if (in_array($attempt->status, [
            AttemptLifecycleStatus::Submitted,
            AttemptLifecycleStatus::AutoSubmitted,
            AttemptLifecycleStatus::Graded,
        ], true)) {
            return [
                'attempt_id' => $attempt->id,
                'status' => $attempt->status->value,
                'synced_count' => 0,
                'skipped_stale_count' => count($queuedAnswers),
                'last_sequence_number' => $attempt->last_sequence_number,
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                'local_finalized_at' => $attempt->local_finalized_at?->toIso8601String(),
                'server_time' => $now->toIso8601String(),
            ];
        }

        if ($attempt->status !== AttemptLifecycleStatus::InProgress) {
            throw ValidationException::withMessages([
                'attempt' => sprintf('Cannot sync offline answers for an attempt in "%s" status.', $attempt->status->value),
            ]);
        }

        $exam = $attempt->exam()->firstOrFail();
        $settings = $this->resolveSettings($exam);
        $autosaveGrace = max(0, $settings->autosave_grace_seconds);
        $offlineSyncGrace = max(self::OFFLINE_SYNC_GRACE_SECONDS, $autosaveGrace);

        $parsedLocalFinalized = $localFinalizedAt !== null && trim($localFinalizedAt) !== ''
            ? Carbon::parse($localFinalizedAt)
            : null;

        if ($attempt->deadline_at !== null) {
            $maxSyncDeadline = $attempt->deadline_at->copy()->addSeconds($offlineSyncGrace);
            if ($now->gt($maxSyncDeadline)) {
                throw ValidationException::withMessages([
                    'deadline_exceeded' => 'The offline sync grace window has expired for this attempt.',
                ]);
            }

            if ($parsedLocalFinalized !== null && $parsedLocalFinalized->gt($attempt->deadline_at->copy()->addSeconds($autosaveGrace))) {
                throw ValidationException::withMessages([
                    'local_finalized_at' => 'The local finalization timestamp exceeds the allowed exam deadline grace window.',
                ]);
            }
        }

        $paperQuestionIds = $this->approvedPaperQuestionIds($exam);

        // Sort by sequence_number ascending so queued edits apply deterministically
        usort($queuedAnswers, static fn (array $a, array $b): int => ((int) $a['sequence_number']) <=> ((int) $b['sequence_number']));

        $result = DB::transaction(function () use (
            $attempt,
            $queuedAnswers,
            $paperQuestionIds,
            $parsedLocalFinalized,
            $finalize,
            $actor,
            $now,
        ): array {
            /** @var ExamAttempt $locked */
            $locked = ExamAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, [
                AttemptLifecycleStatus::Submitted,
                AttemptLifecycleStatus::AutoSubmitted,
                AttemptLifecycleStatus::Graded,
            ], true)) {
                return [
                    'synced_count' => 0,
                    'skipped_stale_count' => count($queuedAnswers),
                    'should_dispatch' => false,
                ];
            }

            $syncedCount = 0;
            $skippedStaleCount = 0;
            $highestSeq = $locked->last_sequence_number;

            foreach ($queuedAnswers as $item) {
                $questionId = (int) $item['question_id'];
                $seq = (int) $item['sequence_number'];
                $flagged = (bool) ($item['flagged_for_review'] ?? false);

                if ($paperQuestionIds !== [] && ! in_array($questionId, $paperQuestionIds, true)) {
                    $skippedStaleCount++;

                    continue;
                }

                $rawPayload = $item['answer_payload'] ?? null;
                $normalizedPayload = match (true) {
                    is_array($rawPayload) => $rawPayload,
                    $rawPayload === null => null,
                    default => ['value' => $rawPayload],
                };
                $encodedPayload = $normalizedPayload !== null
                    ? json_encode($normalizedPayload, JSON_THROW_ON_ERROR)
                    : null;

                $updated = DB::table('exam_attempt_answers')
                    ->where('exam_attempt_id', $locked->id)
                    ->where('question_id', $questionId)
                    ->where('sequence_number', '<', $seq)
                    ->update([
                        'answer_payload' => $encodedPayload,
                        'sequence_number' => $seq,
                        'flagged_for_review' => $flagged,
                        'saved_at' => $now,
                        'updated_at' => $now,
                    ]);

                $accepted = $updated > 0;
                if (! $accepted) {
                    $inserted = DB::table('exam_attempt_answers')->insertOrIgnore([
                        'exam_attempt_id' => $locked->id,
                        'question_id' => $questionId,
                        'answer_payload' => $encodedPayload,
                        'sequence_number' => $seq,
                        'flagged_for_review' => $flagged,
                        'saved_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $accepted = $inserted > 0;
                }

                if ($accepted) {
                    $syncedCount++;
                    if ($seq > $highestSeq) {
                        $highestSeq = $seq;
                    }
                } else {
                    $skippedStaleCount++;
                }
            }

            if ($highestSeq > $locked->last_sequence_number) {
                $locked->last_sequence_number = $highestSeq;
            }
            if ($parsedLocalFinalized !== null) {
                $locked->local_finalized_at = $parsedLocalFinalized;
            }
            $locked->pending_sync_at = null;
            $locked->save();

            $this->attemptMachine->recordEvent(
                attempt: $locked,
                eventType: ExamAttemptEvent::EVENT_OFFLINE_SYNCED,
                actor: $actor,
                payload: [
                    'synced_count' => $syncedCount,
                    'skipped_stale_count' => $skippedStaleCount,
                    'local_finalized_at' => $parsedLocalFinalized?->toIso8601String(),
                    'finalized' => $finalize,
                ],
            );

            $shouldDispatch = false;
            if ($finalize && $locked->status === AttemptLifecycleStatus::InProgress) {
                $this->attemptMachine->transition(
                    attempt: $locked,
                    to: AttemptLifecycleStatus::Submitted,
                    actor: $actor,
                    payload: [
                        'synced_offline' => true,
                        'local_finalized_at' => $parsedLocalFinalized?->toIso8601String(),
                    ],
                );
                $shouldDispatch = true;
            }

            return [
                'synced_count' => $syncedCount,
                'skipped_stale_count' => $skippedStaleCount,
                'should_dispatch' => $shouldDispatch,
            ];
        }, 5);

        if ($result['should_dispatch']) {
            AutoGradeExamAttemptJob::dispatch($attempt->id);
        }

        $refreshed = $attempt->refresh();

        return [
            'attempt_id' => $refreshed->id,
            'status' => $refreshed->status->value,
            'synced_count' => $result['synced_count'],
            'skipped_stale_count' => $result['skipped_stale_count'],
            'last_sequence_number' => $refreshed->last_sequence_number,
            'submitted_at' => $refreshed->submitted_at?->toIso8601String(),
            'local_finalized_at' => $refreshed->local_finalized_at?->toIso8601String(),
            'server_time' => $now->toIso8601String(),
        ];
    }

    /**
     * Records technically observable browser events & connectivity telemetry.
     * - Applies configurable warning policy (`warnings_enabled`, `max_warnings`, `warning_action`)
     *   ONLY for monitoring violation events (`fullscreen_exit`, `visibility_change`, `tab_switch`,
     *   `page_blur`, `copy_attempt`, `paste_attempt`, `external_link_attempt`).
     * - NEVER treats `disconnected`, `reconnected`, or offline sync as cheating.
     *
     * @param  array<string, mixed>  $payload
     * @return array{
     *     logged: bool,
     *     event_type: string,
     *     warning_count: int,
     *     max_warnings: int,
     *     warnings_enabled: bool,
     *     warning_action: string,
     *     warning_issued: bool,
     *     flagged_for_review: bool,
     *     auto_submitted: bool,
     *     attempt_status: string,
     *     server_time: string
     * }
     */
    public function recordMonitoringEvent(
        ExamAttempt $attempt,
        string $eventType,
        ?User $actor = null,
        array $payload = [],
    ): array {
        $allowed = array_merge(
            [
                ExamAttemptEvent::EVENT_DISCONNECTED,
                ExamAttemptEvent::EVENT_RECONNECTED,
                ExamAttemptEvent::EVENT_FOCUS_LOST,
            ],
            ExamAttemptEvent::MONITORING_VIOLATION_EVENTS,
        );

        if (! in_array($eventType, $allowed, true)) {
            throw ValidationException::withMessages([
                'event_type' => 'Unsupported client event type.',
            ]);
        }

        $exam = $attempt->exam()->firstOrFail();
        $now = Carbon::now();

        if ($eventType === ExamAttemptEvent::EVENT_FOCUS_LOST) {
            $settings = $this->resolveSettings($exam);
            if (! $settings->focus_loss_logging_enabled) {
                return [
                    'logged' => false,
                    'event_type' => $eventType,
                    'warning_count' => $attempt->warning_count,
                    'max_warnings' => (int) $exam->max_warnings,
                    'warnings_enabled' => (bool) $exam->warnings_enabled,
                    'warning_action' => (string) ($exam->warning_action ?: 'flag_only'),
                    'warning_issued' => false,
                    'flagged_for_review' => (bool) $attempt->flagged_for_review,
                    'auto_submitted' => false,
                    'attempt_status' => $attempt->status->value,
                    'server_time' => $now->toIso8601String(),
                ];
            }
        }

        // Network disconnect/reconnect is NEVER cheating; optionally track pending_sync_at when client reports queued answers
        if ($eventType === ExamAttemptEvent::EVENT_DISCONNECTED) {
            if (! empty($payload['has_pending_sync']) && $attempt->pending_sync_at === null) {
                $attempt->pending_sync_at = $now;
                $attempt->save();
            }

            $this->attemptMachine->recordEvent(
                attempt: $attempt,
                eventType: $eventType,
                actor: $actor,
                payload: $payload !== [] ? $payload : null,
            );

            return [
                'logged' => true,
                'event_type' => $eventType,
                'warning_count' => $attempt->warning_count,
                'max_warnings' => (int) $exam->max_warnings,
                'warnings_enabled' => (bool) $exam->warnings_enabled,
                'warning_action' => (string) ($exam->warning_action ?: 'flag_only'),
                'warning_issued' => false,
                'flagged_for_review' => (bool) $attempt->flagged_for_review,
                'auto_submitted' => false,
                'attempt_status' => $attempt->status->value,
                'server_time' => $now->toIso8601String(),
            ];
        }

        if ($eventType === ExamAttemptEvent::EVENT_RECONNECTED) {
            $this->attemptMachine->recordEvent(
                attempt: $attempt,
                eventType: $eventType,
                actor: $actor,
                payload: $payload !== [] ? $payload : null,
            );

            return [
                'logged' => true,
                'event_type' => $eventType,
                'warning_count' => $attempt->warning_count,
                'max_warnings' => (int) $exam->max_warnings,
                'warnings_enabled' => (bool) $exam->warnings_enabled,
                'warning_action' => (string) ($exam->warning_action ?: 'flag_only'),
                'warning_issued' => false,
                'flagged_for_review' => (bool) $attempt->flagged_for_review,
                'auto_submitted' => false,
                'attempt_status' => $attempt->status->value,
                'server_time' => $now->toIso8601String(),
            ];
        }

        $isViolation = in_array($eventType, ExamAttemptEvent::MONITORING_VIOLATION_EVENTS, true);
        $warningsEnabled = (bool) $exam->warnings_enabled;
        $maxWarnings = (int) $exam->max_warnings;
        $warningAction = (string) ($exam->warning_action ?: 'flag_only');

        $outcome = DB::transaction(function () use (
            $attempt,
            $eventType,
            $actor,
            $payload,
            $isViolation,
            $warningsEnabled,
            $maxWarnings,
            $warningAction,
        ): array {
            /** @var ExamAttempt $locked */
            $locked = ExamAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            $this->attemptMachine->recordEvent(
                attempt: $locked,
                eventType: $eventType,
                actor: $actor,
                payload: $payload !== [] ? $payload : null,
            );

            $warningIssued = false;
            $autoSubmitted = false;

            if ($isViolation && $warningsEnabled && $locked->status === AttemptLifecycleStatus::InProgress) {
                $locked->warning_count = min(255, $locked->warning_count + 1);
                $threshold = max(1, $maxWarnings);

                if ($warningAction === 'flag_only') {
                    if (! $locked->flagged_for_review) {
                        $locked->flagged_for_review = true;
                        $this->attemptMachine->recordEvent(
                            attempt: $locked,
                            eventType: ExamAttemptEvent::EVENT_FLAGGED_FOR_REVIEW,
                            actor: $actor,
                            payload: ['trigger_event' => $eventType, 'warning_count' => $locked->warning_count],
                        );
                    }
                } elseif ($warningAction === 'warn') {
                    $warningIssued = true;
                    $this->attemptMachine->recordEvent(
                        attempt: $locked,
                        eventType: ExamAttemptEvent::EVENT_WARNING_ISSUED,
                        actor: $actor,
                        payload: ['trigger_event' => $eventType, 'warning_count' => $locked->warning_count, 'max_warnings' => $maxWarnings],
                    );
                    if ($locked->warning_count >= $threshold) {
                        $locked->flagged_for_review = true;
                    }
                } elseif ($warningAction === 'auto_submit') {
                    $warningIssued = true;
                    $this->attemptMachine->recordEvent(
                        attempt: $locked,
                        eventType: ExamAttemptEvent::EVENT_WARNING_ISSUED,
                        actor: $actor,
                        payload: ['trigger_event' => $eventType, 'warning_count' => $locked->warning_count, 'max_warnings' => $maxWarnings],
                    );

                    if ($maxWarnings > 0 && $locked->warning_count >= $threshold) {
                        $locked->flagged_for_review = true;
                        $locked->save();
                        $this->attemptMachine->transition(
                            attempt: $locked,
                            to: AttemptLifecycleStatus::AutoSubmitted,
                            actor: $actor,
                            reason: "Warning threshold ({$maxWarnings}) reached via {$eventType}.",
                            payload: ['trigger_event' => $eventType, 'warning_count' => $locked->warning_count],
                        );
                        $autoSubmitted = true;
                    }
                }

                if (! $autoSubmitted) {
                    $locked->save();
                }
            }

            return [
                'warning_count' => $locked->warning_count,
                'flagged_for_review' => (bool) $locked->flagged_for_review,
                'warning_issued' => $warningIssued,
                'auto_submitted' => $autoSubmitted,
                'attempt_status' => $locked->status->value,
            ];
        }, 5);

        if ($outcome['auto_submitted']) {
            AutoGradeExamAttemptJob::dispatch($attempt->id);
        }

        return [
            'logged' => true,
            'event_type' => $eventType,
            'warning_count' => $outcome['warning_count'],
            'max_warnings' => $maxWarnings,
            'warnings_enabled' => $warningsEnabled,
            'warning_action' => $warningAction,
            'warning_issued' => $outcome['warning_issued'],
            'flagged_for_review' => $outcome['flagged_for_review'],
            'auto_submitted' => $outcome['auto_submitted'],
            'attempt_status' => $outcome['attempt_status'],
            'server_time' => $now->toIso8601String(),
        ];
    }

    /**
     * Backward-compatible light activity logging wrapper.
     *
     * @param  array<string, mixed>  $payload
     */
    public function recordEvent(
        ExamAttempt $attempt,
        string $eventType,
        ?User $actor = null,
        array $payload = [],
    ): ?ExamAttemptEvent {
        $result = $this->recordMonitoringEvent($attempt, $eventType, $actor, $payload);

        if (! $result['logged']) {
            return null;
        }

        return ExamAttemptEvent::query()
            ->where('exam_attempt_id', $attempt->id)
            ->where('event_type', $eventType)
            ->orderByDesc('id')
            ->first();
    }

    public function approvedPaperVersion(Exam $exam): ?ExamPaperVersion
    {
        return ExamPaperVersion::query()
            ->where('exam_id', $exam->id)
            ->where('status', 'approved')
            ->whereNotNull('frozen_snapshot')
            ->orderByDesc('version_number')
            ->first();
    }

    /**
     * @return list<int>
     */
    private function approvedPaperQuestionIds(Exam $exam): array
    {
        $approved = $this->approvedPaperVersion($exam);
        if ($approved === null || ! is_array($approved->frozen_snapshot)) {
            return [];
        }

        $ids = [];
        $sections = is_array($approved->frozen_snapshot['sections'] ?? null)
            ? $approved->frozen_snapshot['sections']
            : [];

        foreach ($sections as $section) {
            if (! is_array($section['items'] ?? null)) {
                continue;
            }
            foreach ($section['items'] as $item) {
                if (is_array($item) && isset($item['question_id'])) {
                    $ids[] = (int) $item['question_id'];
                }
            }
        }

        return array_values(array_unique($ids));
    }

    private function isStudentEnrolledOrAllocated(Exam $exam, Student $student): bool
    {
        $hasSeat = ExamSeatAllocation::query()
            ->where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->exists();

        if ($hasSeat) {
            return true;
        }

        $activeEnrollments = StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $exam->academic_year_id)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->get(['academic_year_id', 'school_class_id', 'grade_level_id', 'branch_id']);

        return $this->matchesActiveEnrollment($exam, $activeEnrollments);
    }

    /**
     * @param  Collection<int, StudentEnrollment>  $activeEnrollments
     */
    private function matchesActiveEnrollment(Exam $exam, Collection $activeEnrollments): bool
    {
        $targetClassIds = $exam->relationLoaded('targetClasses')
            ? $exam->targetClasses->pluck('id')->map(static fn ($id): int => (int) $id)->all()
            : $exam->targetClasses()->pluck('school_classes.id')->map(static fn ($id): int => (int) $id)->all();

        foreach ($activeEnrollments as $enrollment) {
            if ((int) $enrollment->academic_year_id !== (int) $exam->academic_year_id) {
                continue;
            }

            if ($targetClassIds !== []) {
                if ($enrollment->school_class_id !== null && in_array((int) $enrollment->school_class_id, $targetClassIds, true)) {
                    return true;
                }
            } elseif ((int) $enrollment->grade_level_id === (int) $exam->grade_level_id
                && (int) $enrollment->branch_id === (int) $exam->branch_id) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{
     *     eligible: bool,
     *     reason: string|null,
     *     attempts_used: int,
     *     attempts_remaining: int,
     *     active_attempt_id: int|null,
     *     has_approved_paper: bool
     * }
     */
    private function eligibilityResult(
        bool $eligible,
        ?string $reason,
        int $attemptsUsed,
        int $attemptsRemaining,
        ?int $activeAttemptId,
        bool $hasApprovedPaper,
    ): array {
        return [
            'eligible' => $eligible,
            'reason' => $reason,
            'attempts_used' => $attemptsUsed,
            'attempts_remaining' => $attemptsRemaining,
            'active_attempt_id' => $activeAttemptId,
            'has_approved_paper' => $hasApprovedPaper,
        ];
    }

    private function eligibilityErrorMessage(?string $reason): string
    {
        return match ($reason) {
            'not_online_exam' => 'This exam is not configured for online delivery.',
            'exam_not_active' => 'This exam is not currently open for online attempts.',
            'window_not_started' => 'The exam window has not started yet.',
            'window_ended' => 'The exam window has closed.',
            'not_enrolled' => 'You are not enrolled in a target class or allocated a seat for this exam.',
            'participation_excluded' => 'Your participation in this exam has been withdrawn or cancelled.',
            'paper_not_approved' => 'This exam does not have an approved exam paper yet.',
            'attempts_exhausted' => 'You have reached the maximum number of attempts allowed for this exam.',
            default => 'You are not eligible to start this online exam.',
        };
    }
}
