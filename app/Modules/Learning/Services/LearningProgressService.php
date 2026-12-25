<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\PublicationStatus;
use App\Modules\Learning\Enums\SubmissionStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkSubmission;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonProgress;
use App\Modules\Learning\Models\LessonPublication;
use App\Modules\Students\Models\Student;

final class LearningProgressService
{
    public function recordLessonView(Student $student, Lesson $lesson): LessonProgress
    {
        $now = now();
        $progress = LessonProgress::query()->firstOrNew([
            'student_id' => $student->id,
            'lesson_id' => $lesson->id,
        ]);

        if ($progress->first_viewed_at === null) {
            $progress->first_viewed_at = $now;
        }
        $progress->last_viewed_at = $now;
        $progress->save();

        return $progress;
    }

    public function markLessonCompleted(Student $student, Lesson $lesson, string $source = 'student'): LessonProgress
    {
        $progress = $this->recordLessonView($student, $lesson);
        if ($progress->completed_at === null) {
            $progress->completed_at = now();
            $progress->completion_source = $source;
            $progress->save();
        }

        return $progress;
    }

    /**
     * Distinguishes viewed, completed, homework submitted, and homework graded (never academic results).
     *
     * @return array{
     *   published_lessons: int,
     *   viewed_lessons: int,
     *   completed_lessons: int,
     *   homework_assigned: int,
     *   homework_submitted: int,
     *   homework_graded: int
     * }
     */
    public function spaceProgressForStudent(LearningSpace $space, Student $student): array
    {
        $publishedLessonIds = LessonPublication::query()
            ->where('learning_space_id', $space->id)
            ->where('status', PublicationStatus::Published->value)
            ->pluck('lesson_id')
            ->all();

        $viewed = $publishedLessonIds === [] ? 0 : LessonProgress::query()
            ->where('student_id', $student->id)
            ->whereIn('lesson_id', $publishedLessonIds)
            ->whereNotNull('first_viewed_at')
            ->count();

        $completed = $publishedLessonIds === [] ? 0 : LessonProgress::query()
            ->where('student_id', $student->id)
            ->whereIn('lesson_id', $publishedLessonIds)
            ->whereNotNull('completed_at')
            ->count();

        $homeworkIds = Homework::query()
            ->where('learning_space_id', $space->id)
            ->whereIn('status', [HomeworkStatus::Published->value, HomeworkStatus::Closed->value])
            ->pluck('id')
            ->all();

        $submitted = $homeworkIds === [] ? 0 : HomeworkSubmission::query()
            ->where('student_id', $student->id)
            ->whereIn('homework_id', $homeworkIds)
            ->distinct('homework_id')
            ->count('homework_id');

        $graded = $homeworkIds === [] ? 0 : HomeworkSubmission::query()
            ->where('student_id', $student->id)
            ->whereIn('homework_id', $homeworkIds)
            ->where('status', SubmissionStatus::Graded->value)
            ->whereNotNull('released_at')
            ->distinct('homework_id')
            ->count('homework_id');

        return [
            'published_lessons' => count($publishedLessonIds),
            'viewed_lessons' => $viewed,
            'completed_lessons' => $completed,
            'homework_assigned' => count($homeworkIds),
            'homework_submitted' => $submitted,
            'homework_graded' => $graded,
        ];
    }
}
