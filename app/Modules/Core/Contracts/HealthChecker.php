<?php

declare(strict_types=1);

namespace App\Modules\Core\Contracts;

use App\Modules\Core\Support\HealthCheckResult;

interface HealthChecker
{
    /**
     * Execute all configured system health checks.
     *
     * @return list<HealthCheckResult>
     */
    public function run(): array;

    /**
     * Determine whether all critical checks passed.
     *
     * @param  list<HealthCheckResult>  $results
     */
    public function isHealthy(array $results): bool;
}
