<?php

declare(strict_types=1);

namespace App\Modules\Academic\Enums;

enum CurriculumVersionStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Retired = 'retired';
    case Archived = 'archived';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $s): string => $s->value, self::cases());
    }
}
