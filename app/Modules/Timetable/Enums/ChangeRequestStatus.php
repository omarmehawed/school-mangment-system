<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Enums;

enum ChangeRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Countered = 'countered';
}
