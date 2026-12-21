<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Enums;

enum SummonsStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Scheduled = 'scheduled';
    case Sent = 'sent';
    case Acknowledged = 'acknowledged';
    case Attended = 'attended';
    case NoShow = 'no_show';
    case Rescheduled = 'rescheduled';
    case Cancelled = 'cancelled';
    case Closed = 'closed';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Draft => $locale === 'ar' ? 'مسودة' : 'Draft',
            self::PendingApproval => $locale === 'ar' ? 'بانتظار الاعتماد' : 'Pending Approval',
            self::Approved => $locale === 'ar' ? 'معتمد' : 'Approved',
            self::Scheduled => $locale === 'ar' ? 'مجدول' : 'Scheduled',
            self::Sent => $locale === 'ar' ? 'تم الإرسال' : 'Sent',
            self::Acknowledged => $locale === 'ar' ? 'تم الاستلام' : 'Acknowledged',
            self::Attended => $locale === 'ar' ? 'حضر ولي الأمر' : 'Attended',
            self::NoShow => $locale === 'ar' ? 'لم يحضر' : 'No Show',
            self::Rescheduled => $locale === 'ar' ? 'أُعيدت جدولته' : 'Rescheduled',
            self::Cancelled => $locale === 'ar' ? 'ملغى' : 'Cancelled',
            self::Closed => $locale === 'ar' ? 'مغلق' : 'Closed',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
