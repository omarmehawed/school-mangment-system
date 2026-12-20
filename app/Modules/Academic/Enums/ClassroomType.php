<?php

declare(strict_types=1);

namespace App\Modules\Academic\Enums;

enum ClassroomType: string
{
    case Standard = 'standard';
    case ComputerLab = 'computer_lab';
    case ScienceLab = 'science_lab';
    case Laboratory = 'laboratory';
    case ArtRoom = 'art_room';
    case SportsHall = 'sports_hall';
    case Auditorium = 'auditorium';
    case Other = 'other';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $t): string => $t->value, self::cases());
    }
}
