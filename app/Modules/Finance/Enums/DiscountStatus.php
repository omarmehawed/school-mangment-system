<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

enum DiscountStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Revoked = 'revoked';
}
