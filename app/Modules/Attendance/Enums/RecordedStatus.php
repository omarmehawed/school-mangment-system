<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Enums;

enum RecordedStatus: string
{
    case Present = 'present';
    case Absent = 'absent';
    case Late = 'late';
}
