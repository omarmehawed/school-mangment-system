<?php

declare(strict_types=1);

namespace App\Modules\Learning\Enums;

enum QuestionType: string
{
    case Mcq = 'mcq';
    case TrueFalse = 'true_false';
    case ShortAnswer = 'short_answer';
    case Essay = 'essay';
    case Matching = 'matching';
    case FillInBlank = 'fill_in_blank';
    case Numerical = 'numerical';
}
