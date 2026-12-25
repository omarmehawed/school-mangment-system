<?php

declare(strict_types=1);

namespace App\Modules\Finance\Events;

use App\Modules\Finance\Models\Charge;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ChargeCancelled
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Charge $charge,
        public readonly ?string $reason = null,
    ) {}
}
