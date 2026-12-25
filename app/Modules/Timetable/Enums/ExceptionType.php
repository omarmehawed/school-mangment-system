<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Enums;

enum ExceptionType: string
{
    case Moved = 'moved';
    case Cancelled = 'cancelled';
    case RoomChanged = 'room_changed';
    case TimeAdjusted = 'time_adjusted';
}
