<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Enums;

enum PeriodType: string
{
    case Teaching = 'teaching';
    case Break = 'break';
    case Lunch = 'lunch';
    case Assembly = 'assembly';
    case PrayerBreak = 'prayer_break';
    case Activity = 'activity';
    case Other = 'other';

    public function isTeaching(): bool
    {
        return $this === self::Teaching;
    }

    public function label(?string $locale = null): string
    {
        $isAr = ($locale ?? app()->getLocale()) === 'ar';

        return match ($this) {
            self::Teaching => $isAr ? 'حصة دراسية' : 'Teaching Period',
            self::Break => $isAr ? 'فسحة' : 'Break',
            self::Lunch => $isAr ? 'استراحة غداء' : 'Lunch Break',
            self::Assembly => $isAr ? 'طابور الصباح' : 'Assembly',
            self::PrayerBreak => $isAr ? 'استراحة صلاة' : 'Prayer Break',
            self::Activity => $isAr ? 'نشاط' : 'Activity',
            self::Other => $isAr ? 'أخرى' : 'Other',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
