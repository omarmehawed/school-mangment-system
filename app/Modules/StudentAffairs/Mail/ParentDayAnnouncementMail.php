<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Mail;

use App\Modules\StudentAffairs\Models\ParentDay;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class ParentDayAnnouncementMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly ParentDay $parentDay,
        public readonly string $schoolName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->schoolName} — {$this->parentDay->title_en} ({$this->parentDay->event_date->toDateString()})",
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: sprintf(
                '<div style="font-family:system-ui,sans-serif;max-width:600px;margin:0 auto;padding:24px;">'
                .'<h2 style="color:#1d4ed8;">%s — %s</h2>'
                .'<p><strong>Date:</strong> %s (%s – %s)</p>'
                .'<p><strong>Location:</strong> %s</p>'
                .'<p>%s</p>'
                .'<p>You may log in to the Parent Portal to book an appointment slot with your child’s teachers.</p>'
                .'</div>',
                e($this->schoolName),
                e($this->parentDay->title_en),
                e($this->parentDay->event_date->toDateString()),
                e(substr($this->parentDay->start_time, 0, 5)),
                e(substr($this->parentDay->end_time, 0, 5)),
                e($this->parentDay->location ?? 'Main Campus'),
                e($this->parentDay->description ?? 'We invite you to attend Parent Day to follow up on your child’s academic progress.'),
            ),
        );
    }
}
