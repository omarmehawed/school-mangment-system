<?php

declare(strict_types=1);

use App\Modules\Core\Contracts\HealthChecker;
use App\Modules\Core\Support\HealthCheckResult;

test('app:health-check command succeeds when all critical checks pass', function (): void {
    $this->artisan('app:health-check')
        ->expectsOutputToContain('SCHOOL LMS - SYSTEM HEALTH CHECK')
        ->expectsOutputToContain('Laravel Application')
        ->expectsOutputToContain('PHP Runtime')
        ->expectsOutputToContain('MySQL Connection')
        ->expectsOutputToContain('Redis Connection')
        ->expectsOutputToContain('Queue Configuration')
        ->expectsOutputToContain('Private Storage')
        ->expectsOutputToContain('Mail Configuration')
        ->expectsOutputToContain('Horizon Configuration')
        ->expectsOutputToContain('Overall Status: HEALTHY')
        ->assertSuccessful();
});

test('app:health-check command returns failure exit code when a critical check fails', function (): void {
    $this->app->instance(HealthChecker::class, new class implements HealthChecker
    {
        public function run(): array
        {
            return [
                new HealthCheckResult('Laravel Application', HealthCheckResult::STATUS_PASS, 'ok', true),
                new HealthCheckResult('MySQL Connection', HealthCheckResult::STATUS_FAIL, 'down', true),
            ];
        }

        public function isHealthy(array $results): bool
        {
            return false;
        }
    });

    $this->artisan('app:health-check')
        ->expectsOutputToContain('MySQL Connection')
        ->expectsOutputToContain('FAIL')
        ->expectsOutputToContain('Overall Status: UNHEALTHY')
        ->assertFailed();
});
