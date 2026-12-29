<?php

declare(strict_types=1);

namespace App\Modules\Portals\Services;

use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamAttempt;
use Illuminate\Support\Collection;

/**
 * Phase 12 (R-3): Strict Parent Portal academic DTO mappers extracted from ParentPortalDataService.
 * Guarantees PP-1 (summary-only homework) and PP-2 (status-only online exams).
 */
final class ParentAcademicDtoMapper
{
    /**
     * PP-1: Maps raw student homework items into strict summary-only Parent DTOs.
     *
     * @param  array<int, array<string, mixed>>  $rawHomework
     * @return list<array<string, mixed>>
     */
    public function mapHomeworkSummaryList(array $rawHomework): array
    {
        return array_values(array_map(static function (array $item): array {
            $submissionStatus = (string) ($item['submission_status'] ?? 'not_submitted');
            $deadlineStatus = (string) ($item['deadline_status'] ?? 'open');
            $isSubmitted = in_array($submissionStatus, ['submitted', 'graded', 'returned'], true);
            $isPastDue = in_array($deadlineStatus, ['overdue', 'closed'], true);

            $summaryStatus = $isSubmitted
                ? 'submitted'
                : ($deadlineStatus === 'closed' ? 'closed' : ($deadlineStatus === 'overdue' ? 'overdue' : 'pending'));

            return [
                'id' => (int) ($item['id'] ?? 0),
                'subject_id' => (int) ($item['subject_id'] ?? 0),
                'subject_name_en' => (string) ($item['subject_name_en'] ?? ''),
                'subject_name_ar' => (string) ($item['subject_name_ar'] ?? ''),
                'title' => (string) ($item['title'] ?? ''),
                'due_at' => isset($item['due_at']) && is_string($item['due_at']) ? $item['due_at'] : null,
                'is_submitted' => $isSubmitted,
                'is_past_due' => $isPastDue,
                'deadline_status' => $deadlineStatus,
                'submission_status' => $submissionStatus,
                'summary_status' => $summaryStatus,
                'bucket' => (string) ($item['bucket'] ?? 'todo'),
            ];
        }, $rawHomework));
    }

    /**
     * PP-2: Maps online exams + student attempts into strict status-only Parent DTOs.
     *
     * @param  Collection<int, Exam>  $exams
     * @param  Collection<int, ExamAttempt>  $attemptsByExam
     * @return list<array<string, mixed>>
     */
    public function mapOnlineExamsSummaryList(Collection $exams, Collection $attemptsByExam): array
    {
        return array_values($exams->map(static function (Exam $exam) use ($attemptsByExam): array {
            /** @var ExamAttempt|null $attempt */
            $attempt = $attemptsByExam->get($exam->id);

            return [
                'id' => $exam->id,
                'code' => $exam->code,
                'title' => $exam->title,
                'exam_type_en' => $exam->examType->name_en ?? '',
                'exam_type_ar' => $exam->examType->name_ar ?? '',
                'subject_name_en' => $exam->subject->name_en ?? '',
                'subject_name_ar' => $exam->subject->name_ar ?? '',
                'duration_minutes' => $exam->duration_minutes,
                'window_start_at' => $exam->window_start_at?->toIso8601String(),
                'window_end_at' => $exam->window_end_at?->toIso8601String(),
                'status' => $exam->status->value,
                'attempt_status' => $attempt?->status->value ?? 'not_started',
                'is_published' => $exam->published_at !== null,
            ];
        })->all());
    }
}
