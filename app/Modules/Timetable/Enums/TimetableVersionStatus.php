<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Enums;

enum TimetableVersionStatus: string
{
    case Draft = 'draft';
    case Validated = 'validated';
    case Approved = 'approved';
    case Published = 'published';
    case Superseded = 'superseded';
    case Archived = 'archived';
}
