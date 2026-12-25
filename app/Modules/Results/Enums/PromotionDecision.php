<?php

declare(strict_types=1);

namespace App\Modules\Results\Enums;

enum PromotionDecision: string
{
    case Promoted = 'promoted';
    case Repeating = 'repeating';
    case Graduated = 'graduated';
    case Transferred = 'transferred';
    case Withdrawn = 'withdrawn';
    case Pending = 'pending';
}
