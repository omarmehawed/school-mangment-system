<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Enums;

enum RequestPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
    case Urgent = 'urgent';
}
