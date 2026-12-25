<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Enums;

enum ConflictSeverity: string
{
    case Hard = 'hard';
    case Soft = 'soft';
}
