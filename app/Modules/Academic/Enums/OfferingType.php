<?php

declare(strict_types=1);

namespace App\Modules\Academic\Enums;

enum OfferingType: string
{
    case Required = 'required';
    case Elective = 'elective';
    case Optional = 'optional';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $t): string => $t->value, self::cases());
    }
}
