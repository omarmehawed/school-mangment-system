<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Enums;

enum AttendanceMode: string
{
    case Daily = 'daily';
    case Period = 'period';
    case Both = 'both';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $m): string => $m->value, self::cases());
    }
}
