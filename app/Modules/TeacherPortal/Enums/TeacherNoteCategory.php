<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Enums;

enum TeacherNoteCategory: string
{
    case Academic = 'academic';
    case Behavioral = 'behavioral';
    case Support = 'support';
    case Commendation = 'commendation';
}
