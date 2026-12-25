<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Enums;

enum GradingLifecycleStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case Moderation = 'moderation';
    case Approved = 'approved';
    case Published = 'published';
    case Locked = 'locked';
}
