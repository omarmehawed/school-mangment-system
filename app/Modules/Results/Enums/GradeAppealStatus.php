<?php

declare(strict_types=1);

namespace App\Modules\Results\Enums;

enum GradeAppealStatus: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
