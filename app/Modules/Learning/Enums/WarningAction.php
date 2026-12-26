<?php

declare(strict_types=1);

namespace App\Modules\Learning\Enums;

enum WarningAction: string
{
    case FlagOnly = 'flag_only';
    case Warn = 'warn';
    case AutoSubmit = 'auto_submit';
}
