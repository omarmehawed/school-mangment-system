<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Enums;

enum SessionStatus: string
{
    case Open = 'open';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Locked = 'locked';
}
