<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

enum PriceListStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
