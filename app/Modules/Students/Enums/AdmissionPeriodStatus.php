<?php

declare(strict_types=1);

namespace App\Modules\Students\Enums;

enum AdmissionPeriodStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case Suspended = 'suspended';
    case Closed = 'closed';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Draft => $locale === 'ar' ? 'مسودة' : 'Draft',
            self::Open => $locale === 'ar' ? 'مفتوحة' : 'Open',
            self::Suspended => $locale === 'ar' ? 'معلقة مؤقتاً' : 'Suspended',
            self::Closed => $locale === 'ar' ? 'مغلقة' : 'Closed',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
