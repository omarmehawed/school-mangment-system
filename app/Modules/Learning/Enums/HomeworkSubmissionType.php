<?php

declare(strict_types=1);

namespace App\Modules\Learning\Enums;

enum HomeworkSubmissionType: string
{
    case Text = 'text';
    case File = 'file';
    case Objective = 'objective';
    case Mixed = 'mixed';
    case NoSubmission = 'no_submission';
}
