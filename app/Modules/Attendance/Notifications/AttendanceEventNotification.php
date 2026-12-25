<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * In-app database notification for Attendance events.
 * Designed so external channels (SMS/Email/WhatsApp) can be plugged into `via()` in Phase 16.
 */
final class AttendanceEventNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly string $eventType,
        public readonly string $titleEn,
        public readonly string $titleAr,
        public readonly string $bodyEn,
        public readonly string $bodyAr,
        public readonly array $meta = [],
        public readonly bool $isUrgent = false,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'module' => 'attendance',
            'event_type' => $this->eventType,
            'title_en' => $this->titleEn,
            'title_ar' => $this->titleAr,
            'body_en' => $this->bodyEn,
            'body_ar' => $this->bodyAr,
            'is_urgent' => $this->isUrgent,
            'meta' => $this->meta,
        ];
    }
}
