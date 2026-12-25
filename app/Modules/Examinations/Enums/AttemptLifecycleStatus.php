<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Enums;

enum AttemptLifecycleStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case AutoSubmitted = 'auto_submitted';
    case Expired = 'expired';
    case Abandoned = 'abandoned';
    case Graded = 'graded';
    case Invalidated = 'invalidated';
}
