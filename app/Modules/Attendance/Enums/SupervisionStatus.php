<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Enums;

enum SupervisionStatus: string
{
    case Active = 'active';
    case HandedOver = 'handed_over';
    case Ended = 'ended';
}
