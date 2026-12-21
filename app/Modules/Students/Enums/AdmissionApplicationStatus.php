<?php

declare(strict_types=1);

namespace App\Modules\Students\Enums;

enum AdmissionApplicationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case PendingDocuments = 'pending_documents';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Waitlisted = 'waitlisted';
    case Withdrawn = 'withdrawn';
    case Cancelled = 'cancelled';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Draft => $locale === 'ar' ? 'مسودة' : 'Draft',
            self::Submitted => $locale === 'ar' ? 'مقدّم' : 'Submitted',
            self::UnderReview => $locale === 'ar' ? 'قيد المراجعة' : 'Under Review',
            self::PendingDocuments => $locale === 'ar' ? 'بانتظار المستندات' : 'Pending Documents',
            self::Accepted => $locale === 'ar' ? 'مقبول' : 'Accepted',
            self::Rejected => $locale === 'ar' ? 'مرفوض' : 'Rejected',
            self::Waitlisted => $locale === 'ar' ? 'قائمة الانتظار' : 'Waitlisted',
            self::Withdrawn => $locale === 'ar' ? 'منسحب' : 'Withdrawn',
            self::Cancelled => $locale === 'ar' ? 'ملغى' : 'Cancelled',
        };
    }

    public function canTransitionTo(self $target): bool
    {
        if ($this === $target) {
            return true;
        }

        return match ($this) {
            self::Draft => in_array($target, [self::Submitted, self::Cancelled], true),
            self::Submitted => in_array($target, [self::UnderReview, self::PendingDocuments, self::Accepted, self::Rejected, self::Waitlisted, self::Withdrawn, self::Cancelled], true),
            self::UnderReview => in_array($target, [self::PendingDocuments, self::Accepted, self::Rejected, self::Waitlisted, self::Withdrawn], true),
            self::PendingDocuments => in_array($target, [self::UnderReview, self::Accepted, self::Rejected, self::Waitlisted, self::Withdrawn], true),
            self::Waitlisted => in_array($target, [self::Accepted, self::Rejected, self::Withdrawn], true),
            self::Accepted => in_array($target, [self::Withdrawn, self::Cancelled], true),
            self::Rejected, self::Withdrawn, self::Cancelled => false,
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
