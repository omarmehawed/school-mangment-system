<?php

declare(strict_types=1);

namespace App\Modules\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class VerifyQueueConnectivityJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    /**
     * @var list<int>
     */
    public array $backoff = [5, 15];

    public function __construct(
        public readonly string $cacheKey,
        public readonly string $expectedValue = 'processed',
    ) {}

    public function handle(): void
    {
        Cache::store('redis')->put($this->cacheKey, $this->expectedValue, 120);
    }
}
