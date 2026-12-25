<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Enums;

enum SupervisionReason: string
{
    case TeacherAbsent = 'teacher_absent';
    case TeacherLate = 'teacher_late';
    case NoTeacherAssigned = 'no_teacher_assigned';
    case Other = 'other';
}
