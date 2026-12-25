<?php

declare(strict_types=1);

namespace App\Modules\Learning\Jobs;

use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkSubmission;
use App\Modules\Learning\Services\LearningNotificationService;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Sends daily digest due-soon reminders to enrolled students (and eligible guardians)
 * who have not yet submitted homework due within the next 24 hours.
 */
final class NotifyHomeworkDueSoonJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(LearningNotificationService $notifier): void
    {
        $now = now();
        $until = $now->copy()->addHours(24);

        $dueSoon = Homework::query()
            ->where('status', HomeworkStatus::Published->value)
            ->whereNotNull('due_at')
            ->whereBetween('due_at', [$now, $until])
            ->get();

        foreach ($dueSoon as $hw) {
            $submittedStudentIds = HomeworkSubmission::query()
                ->where('homework_id', $hw->id)
                ->pluck('student_id')
                ->all();

            $enrollments = StudentEnrollment::query()
                ->with('student')
                ->where('school_class_id', $hw->school_class_id)
                ->where('academic_year_id', $hw->academic_year_id)
                ->where('enrollment_status', 'active')
                ->when($submittedStudentIds !== [], static fn ($q) => $q->whereNotIn('student_id', $submittedStudentIds))
                ->get();

            foreach ($enrollments as $enr) {
                if ($enr->student !== null) {
                    $notifier->notifyStudentAndGuardians(
                        $enr->student,
                        'homework_due_soon',
                        "Homework due soon: {$hw->title}",
                        "واجب يقترب موعد تسليمه: {$hw->title}",
                        "Due at {$hw->due_at?->toDateTimeString()}",
                        "آخر موعد للتسليم: {$hw->due_at?->toDateTimeString()}",
                        false,
                        ['homework_id' => $hw->id],
                    );
                }
            }
        }
    }
}
