<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Enums;

enum StudentReferralStatus: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Closed = 'closed';
}
