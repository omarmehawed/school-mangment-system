<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Enums;

enum SchoolStatus: string
{
    case SetupIncomplete = 'setup_incomplete';
    case Active = 'active';
    case TemporarilyClosed = 'temporarily_closed';
    case Archived = 'archived';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $s): string => $s->value, self::cases());
    }
}
