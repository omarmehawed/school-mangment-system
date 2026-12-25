<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

enum InstallmentStatus: string
{
    case Upcoming = 'upcoming';
    case Due = 'due';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Overdue = 'overdue';
    case Waived = 'waived';
}
