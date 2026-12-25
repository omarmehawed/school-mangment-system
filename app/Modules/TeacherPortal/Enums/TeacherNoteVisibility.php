<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Enums;

enum TeacherNoteVisibility: string
{
    case TeacherOnly = 'teacher_only';
    case AcademicStaff = 'academic_staff';
    case StudentAffairs = 'student_affairs';
}
