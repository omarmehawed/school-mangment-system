<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Enums;

enum EarlyDepartureStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
}
