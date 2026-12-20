<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Enums;

enum AcademicYearStatus: string
{
    case Draft = 'draft';
    case Planned = 'planned';
    case Active = 'active';
    case Closed = 'closed';
    case Archived = 'archived';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $s): string => $s->value, self::cases());
    }
}
