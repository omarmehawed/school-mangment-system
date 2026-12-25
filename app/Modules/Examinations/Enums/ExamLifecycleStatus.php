<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Enums;

enum ExamLifecycleStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Ready = 'ready';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Archived = 'archived';
}
