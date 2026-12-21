<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Enums;

enum CaseStatus: string
{
    case Open = 'open';
    case UnderReview = 'under_review';
    case PendingInformation = 'pending_information';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Open => $locale === 'ar' ? 'مفتوحة' : 'Open',
            self::UnderReview => $locale === 'ar' ? 'قيد المراجعة' : 'Under Review',
            self::PendingInformation => $locale === 'ar' ? 'بانتظار معلومات' : 'Pending Information',
            self::InProgress => $locale === 'ar' ? 'قيد التنفيذ' : 'In Progress',
            self::Resolved => $locale === 'ar' ? 'تم الحل' : 'Resolved',
            self::Closed => $locale === 'ar' ? 'مغلقة' : 'Closed',
            self::Cancelled => $locale === 'ar' ? 'ملغاة' : 'Cancelled',
        };
    }

    public function canTransitionTo(self $target): bool
    {
        if ($this === $target) {
            return true;
        }

        return match ($this) {
            self::Open => in_array($target, [self::UnderReview, self::PendingInformation, self::InProgress, self::Resolved, self::Cancelled], true),
            self::UnderReview => in_array($target, [self::PendingInformation, self::InProgress, self::Resolved, self::Closed, self::Cancelled], true),
            self::PendingInformation => in_array($target, [self::UnderReview, self::InProgress, self::Resolved, self::Cancelled], true),
            self::InProgress => in_array($target, [self::PendingInformation, self::Resolved, self::Closed, self::Cancelled], true),
            self::Resolved => in_array($target, [self::Closed, self::InProgress], true),
            self::Closed => $target === self::Open, // reopen with permission
            self::Cancelled => false,
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
