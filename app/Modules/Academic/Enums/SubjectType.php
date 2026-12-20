<?php

declare(strict_types=1);

namespace App\Modules\Academic\Enums;

enum SubjectType: string
{
    case Core = 'core';
    case Elective = 'elective';
    case Optional = 'optional';
    case CoCurricular = 'co_curricular';
    case Practical = 'practical';
    case Theoretical = 'theoretical';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $t): string => $t->value, self::cases());
    }
}
