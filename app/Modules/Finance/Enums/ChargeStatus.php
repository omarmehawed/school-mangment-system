<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

enum ChargeStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Discounted = 'discounted';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case Waived = 'waived';
}
