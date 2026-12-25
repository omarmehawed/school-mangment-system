<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Enums;

enum EntryType: string
{
    case Teaching = 'teaching';
    case Activity = 'activity';
    case Study = 'study';
    case ApprovedFree = 'approved_free';
}
