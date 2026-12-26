<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Enums;

enum TeacherTaskStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
}
