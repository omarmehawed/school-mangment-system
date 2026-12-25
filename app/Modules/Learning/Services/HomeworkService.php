<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Learning\Enums\CompletionMarkState;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\HomeworkSubmissionType;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkCompletionMark;
use App\Modules\Learning\Models\LearningSetting;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Models\Question;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class HomeworkService
{
    public function __construct(
        private readonly HtmlSanitizerService $sanitizer,
        private readonly LearningNotificationService $notifier,
    ) {}

    /**
     * Checks whether any target class already has >= crowding threshold homework due on the same date.
     *
     * @param  list<int>  $spaceIds
     * @return list<array{school_class_id: int, due_date: string, existing_count: int, threshold: int}>
     */
    public function checkDueDateCrowding(array $spaceIds, ?string $dueAt): array
    {
        if ($dueAt === null || $dueAt === '' || $spaceIds === []) {
            return [];
        }

        $threshold = LearningSetting::current()->due_date_crowding_threshold;
        $dateStr = Carbon::parse($dueAt)->toDateString();

        $spaces = LearningSpace::query()->whereIn('id', $spaceIds)->get(['id', 'school_class_id']);
        $warnings = [];

        foreach ($spaces as $space) {
            $count = Homework::query()
                ->where('school_class_id', $space->school_class_id)
                ->whereNotIn('status', [HomeworkStatus::Archived->value])
                ->whereDate('due_at', $dateStr)
                ->count();

            if ($count >= $threshold) {
                $warnings[] = [
                    'school_class_id' => $space->school_class_id,
                    'due_date' => $dateStr,
                    'existing_count' => $count,
                    'threshold' => $threshold,
                ];
            }
        }

        return $warnings;
    }

    /**
     * Creates homework for one or multiple learning spaces (linked by homework_group_id when multiple).
     *
     * @param  list<int>  $spaceIds
     * @param  array<string, mixed>  $data
     * @param  list<array{question_id: int, points: float}>  $questions
     * @param  list<int>  $attachmentResourceIds
     * @return array{homework: list<Homework>, crowding_warnings: list<array{school_class_id: int, due_date: string, existing_count: int, threshold: int}>}
     */
    public function createForSpaces(
        array $spaceIds,
        array $data,
        User $actor,
        array $questions = [],
        array $attachmentResourceIds = [],
    ): array {
        $spaceIds = array_values(array_unique(array_map('intval', $spaceIds)));
        if ($spaceIds === []) {
            throw ValidationException::withMessages(['learning_space_ids' => 'Select at least one learning space.']);
        }

        $dueAt = isset($data['due_at']) && $data['due_at'] !== '' ? (string) $data['due_at'] : null;
        $crowdingWarnings = $this->checkDueDateCrowding($spaceIds, $dueAt);
        $groupId = count($spaceIds) > 1 ? (string) Str::uuid() : null;
        $sanitizedInstructions = $this->sanitizer->sanitize(isset($data['instructions']) ? (string) $data['instructions'] : null);
        $status = HomeworkStatus::from((string) ($data['status'] ?? HomeworkStatus::Draft->value));
        $submissionType = HomeworkSubmissionType::from((string) ($data['submission_type'] ?? HomeworkSubmissionType::Mixed->value));

        $created = DB::transaction(function () use (
            $spaceIds,
            $data,
            $actor,
            $questions,
            $attachmentResourceIds,
            $groupId,
            $sanitizedInstructions,
            $status,
            $submissionType,
            $dueAt,
        ): array {
            $list = [];
            $spaces = LearningSpace::query()->whereIn('id', $spaceIds)->get();

            foreach ($spaces as $space) {
                $hw = Homework::query()->create([
                    'learning_space_id' => $space->id,
                    'school_class_id' => $space->school_class_id,
                    'subject_id' => $space->subject_id,
                    'academic_year_id' => $space->academic_year_id,
                    'academic_term_id' => $space->academic_term_id,
                    'learning_unit_id' => isset($data['learning_unit_id']) && $data['learning_unit_id'] !== '' ? (int) $data['learning_unit_id'] : null,
                    'lesson_id' => isset($data['lesson_id']) && $data['lesson_id'] !== '' ? (int) $data['lesson_id'] : null,
                    'homework_group_id' => $groupId,
                    'title' => trim((string) $data['title']),
                    'instructions' => $sanitizedInstructions,
                    'assigned_at' => $status === HomeworkStatus::Published ? now() : ($data['assigned_at'] ?? null),
                    'due_at' => $dueAt !== null ? Carbon::parse($dueAt) : null,
                    'max_score' => array_key_exists('max_score', $data) && $data['max_score'] !== null && $data['max_score'] !== ''
                        ? (float) $data['max_score']
                        : null,
                    'submission_type' => $submissionType,
                    'allow_late' => (bool) ($data['allow_late'] ?? false),
                    'late_penalty_percent' => isset($data['late_penalty_percent']) && $data['late_penalty_percent'] !== ''
                        ? (float) $data['late_penalty_percent']
                        : null,
                    'max_attempts' => max(1, (int) ($data['max_attempts'] ?? 1)),
                    'status' => $status,
                    'published_by' => $status === HomeworkStatus::Published ? $actor->id : null,
                    'published_at' => $status === HomeworkStatus::Published ? now() : null,
                    'show_answers_after' => (string) ($data['show_answers_after'] ?? 'after_grading_release'),
                    'created_by' => $actor->id,
                ]);

                if ($questions !== []) {
                    $this->syncQuestions($hw, $questions);
                }

                if ($attachmentResourceIds !== []) {
                    $sync = [];
                    foreach ($attachmentResourceIds as $idx => $resId) {
                        $sync[(int) $resId] = ['display_order' => $idx + 1];
                    }
                    $hw->attachments()->sync($sync);
                }

                if ($status === HomeworkStatus::Published) {
                    $this->notifyPublishedHomework($hw);
                }

                $list[] = $hw;
            }

            return $list;
        });

        return [
            'homework' => $created,
            'crowding_warnings' => $crowdingWarnings,
        ];
    }

    /**
     * Updates a homework item (guarding max_score after submissions exist).
     *
     * @param  array<string, mixed>  $data
     */
    public function updateHomework(Homework $homework, array $data, User $actor): Homework
    {
        $hasSubmissions = $homework->submissions()->exists();

        if (array_key_exists('max_score', $data) && $hasSubmissions) {
            $incoming = $data['max_score'] === null || $data['max_score'] === '' ? null : (float) $data['max_score'];
            $current = $homework->max_score === null ? null : (float) $homework->max_score;
            if ($incoming !== $current) {
                throw ValidationException::withMessages([
                    'max_score' => 'Max score cannot be changed after student submissions exist.',
                ]);
            }
        }

        $wasPublished = $homework->status === HomeworkStatus::Published;
        $newStatus = isset($data['status']) ? HomeworkStatus::from((string) $data['status']) : $homework->status;

        $homework->update([
            'title' => isset($data['title']) ? trim((string) $data['title']) : $homework->title,
            'instructions' => array_key_exists('instructions', $data)
                ? $this->sanitizer->sanitize($data['instructions'] !== null ? (string) $data['instructions'] : null)
                : $homework->instructions,
            'due_at' => array_key_exists('due_at', $data)
                ? ($data['due_at'] !== null && $data['due_at'] !== '' ? Carbon::parse((string) $data['due_at']) : null)
                : $homework->due_at,
            'max_score' => array_key_exists('max_score', $data) && ! $hasSubmissions
                ? ($data['max_score'] !== null && $data['max_score'] !== '' ? (float) $data['max_score'] : null)
                : $homework->max_score,
            'allow_late' => array_key_exists('allow_late', $data) ? (bool) $data['allow_late'] : $homework->allow_late,
            'max_attempts' => isset($data['max_attempts']) ? max(1, (int) $data['max_attempts']) : $homework->max_attempts,
            'status' => $newStatus,
            'published_by' => (! $wasPublished && $newStatus === HomeworkStatus::Published) ? $actor->id : $homework->published_by,
            'published_at' => (! $wasPublished && $newStatus === HomeworkStatus::Published) ? now() : $homework->published_at,
            'assigned_at' => (! $wasPublished && $newStatus === HomeworkStatus::Published && $homework->assigned_at === null) ? now() : $homework->assigned_at,
        ]);

        if (! $wasPublished && $newStatus === HomeworkStatus::Published) {
            $this->notifyPublishedHomework($homework);
        }

        return $homework->fresh() ?? $homework;
    }

    /**
     * Bulk-edits title/instructions for a multi-class homework group ONLY if no submission exists in the group.
     */
    public function bulkUpdateGroup(string $groupId, string $title, ?string $instructions): int
    {
        $items = Homework::query()->where('homework_group_id', $groupId)->get();
        if ($items->isEmpty()) {
            return 0;
        }

        $anySubmitted = Homework::query()
            ->where('homework_group_id', $groupId)
            ->whereHas('submissions')
            ->exists();

        if ($anySubmitted) {
            throw ValidationException::withMessages([
                'homework_group_id' => 'Cannot bulk edit a homework group after a submission already exists.',
            ]);
        }

        return Homework::query()
            ->where('homework_group_id', $groupId)
            ->update([
                'title' => trim($title),
                'instructions' => $this->sanitizer->sanitize($instructions),
            ]);
    }

    /**
     * Attaches questions with an immutable snapshot; blocked if submissions already exist.
     *
     * @param  list<array{question_id: int, points: float}>  $questions
     */
    public function syncQuestions(Homework $homework, array $questions): void
    {
        if ($homework->submissions()->exists()) {
            throw ValidationException::withMessages([
                'questions' => 'Cannot modify attached questions after student submissions exist.',
            ]);
        }

        $sync = [];
        foreach ($questions as $idx => $item) {
            $q = Question::query()->with('options')->findOrFail((int) $item['question_id']);
            $snapshot = [
                'type' => $q->type->value,
                'text' => $q->text,
                'exact_match_answer' => $q->exact_match_answer,
                'explanation' => $q->explanation,
                'options' => $q->options->map(static fn ($o): array => [
                    'id' => $o->id,
                    'text' => $o->text,
                    'is_correct' => $o->is_correct,
                ])->values()->all(),
            ];

            $sync[$q->id] = [
                'points' => (float) $item['points'],
                'display_order' => $idx + 1,
                'question_snapshot' => json_encode($snapshot),
            ];
        }

        $homework->questions()->sync($sync);
    }

    /**
     * Marks completion for a no_submission (book) homework.
     */
    public function markCompletion(
        Homework $homework,
        Student $student,
        CompletionMarkState $state,
        User $actor,
        ?string $note = null,
        ?float $points = null,
    ): HomeworkCompletionMark {
        if ($homework->submission_type !== HomeworkSubmissionType::NoSubmission) {
            throw ValidationException::withMessages([
                'submission_type' => 'Completion grid marks are only supported for book (no_submission) homework.',
            ]);
        }

        if ($points !== null && $homework->max_score !== null && $points > (float) $homework->max_score) {
            throw ValidationException::withMessages([
                'points' => 'Points cannot exceed max score.',
            ]);
        }

        return HomeworkCompletionMark::query()->updateOrCreate(
            [
                'homework_id' => $homework->id,
                'student_id' => $student->id,
            ],
            [
                'state' => $state,
                'note' => $note,
                'points' => $points,
                'marked_by' => $actor->id,
                'marked_at' => now(),
            ],
        );
    }

    public function notifyPublishedHomework(Homework $homework): void
    {
        $enrollments = StudentEnrollment::query()
            ->with('student')
            ->where('school_class_id', $homework->school_class_id)
            ->where('academic_year_id', $homework->academic_year_id)
            ->where('enrollment_status', 'active')
            ->get();

        foreach ($enrollments as $enrollment) {
            if ($enrollment->student === null) {
                continue;
            }
            $this->notifier->notifyStudentAndGuardians(
                $enrollment->student,
                'homework_published',
                "New homework: {$homework->title}",
                "واجب جديد: {$homework->title}",
                $homework->due_at !== null ? "Due: {$homework->due_at->toDateTimeString()}" : 'Check your learning space for details.',
                $homework->due_at !== null ? "آخر موعد: {$homework->due_at->toDateTimeString()}" : 'يرجى مراجعة مساحة التعلم للتفاصيل.',
                false,
                ['homework_id' => $homework->id, 'learning_space_id' => $homework->learning_space_id],
            );
        }
    }
}
