<?php

declare(strict_types=1);

namespace App\Modules\Results\Enums;

enum AssessmentScoreSource: string
{
    case HomeworkSummary = 'homework_summary';
    case ExamSummary = 'exam_summary';
    case Manual = 'manual';
}
