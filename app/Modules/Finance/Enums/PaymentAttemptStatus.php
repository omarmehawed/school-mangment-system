<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

enum PaymentAttemptStatus: string
{
    case Initiated = 'initiated';
    case Redirected = 'redirected';
    case Completed = 'completed';
    case Failed = 'failed';
    case Expired = 'expired';
}
