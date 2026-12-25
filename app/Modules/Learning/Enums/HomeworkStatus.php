<?php

declare(strict_types=1);

namespace App\Modules\Learning\Enums;

enum HomeworkStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Closed = 'closed';
    case Archived = 'archived';
}
