<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use App\Models\User;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamSeatAllocation;
use App\Modules\Examinations\Notifications\ExamScheduledNotification;
use App\Modules\Examinations\Notifications\ExamScoresPublishedNotification;
use App\Modules\Examinations\Notifications\ExamSeatAssignedNotification;
use App\Modules\Students\Models\Student;
use Illuminate\Notifications\Notification;

/**
 * Dispatches database notifications for Examinations events to students
 * and guardians with `can_receive_school_communications = true`.
 */
final class ExamNotificationService
{
    public function notifyExamScheduled(Exam $exam): int
    {
        $exam->loadMissing(['subject', 'participations.student']);
        $subjectEn = $exam->subject !== null ? $exam->subject->name_en : '';
        $subjectAr = $exam->subject !== null ? $exam->subject->name_ar : '';
        $startStr = $exam->window_start_at !== null ? $exam->window_start_at->format('Y-m-d H:i') : '';

        $titleEn = "Exam Scheduled: {$exam->title}";
        $titleAr = "تم جدولة امتحان: {$exam->title}";
        $bodyEn = trim("Exam {$exam->title} ({$subjectEn}) is scheduled".($startStr !== '' ? " for {$startStr}" : '').'.');
        $bodyAr = trim("تم جدولة امتحان {$exam->title} ({$subjectAr})".($startStr !== '' ? " بتاريخ {$startStr}" : '').'.');

        $payload = [
            'exam_id' => $exam->id,
            'exam_code' => $exam->code,
            'window_start_at' => $exam->window_start_at?->toIso8601String(),
        ];

        $count = 0;
        foreach ($exam->participations as $participation) {
            if ($participation->student === null) {
                continue;
            }
            $count += $this->notifyStudentAndGuardians(
                $participation->student,
                new ExamScheduledNotification($titleEn, $titleAr, $bodyEn, $bodyAr, $payload),
            );
        }

        return $count;
    }

    public function notifySeatAssigned(ExamSeatAllocation $allocation): int
    {
        $allocation->loadMissing(['exam', 'committee', 'classroom', 'student']);
        if ($allocation->student === null || $allocation->exam === null) {
            return 0;
        }

        $exam = $allocation->exam;
        $committeeEn = $allocation->committee !== null ? $allocation->committee->name_en : '';
        $committeeAr = $allocation->committee !== null ? $allocation->committee->name_ar : '';
        $roomName = $allocation->classroom !== null ? $allocation->classroom->name : '';

        $titleEn = "Exam Seat Assigned: {$exam->title}";
        $titleAr = "تحديد رقم الجلوس: {$exam->title}";
        $bodyEn = "Seat {$allocation->seat_number} assigned in {$committeeEn} ({$roomName}).";
        $bodyAr = "تم تخصيص رقم الجلوس {$allocation->seat_number} في لجنة {$committeeAr} ({$roomName}).";

        return $this->notifyStudentAndGuardians(
            $allocation->student,
            new ExamSeatAssignedNotification($titleEn, $titleAr, $bodyEn, $bodyAr, [
                'exam_id' => $exam->id,
                'exam_committee_id' => $allocation->exam_committee_id,
                'classroom_id' => $allocation->classroom_id,
                'seat_number' => $allocation->seat_number,
            ]),
        );
    }

    public function notifyScoresPublished(Exam $exam): int
    {
        $exam->loadMissing(['subject', 'scores.student']);
        $titleEn = "Exam Results Published: {$exam->title}";
        $titleAr = "تم إعلان نتائج الامتحان: {$exam->title}";

        $count = 0;
        foreach ($exam->scores as $score) {
            if ($score->student === null) {
                continue;
            }
            $displayScore = $score->normalized_score ?? $score->raw_score;
            $bodyEn = "Preliminary results for {$exam->title} are now published".($displayScore !== null ? " (Score: {$displayScore}/{$exam->max_score})." : '.');
            $bodyAr = "تم نشر النتائج المبدئية لامتحان {$exam->title}".($displayScore !== null ? " (الدرجة: {$displayScore}/{$exam->max_score})." : '.');

            $count += $this->notifyStudentAndGuardians(
                $score->student,
                new ExamScoresPublishedNotification($titleEn, $titleAr, $bodyEn, $bodyAr, [
                    'exam_id' => $exam->id,
                    'exam_score_id' => $score->id,
                    'normalized_score' => $score->normalized_score,
                    'max_score' => $exam->max_score,
                ]),
            );
        }

        return $count;
    }

    private function notifyStudentAndGuardians(Student $student, Notification $notification): int
    {
        $notified = 0;

        /** @var int|null $studentUserId */
        $studentUserId = $student->getAttribute('user_id');
        if ($studentUserId !== null) {
            $studentUser = User::query()->find($studentUserId);
            if ($studentUser !== null) {
                $studentUser->notify($notification);
                $notified++;
            }
        }

        $guardians = $student->guardians()
            ->wherePivot('can_receive_school_communications', true)
            ->whereNotNull('user_id')
            ->get();

        foreach ($guardians as $guardian) {
            /** @var int|null $guardianUserId */
            $guardianUserId = $guardian->getAttribute('user_id');
            if ($guardianUserId === null) {
                continue;
            }
            $guardianUser = User::query()->find($guardianUserId);
            if ($guardianUser !== null) {
                $guardianUser->notify($notification);
                $notified++;
            }
        }

        return $notified;
    }
}
