<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Modules\Learning\Enums\PublicationStatus;
use App\Modules\Learning\Enums\SubmissionStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkSubmission;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Models\LessonProgress;
use App\Modules\Learning\Models\LessonPublication;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Six Phase 12A Learning Reports (15 rows per page + CSV/Excel export):
 * 1. homework_completion
 * 2. pending_grading
 * 3. late_submissions
 * 4. lesson_completion
 * 5. space_progress
 * 6. teacher_publishing
 */
final class LearningReportService
{
    /**
     * @param  list<int>|null  $allowedSpaceIds
     * @return LengthAwarePaginator<int, array{col1: string, col2: string, col3: string, col4: string, col5: string, col6: string}>
     */
    public function paginateReport(string $reportType, ?array $allowedSpaceIds, ?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        if ($reportType === 'pending_grading') {
            return HomeworkSubmission::query()
                ->with(['homework.schoolClass', 'homework.subject', 'student'])
                ->whereIn('status', [SubmissionStatus::Submitted->value, SubmissionStatus::LateSubmitted->value, SubmissionStatus::UnderReview->value])
                ->when($allowedSpaceIds !== null, static fn ($q) => $q->whereHas('homework', static fn ($hq) => $hq->whereIn('learning_space_id', $allowedSpaceIds)))
                ->when($search !== null && $search !== '', static function ($q) use ($search): void {
                    $q->whereHas('student', static fn ($sq) => $sq->where('first_name', 'like', "%{$search}%")->orWhere('student_number', 'like', "%{$search}%"));
                })
                ->orderByDesc('submitted_at')
                ->paginate($perPage)
                ->withQueryString()
                ->through(static fn (HomeworkSubmission $s): array => [
                    'col1' => $s->student->student_number ?? '',
                    'col2' => trim(($s->student->first_name ?? '').' '.($s->student->father_full_name ?? '')),
                    'col3' => $s->homework->title ?? '',
                    'col4' => $s->homework->schoolClass->name_en ?? '',
                    'col5' => $s->submitted_at?->toDateTimeString() ?? '',
                    'col6' => $s->status->value,
                ]);
        }

        if ($reportType === 'late_submissions') {
            return HomeworkSubmission::query()
                ->with(['homework.schoolClass', 'student'])
                ->where('is_late', true)
                ->when($allowedSpaceIds !== null, static fn ($q) => $q->whereHas('homework', static fn ($hq) => $hq->whereIn('learning_space_id', $allowedSpaceIds)))
                ->orderByDesc('submitted_at')
                ->paginate($perPage)
                ->withQueryString()
                ->through(static fn (HomeworkSubmission $s): array => [
                    'col1' => $s->student->student_number ?? '',
                    'col2' => trim(($s->student->first_name ?? '').' '.($s->student->father_full_name ?? '')),
                    'col3' => $s->homework->title ?? '',
                    'col4' => $s->homework->schoolClass->name_en ?? '',
                    'col5' => $s->submitted_at?->toDateTimeString() ?? '',
                    'col6' => $s->status->value,
                ]);
        }

        if ($reportType === 'lesson_completion') {
            return LessonProgress::query()
                ->with(['student', 'lesson'])
                ->when($allowedSpaceIds !== null, static function ($q) use ($allowedSpaceIds): void {
                    $contentSetIds = LearningSpace::query()->whereIn('id', $allowedSpaceIds)->pluck('learning_content_set_id')->all();
                    $q->whereHas('lesson', static fn ($lq) => $lq->whereIn('learning_content_set_id', $contentSetIds));
                })
                ->orderByDesc('last_viewed_at')
                ->paginate($perPage)
                ->withQueryString()
                ->through(static fn (LessonProgress $p): array => [
                    'col1' => $p->student->student_number ?? '',
                    'col2' => trim(($p->student->first_name ?? '').' '.($p->student->father_full_name ?? '')),
                    'col3' => $p->lesson->title ?? '',
                    'col4' => $p->first_viewed_at?->toDateTimeString() ?? '',
                    'col5' => $p->completed_at?->toDateTimeString() ?? '—',
                    'col6' => $p->completed_at !== null ? 'completed' : 'viewed',
                ]);
        }

        if ($reportType === 'space_progress') {
            return LearningSpace::query()
                ->with(['schoolClass', 'subject'])
                ->when($allowedSpaceIds !== null, static fn ($q) => $q->whereIn('id', $allowedSpaceIds))
                ->withCount([
                    'lessonPublications as published_lessons_count' => static fn ($q) => $q->where('status', PublicationStatus::Published->value),
                    'homework',
                ])
                ->orderByDesc('id')
                ->paginate($perPage)
                ->withQueryString()
                ->through(static fn (LearningSpace $sp): array => [
                    'col1' => $sp->schoolClass->name_en ?? '',
                    'col2' => $sp->subject->name_en ?? '',
                    'col3' => (string) ((int) $sp->getAttribute('published_lessons_count')),
                    'col4' => (string) $sp->homework_count,
                    'col5' => $sp->status->value,
                    'col6' => (string) $sp->academic_year_id,
                ]);
        }

        if ($reportType === 'teacher_publishing') {
            return LessonPublication::query()
                ->with(['learningSpace.schoolClass', 'learningSpace.subject', 'lesson', 'publisher'])
                ->where('status', PublicationStatus::Published->value)
                ->when($allowedSpaceIds !== null, static fn ($q) => $q->whereIn('learning_space_id', $allowedSpaceIds))
                ->orderByDesc('published_at')
                ->paginate($perPage)
                ->withQueryString()
                ->through(static fn (LessonPublication $pub): array => [
                    'col1' => $pub->publisher->name ?? 'System',
                    'col2' => $pub->learningSpace->schoolClass->name_en ?? '',
                    'col3' => $pub->learningSpace->subject->name_en ?? '',
                    'col4' => $pub->lesson->title ?? '',
                    'col5' => $pub->published_at?->toDateTimeString() ?? '',
                    'col6' => $pub->status->value,
                ]);
        }

        // Default: homework_completion
        return Homework::query()
            ->with(['schoolClass', 'subject'])
            ->when($allowedSpaceIds !== null, static fn ($q) => $q->whereIn('learning_space_id', $allowedSpaceIds))
            ->when($search !== null && $search !== '', static fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->withCount(['submissions', 'completionMarks'])
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(static fn (Homework $hw): array => [
                'col1' => $hw->title,
                'col2' => $hw->schoolClass->name_en ?? '',
                'col3' => $hw->subject->name_en ?? '',
                'col4' => $hw->submission_type->value,
                'col5' => (string) ($hw->submissions_count + $hw->completion_marks_count),
                'col6' => $hw->status->value,
            ]);
    }

    /**
     * @param  list<int>|null  $allowedSpaceIds
     * @return array{headers: list<string>, rows: list<list<string>>}
     */
    public function exportRows(string $reportType, ?array $allowedSpaceIds): array
    {
        $page = $this->paginateReport($reportType, $allowedSpaceIds, null, 1000);

        $headers = match ($reportType) {
            'pending_grading' => ['Student Number', 'Student Name', 'Homework', 'Class', 'Submitted At', 'Status'],
            'late_submissions' => ['Student Number', 'Student Name', 'Homework', 'Class', 'Submitted At', 'Status'],
            'lesson_completion' => ['Student Number', 'Student Name', 'Lesson', 'First Viewed', 'Completed At', 'State'],
            'space_progress' => ['Class', 'Subject', 'Published Lessons', 'Homework Count', 'Status', 'Academic Year'],
            'teacher_publishing' => ['Published By', 'Class', 'Subject', 'Lesson', 'Published At', 'Status'],
            default => ['Homework', 'Class', 'Subject', 'Type', 'Completed / Submitted', 'Status'],
        };

        $rows = [];
        foreach ($page->items() as $item) {
            $rows[] = [
                $item['col1'],
                $item['col2'],
                $item['col3'],
                $item['col4'],
                $item['col5'],
                $item['col6'],
            ];
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * Counts pending ungraded submissions for sidebar badge (scoped to user).
     *
     * @param  list<int>|null  $allowedSpaceIds
     */
    public function pendingGradingCount(?array $allowedSpaceIds): int
    {
        return (int) DB::table('homework_submissions')
            ->join('homework', 'homework.id', '=', 'homework_submissions.homework_id')
            ->whereIn('homework_submissions.status', [SubmissionStatus::Submitted->value, SubmissionStatus::LateSubmitted->value])
            ->when($allowedSpaceIds !== null, static fn ($q) => $q->whereIn('homework.learning_space_id', $allowedSpaceIds))
            ->count();
    }
}
