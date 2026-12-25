<?php

declare(strict_types=1);

namespace App\Modules\Learning\Enums;

enum SubmissionStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case LateSubmitted = 'late_submitted';
    case UnderReview = 'under_review';
    case Graded = 'graded';
    case Returned = 'returned';
    case ResubmissionRequired = 'resubmission_required';
}
