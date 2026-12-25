<?php

declare(strict_types=1);

namespace App\Modules\Learning\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * In-app database notification for Phase 12A Learning events (supports daily digest & urgent immediate alerts).
 * Channels (SMS / Email / WhatsApp) plug in at Phase 16 via via().
 */
final class LearningEventNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        private readonly string $eventType,
        private readonly string $titleEn,
        private readonly string $titleAr,
        private readonly string $bodyEn,
        private readonly string $bodyAr,
        private readonly bool $isUrgent = false,
        private readonly bool $isDigest = false,
        private readonly array $payload = [],
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'module' => 'learning',
            'event_type' => $this->eventType,
            'is_urgent' => $this->isUrgent,
            'is_digest' => $this->isDigest,
            'title_en' => $this->titleEn,
            'title_ar' => $this->titleAr,
            'body_en' => $this->bodyEn,
            'body_ar' => $this->bodyAr,
            'payload' => $this->payload,
        ];
    }
}
