<?php

declare(strict_types=1);

namespace App\Modules\Finance\Events;

use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\Refund;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ChargeRefunded
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Charge $charge,
        public readonly Refund $refund,
    ) {}
}
