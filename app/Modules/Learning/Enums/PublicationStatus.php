<?php

declare(strict_types=1);

namespace App\Modules\Learning\Enums;

enum PublicationStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Hidden = 'hidden';
}
