<?php

declare(strict_types=1);

namespace App\Modules\Staff\Enums;

enum FloorSupervisorScopeType: string
{
    case Floor = 'floor';
    case Classes = 'classes';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Floor => $locale === 'ar' ? 'دور كامل' : 'Floor',
            self::Classes => $locale === 'ar' ? 'فصول محددة' : 'Specific Classes',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
