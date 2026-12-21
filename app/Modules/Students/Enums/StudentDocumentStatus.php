<?php

declare(strict_types=1);

namespace App\Modules\Students\Enums;

enum StudentDocumentStatus: string
{
    case Missing = 'missing';
    case Uploaded = 'uploaded';
    case UnderReview = 'under_review';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Expired = 'expired';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Missing => $locale === 'ar' ? 'مفقود' : 'Missing',
            self::Uploaded => $locale === 'ar' ? 'مرفوع' : 'Uploaded',
            self::UnderReview => $locale === 'ar' ? 'قيد المراجعة' : 'Under Review',
            self::Accepted => $locale === 'ar' ? 'مقبول' : 'Accepted',
            self::Rejected => $locale === 'ar' ? 'مرفوض' : 'Rejected',
            self::Expired => $locale === 'ar' ? 'منتهي الصلاحية' : 'Expired',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
