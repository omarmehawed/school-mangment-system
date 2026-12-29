<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

enum PaymentAttemptStatus: string
{
    case Initiated = 'initiated';
    case Pending = 'pending';
    case Redirected = 'redirected';
    case Completed = 'completed';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Unknown = 'unknown';
    case UnderReview = 'under_review';
}
