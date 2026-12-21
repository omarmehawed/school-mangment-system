<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Enums;

enum IncidentStatus: string
{
    case Reported = 'reported';
    case UnderReview = 'under_review';
    case AwaitingStatements = 'awaiting_statements';
    case PendingDecision = 'pending_decision';
    case Resolved = 'resolved';
    case Closed = 'closed';
    case Dismissed = 'dismissed';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Reported => $locale === 'ar' ? 'مُبلّغ عنها' : 'Reported',
            self::UnderReview => $locale === 'ar' ? 'قيد المراجعة' : 'Under Review',
            self::AwaitingStatements => $locale === 'ar' ? 'بانتظار الإفادات' : 'Awaiting Statements',
            self::PendingDecision => $locale === 'ar' ? 'بانتظار القرار' : 'Pending Decision',
            self::Resolved => $locale === 'ar' ? 'تمت المعالجة' : 'Resolved',
            self::Closed => $locale === 'ar' ? 'مغلقة' : 'Closed',
            self::Dismissed => $locale === 'ar' ? 'مرفوضة / غير مثبتة' : 'Dismissed',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
