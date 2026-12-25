<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

enum CashDrawerStatus: string
{
    case Open = 'open';
    case ClosedPendingReview = 'closed_pending_review';
    case Verified = 'verified';
    case DiscrepancyFlagged = 'discrepancy_flagged';
}
