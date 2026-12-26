<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Enums;

enum TeacherTaskPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
}
