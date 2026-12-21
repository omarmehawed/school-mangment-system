<?php

declare(strict_types=1);

namespace App\Modules\Staff\Enums;

enum AvailabilityType: string
{
    case Available = 'available';
    case Unavailable = 'unavailable';
    case Preferred = 'preferred';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Available => $locale === 'ar' ? 'متاح' : 'Available',
            self::Unavailable => $locale === 'ar' ? 'غير متاح' : 'Unavailable',
            self::Preferred => $locale === 'ar' ? 'مفضّل' : 'Preferred',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
