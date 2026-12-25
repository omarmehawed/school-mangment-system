<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

final class ExamScoresPublishedNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        private readonly string $titleEn,
        private readonly string $titleAr,
        private readonly string $bodyEn,
        private readonly string $bodyAr,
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
            'module' => 'examinations',
            'event_type' => 'exam_scores_published',
            'title_en' => $this->titleEn,
            'title_ar' => $this->titleAr,
            'body_en' => $this->bodyEn,
            'body_ar' => $this->bodyAr,
            'payload' => $this->payload,
        ];
    }
}
