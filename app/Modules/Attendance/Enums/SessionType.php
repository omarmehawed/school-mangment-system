<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Enums;

enum SessionType: string
{
    case Daily = 'daily';
    case Period = 'period';
}
