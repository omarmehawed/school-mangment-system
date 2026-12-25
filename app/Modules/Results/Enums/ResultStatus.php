<?php

declare(strict_types=1);

namespace App\Modules\Results\Enums;

enum ResultStatus: string
{
    case Draft = 'draft';
    case Calculated = 'calculated';
    case Reviewed = 'reviewed';
    case Approved = 'approved';
    case Published = 'published';
}
