<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Enums;

enum StudentReferralTarget: string
{
    case AcademicSupervisor = 'academic_supervisor';
    case DepartmentHead = 'department_head';
    case StudentAffairs = 'student_affairs';
    case Counselor = 'counselor';
}
