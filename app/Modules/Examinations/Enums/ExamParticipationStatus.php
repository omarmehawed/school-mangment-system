<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Enums;

enum ExamParticipationStatus: string
{
    case Expected = 'expected';
    case Present = 'present';
    case Absent = 'absent';
    case AbsentExcused = 'absent_excused';
    case Withdrawn = 'withdrawn';
    case Cancelled = 'cancelled';
}
