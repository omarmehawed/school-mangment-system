<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Enums;

enum ExamScoringRule: string
{
    case Best = 'best';
    case Latest = 'latest';
    case First = 'first';
    case Average = 'average';
}
