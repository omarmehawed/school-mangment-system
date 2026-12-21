<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Enums;

enum CertificateStatus: string
{
    case Draft = 'draft';
    case Generated = 'generated';
    case Issued = 'issued';
    case Cancelled = 'cancelled';
    case Reissued = 'reissued';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Draft => $locale === 'ar' ? 'مسودة' : 'Draft',
            self::Generated => $locale === 'ar' ? 'تم التوليد' : 'Generated',
            self::Issued => $locale === 'ar' ? 'صادرة' : 'Issued',
            self::Cancelled => $locale === 'ar' ? 'ملغاة' : 'Cancelled',
            self::Reissued => $locale === 'ar' ? 'أُعيد إصدارها' : 'Reissued',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
