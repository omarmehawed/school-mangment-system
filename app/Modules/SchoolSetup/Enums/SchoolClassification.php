<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Enums;

enum SchoolClassification: string
{
    case Private = 'private';
    case Public = 'public';
    case International = 'international';
    case Language = 'language';
    case National = 'national';
    case Other = 'other';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
