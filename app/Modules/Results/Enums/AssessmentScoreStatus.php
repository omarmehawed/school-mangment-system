<?php

declare(strict_types=1);

namespace App\Modules\Results\Enums;

enum AssessmentScoreStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
}
