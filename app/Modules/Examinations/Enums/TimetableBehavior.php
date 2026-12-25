<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Enums;

enum TimetableBehavior: string
{
    case Normal = 'normal';
    case FlagOnly = 'flag_only';
    case SuspendRegular = 'suspend_regular';
}
