<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Enums;

enum GradingSystem: string
{
    case Percentage = 'percentage';
    case Numerical = 'numerical';
    case Letter = 'letter';
    case Descriptive = 'descriptive';
    case PassFail = 'pass_fail';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $g): string => $g->value, self::cases());
    }
}
