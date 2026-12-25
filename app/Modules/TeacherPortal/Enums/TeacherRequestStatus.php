<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Enums;

enum TeacherRequestStatus: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
