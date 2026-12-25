<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Enums;

enum TeachingAssignmentRole: string
{
    case Primary = 'primary';
    case CoTeacher = 'co_teacher';
    case Assistant = 'assistant';
}
