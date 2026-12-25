<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Notifications;

use App\Modules\StudentAffairs\Models\ParentSummons;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * In-app database notification dispatched to guardians when a Phase 09 Parent Summons is scheduled.
 */
final class ParentSummonsNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly ParentSummons $summons,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $date = $this->summons->scheduled_date->toDateString();

        return [
            'module' => 'student_affairs',
            'event_type' => 'parent_summons.scheduled',
            'title_en' => "Parent Summons: {$this->summons->summons_number}",
            'title_ar' => "استدعاء ولي أمر: {$this->summons->summons_number}",
            'body_en' => "You have a scheduled parent summons on {$date} ({$this->summons->summons_reason}).",
            'body_ar' => "لديك موعد استدعاء ولي أمر بتاريخ {$date} ({$this->summons->summons_reason}).",
            'is_urgent' => true,
            'meta' => [
                'parent_summons_id' => $this->summons->id,
                'summons_number' => $this->summons->summons_number,
                'student_id' => $this->summons->student_id,
                'scheduled_date' => $date,
            ],
        ];
    }
}
