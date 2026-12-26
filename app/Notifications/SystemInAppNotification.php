<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

final class SystemInAppNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly string $titleEn,
        public readonly string $titleAr,
        public readonly string $bodyEn,
        public readonly string $bodyAr,
        public readonly string $category = 'general',
        public readonly string $priority = 'normal',
        public readonly ?string $actionUrl = null,
        public readonly array $meta = [],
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
            'title_en' => $this->titleEn,
            'title_ar' => $this->titleAr,
            'body_en' => $this->bodyEn,
            'body_ar' => $this->bodyAr,
            'category' => $this->category,
            'priority' => $this->priority,
            'action_url' => $this->actionUrl,
            'meta' => $this->meta,
        ];
    }
}
