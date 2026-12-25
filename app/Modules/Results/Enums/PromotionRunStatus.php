<?php

declare(strict_types=1);

namespace App\Modules\Results\Enums;

enum PromotionRunStatus: string
{
    case Checklist = 'checklist';
    case Simulated = 'simulated';
    case Approved = 'approved';
    case Executing = 'executing';
    case Completed = 'completed';
    case Failed = 'failed';
}
