<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Enums;

enum ExamIncidentStatus: string
{
    case Open = 'open';
    case UnderReview = 'under_review';
    case Resolved = 'resolved';
}
