<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Enums;

enum RegisterDefaultMode: string
{
    case PrefillPresent = 'prefill_present';
    case Blank = 'blank';
}
