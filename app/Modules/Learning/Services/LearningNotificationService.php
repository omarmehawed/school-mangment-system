<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Learning\Models\LearningSetting;
use App\Modules\Learning\Notifications\LearningEventNotification;
use App\Modules\Students\Models\Student;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Dispatches Learning notifications with Daily Digest grouping for routine notices
 * and immediate delivery for urgent events (grade released, resubmission requested).
 * Strictly respects student_guardians.can_receive_notifications for guardian copies.
 */
final class LearningNotificationService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function notifyUser(
        User $recipient,
        string $eventType,
        string $titleEn,
        string $titleAr,
        string $bodyEn,
        string $bodyAr,
        bool $isUrgent = false,
        array $payload = [],
    ): void {
        $digestEnabled = LearningSetting::current()->daily_digest_enabled;

        // Urgent events ALWAYS bypass daily digest
        if ($isUrgent || ! $digestEnabled) {
            $recipient->notify(new LearningEventNotification(
                $eventType,
                $titleEn,
                $titleAr,
                $bodyEn,
                $bodyAr,
                $isUrgent,
                false,
                $payload,
            ));

            return;
        }

        // Daily digest grouping: merge into today's unread learning digest notification for this user
        $today = now()->toDateString();
        $existing = DatabaseNotification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $recipient->id)
            ->where('type', LearningEventNotification::class)
            ->whereNull('read_at')
            ->whereDate('created_at', $today)
            ->get()
            ->first(static fn (DatabaseNotification $n): bool => (bool) ($n->data['is_digest'] ?? false));

        $item = [
            'event_type' => $eventType,
            'title_en' => $titleEn,
            'title_ar' => $titleAr,
            'body_en' => $bodyEn,
            'body_ar' => $bodyAr,
            'payload' => $payload,
        ];

        if ($existing instanceof DatabaseNotification) {
            $data = $existing->data;
            $items = is_array($data['payload']['items'] ?? null) ? $data['payload']['items'] : [];
            $items[] = $item;
            $count = count($items);
            $data['title_en'] = "Daily Learning Digest ({$count} updates)";
            $data['title_ar'] = "ملخص التعلم اليومي ({$count} تحديثات)";
            $data['body_en'] = implode(' • ', array_slice(array_column($items, 'title_en'), -3));
            $data['body_ar'] = implode(' • ', array_slice(array_column($items, 'title_ar'), -3));
            $data['payload'] = ['date' => $today, 'items' => $items];
            $existing->update(['data' => $data]);

            return;
        }

        $recipient->notify(new LearningEventNotification(
            'daily_digest',
            'Daily Learning Digest (1 update)',
            'ملخص التعلم اليومي (1 تحديث)',
            $titleEn,
            $titleAr,
            false,
            true,
            ['date' => $today, 'items' => [$item]],
        ));
    }

    /**
     * Notifies the student (if they have a user account) and eligible guardians (can_receive_notifications = true).
     *
     * @param  array<string, mixed>  $payload
     */
    public function notifyStudentAndGuardians(
        Student $student,
        string $eventType,
        string $titleEn,
        string $titleAr,
        string $bodyEn,
        string $bodyAr,
        bool $isUrgent = false,
        array $payload = [],
    ): void {
        if ($student->user_id !== null) {
            $studentUser = User::query()->find($student->user_id);
            if ($studentUser !== null) {
                $this->notifyUser($studentUser, $eventType, $titleEn, $titleAr, $bodyEn, $bodyAr, $isUrgent, $payload);
            }
        }

        $guardians = $student->guardians()
            ->wherePivot('can_receive_school_communications', true)
            ->whereNotNull('user_id')
            ->get();

        foreach ($guardians as $guardian) {
            $guardianUser = User::query()->find($guardian->user_id);
            if ($guardianUser !== null) {
                $this->notifyUser($guardianUser, $eventType, $titleEn, $titleAr, $bodyEn, $bodyAr, $isUrgent, $payload);
            }
        }
    }
}
