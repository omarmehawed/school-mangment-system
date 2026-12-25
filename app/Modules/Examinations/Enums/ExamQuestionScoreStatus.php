<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Enums;

enum ExamQuestionScoreStatus: string
{
    case Pending = 'pending';
    case Graded = 'graded';
    case Cancelled = 'cancelled';
    case Adjusted = 'adjusted';
}
