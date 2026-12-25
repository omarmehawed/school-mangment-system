<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Enums;

enum HandoverStatus: string
{
    case Pending = 'pending';
    case Received = 'received';
    case Returned = 'returned';
}
