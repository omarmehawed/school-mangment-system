<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

enum DiscountType: string
{
    case Fixed = 'fixed';
    case Percentage = 'percentage';
}
