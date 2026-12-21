<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Enums;

enum AttendanceMode: string
{
    case Daily = 'daily';
    case Period = 'period';
    case Both = 'both';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Daily => $locale === 'ar' ? 'يومي' : 'Daily',
            self::Period => $locale === 'ar' ? 'حسب الحصة' : 'Per Period',
            self::Both => $locale === 'ar' ? 'يومي وحسب الحصة' : 'Daily & Per Period',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $m): string => $m->value, self::cases());
    }
}
