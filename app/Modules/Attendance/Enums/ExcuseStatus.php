<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Enums;

enum ExcuseStatus: string
{
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
