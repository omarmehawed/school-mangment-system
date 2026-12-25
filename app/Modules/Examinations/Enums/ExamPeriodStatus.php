<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Enums;

enum ExamPeriodStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Closed = 'closed';
    case Archived = 'archived';
}
