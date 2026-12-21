<?php

declare(strict_types=1);

namespace App\Modules\Staff\Enums;

enum StaffType: string
{
    case Teacher = 'teacher';
    case Administrative = 'administrative';
    case Support = 'support';
    case Other = 'other';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Teacher => $locale === 'ar' ? 'معلم' : 'Teacher',
            self::Administrative => $locale === 'ar' ? 'إداري' : 'Administrative',
            self::Support => $locale === 'ar' ? 'دعم ومساندة' : 'Support',
            self::Other => $locale === 'ar' ? 'أخرى' : 'Other',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
