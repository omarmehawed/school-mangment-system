<?php

declare(strict_types=1);

namespace App\Modules\Learning\Enums;

enum QuizAttemptStatus: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case AutoSubmitted = 'auto_submitted';
    case Graded = 'graded';
    case Published = 'published';
}
