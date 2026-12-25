<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Enums;

enum ExamScoreStatus: string
{
    case Draft = 'draft';
    case Graded = 'graded';
    case Moderated = 'moderated';
    case Approved = 'approved';
}
