<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Enums;

enum RequestStatus: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case PendingInformation = 'pending_information';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Submitted => $locale === 'ar' ? 'مقدّم' : 'Submitted',
            self::UnderReview => $locale === 'ar' ? 'قيد المراجعة' : 'Under Review',
            self::PendingInformation => $locale === 'ar' ? 'بانتظار معلومات' : 'Pending Information',
            self::Approved => $locale === 'ar' ? 'معتمد' : 'Approved',
            self::Rejected => $locale === 'ar' ? 'مرفوض' : 'Rejected',
            self::InProgress => $locale === 'ar' ? 'قيد التنفيذ' : 'In Progress',
            self::Completed => $locale === 'ar' ? 'مكتمل' : 'Completed',
            self::Cancelled => $locale === 'ar' ? 'ملغى' : 'Cancelled',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
