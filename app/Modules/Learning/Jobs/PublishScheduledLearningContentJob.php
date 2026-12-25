<?php

declare(strict_types=1);

namespace App\Modules\Learning\Jobs;

use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\PublicationStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\LessonPublication;
use App\Modules\Learning\Services\HomeworkService;
use App\Modules\Learning\Services\LearningNotificationService;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Idempotently publishes scheduled LessonPublications and scheduled Homework once publish_at / assigned_at is reached.
 */
final class PublishScheduledLearningContentJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(HomeworkService $homeworkService, LearningNotificationService $notifier): void
    {
        $now = now();

        $duePublications = LessonPublication::query()
            ->with(['learningSpace', 'lesson'])
            ->where('status', PublicationStatus::Scheduled->value)
            ->whereNotNull('publish_at')
            ->where('publish_at', '<=', $now)
            ->get();

        foreach ($duePublications as $pub) {
            $pub->update([
                'status' => PublicationStatus::Published,
                'published_at' => $now,
            ]);

            $space = $pub->learningSpace;
            $lesson = $pub->lesson;
            if ($space !== null && $lesson !== null) {
                $enrollments = StudentEnrollment::query()
                    ->with('student')
                    ->where('school_class_id', $space->school_class_id)
                    ->where('academic_year_id', $space->academic_year_id)
                    ->where('enrollment_status', 'active')
                    ->get();

                foreach ($enrollments as $enr) {
                    if ($enr->student !== null) {
                        $notifier->notifyStudentAndGuardians(
                            $enr->student,
                            'lesson_published',
                            "New lesson published: {$lesson->title}",
                            "تم نشر درس جديد: {$lesson->title}",
                            'Open your learning space to view the lesson.',
                            'افتح مساحة التعلم لعرض الدرس.',
                            false,
                            ['lesson_id' => $lesson->id, 'learning_space_id' => $space->id],
                        );
                    }
                }
            }
        }

        $dueHomework = Homework::query()
            ->where('status', HomeworkStatus::Scheduled->value)
            ->whereNotNull('assigned_at')
            ->where('assigned_at', '<=', $now)
            ->get();

        foreach ($dueHomework as $hw) {
            $hw->update([
                'status' => HomeworkStatus::Published,
                'published_at' => $now,
            ]);
            $homeworkService->notifyPublishedHomework($hw);
        }
    }
}
