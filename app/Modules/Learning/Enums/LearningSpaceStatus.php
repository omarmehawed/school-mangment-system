<?php

declare(strict_types=1);

namespace App\Modules\Learning\Enums;

enum LearningSpaceStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Archived = 'archived';
}
