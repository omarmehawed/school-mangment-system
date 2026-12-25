<?php

declare(strict_types=1);

namespace App\Modules\Core\Services;

use App\Modules\Core\Contracts\HealthChecker;
use App\Modules\Core\Support\HealthCheckResult;
use App\Shared\Support\StoragePaths;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Horizon\Horizon;
use Throwable;

final class SystemHealthService implements HealthChecker
{
    /**
     * @return list<HealthCheckResult>
     */
    public function run(): array
    {
        return [
            $this->checkLaravelApplication(),
            $this->checkPhpRuntime(),
            $this->checkDatabaseConnection(),
            $this->checkRedisConnection(),
            $this->checkQueueConfiguration(),
            $this->checkPrivateStorage(),
            $this->checkMailConfiguration(),
            $this->checkHorizonConfiguration(),
            $this->checkPdfRendering(),
        ];
    }

    /**
     * @param  list<HealthCheckResult>  $results
     */
    public function isHealthy(array $results): bool
    {
        foreach ($results as $result) {
            if ($result->isCriticalFailure()) {
                return false;
            }
        }

        return true;
    }

    private function checkLaravelApplication(): HealthCheckResult
    {
        $hasKey = is_string(Config::get('app.key')) && Config::get('app.key') !== '';
        $env = (string) Config::get('app.env', 'unknown');

        if (! $hasKey) {
            return new HealthCheckResult(
                component: 'Laravel Application',
                status: HealthCheckResult::STATUS_FAIL,
                details: 'APP_KEY is not configured',
                critical: true,
            );
        }

        return new HealthCheckResult(
            component: 'Laravel Application',
            status: HealthCheckResult::STATUS_PASS,
            details: sprintf('v%s (%s)', Application::VERSION, $env),
            critical: true,
        );
    }

    private function checkPhpRuntime(): HealthCheckResult
    {
        $supported = version_compare(PHP_VERSION, '8.3.0', '>=');

        return new HealthCheckResult(
            component: 'PHP Runtime',
            status: $supported ? HealthCheckResult::STATUS_PASS : HealthCheckResult::STATUS_FAIL,
            details: sprintf('PHP %s', PHP_VERSION),
            critical: true,
        );
    }

    private function checkDatabaseConnection(): HealthCheckResult
    {
        $connection = (string) Config::get('database.default', 'mysql');

        try {
            DB::connection($connection)->select('SELECT 1');

            return new HealthCheckResult(
                component: 'MySQL Connection',
                status: HealthCheckResult::STATUS_PASS,
                details: sprintf('driver=%s', $connection),
                critical: true,
            );
        } catch (Throwable $e) {
            return new HealthCheckResult(
                component: 'MySQL Connection',
                status: HealthCheckResult::STATUS_FAIL,
                details: 'Unable to connect to database',
                critical: true,
            );
        }
    }

    private function checkRedisConnection(): HealthCheckResult
    {
        $cacheDriver = (string) Config::get('cache.default', 'array');

        if ($cacheDriver === 'array' && Config::get('app.env') === 'testing') {
            return new HealthCheckResult(
                component: 'Redis Connection',
                status: HealthCheckResult::STATUS_PASS,
                details: 'testing mode (array cache)',
                critical: false,
            );
        }

        try {
            $pong = Redis::connection()->ping();
            $ok = $pong === true || (is_string($pong) && strtoupper($pong) === 'PONG');

            return new HealthCheckResult(
                component: 'Redis Connection',
                status: $ok ? HealthCheckResult::STATUS_PASS : HealthCheckResult::STATUS_FAIL,
                details: $ok ? 'PONG' : 'Unexpected ping response',
                critical: true,
            );
        } catch (Throwable) {
            return new HealthCheckResult(
                component: 'Redis Connection',
                status: HealthCheckResult::STATUS_FAIL,
                details: 'Unable to reach Redis server',
                critical: true,
            );
        }
    }

    private function checkQueueConfiguration(): HealthCheckResult
    {
        $connection = (string) Config::get('queue.default', '');
        $driver = Config::get("queue.connections.{$connection}.driver");

        if (! is_string($driver) || $driver === '') {
            return new HealthCheckResult(
                component: 'Queue Configuration',
                status: HealthCheckResult::STATUS_FAIL,
                details: 'Queue connection is not configured',
                critical: true,
            );
        }

        return new HealthCheckResult(
            component: 'Queue Configuration',
            status: HealthCheckResult::STATUS_PASS,
            details: sprintf('connection=%s (%s)', $connection, $driver),
            critical: true,
        );
    }

    private function checkPrivateStorage(): HealthCheckResult
    {
        $disk = Storage::disk(StoragePaths::DISK_PRIVATE);
        $probePath = StoragePaths::healthCheckProbe(Str::uuid()->toString());
        $payload = 'health-check-'.Str::random(12);

        try {
            $written = $disk->put($probePath, $payload);
            $readBack = $written ? $disk->get($probePath) : null;

            if (! $written || $readBack !== $payload) {
                return new HealthCheckResult(
                    component: 'Private Storage',
                    status: HealthCheckResult::STATUS_FAIL,
                    details: 'Write/read verification failed',
                    critical: true,
                );
            }

            return new HealthCheckResult(
                component: 'Private Storage',
                status: HealthCheckResult::STATUS_PASS,
                details: sprintf('disk=%s (write/read/delete ok)', StoragePaths::DISK_PRIVATE),
                critical: true,
            );
        } catch (Throwable) {
            return new HealthCheckResult(
                component: 'Private Storage',
                status: HealthCheckResult::STATUS_FAIL,
                details: 'Storage operation threw an exception',
                critical: true,
            );
        } finally {
            if ($disk->exists($probePath)) {
                $disk->delete($probePath);
            }
        }
    }

    private function checkMailConfiguration(): HealthCheckResult
    {
        $mailer = (string) Config::get('mail.default', '');
        $transport = Config::get("mail.mailers.{$mailer}.transport");

        if (! is_string($transport) || $transport === '') {
            return new HealthCheckResult(
                component: 'Mail Configuration',
                status: HealthCheckResult::STATUS_FAIL,
                details: 'Default mailer transport is not configured',
                critical: false,
            );
        }

        return new HealthCheckResult(
            component: 'Mail Configuration',
            status: HealthCheckResult::STATUS_PASS,
            details: sprintf('mailer=%s (%s)', $mailer, $transport),
            critical: false,
        );
    }

    private function checkHorizonConfiguration(): HealthCheckResult
    {
        if (! class_exists(Horizon::class)) {
            return new HealthCheckResult(
                component: 'Horizon Configuration',
                status: HealthCheckResult::STATUS_WARN,
                details: 'laravel/horizon package not installed',
                critical: false,
            );
        }

        $defaults = Config::get('horizon.defaults');
        $configured = is_array($defaults) && $defaults !== [];

        return new HealthCheckResult(
            component: 'Horizon Configuration',
            status: $configured ? HealthCheckResult::STATUS_PASS : HealthCheckResult::STATUS_FAIL,
            details: $configured ? sprintf('use=%s', (string) Config::get('horizon.use', 'default')) : 'Horizon defaults missing',
            critical: false,
        );
    }

    private function checkPdfRendering(): HealthCheckResult
    {
        try {
            $service = app(ChromiumPdfService::class);
            $binary = $service->resolveChromiumBinary();
            $pdf = $service->renderHtmlToPdf('<!doctype html><html><body><p>PDF health probe</p></body></html>');

            if (! str_starts_with($pdf, '%PDF-') || strlen($pdf) < 500) {
                return new HealthCheckResult(
                    component: 'PDF Renderer (Chromium)',
                    status: HealthCheckResult::STATUS_FAIL,
                    details: 'Chromium produced invalid or empty PDF output',
                    critical: true,
                );
            }

            return new HealthCheckResult(
                component: 'PDF Renderer (Chromium)',
                status: HealthCheckResult::STATUS_PASS,
                details: sprintf('binary=%s (%d bytes)', basename($binary), strlen($pdf)),
                critical: true,
            );
        } catch (Throwable $e) {
            return new HealthCheckResult(
                component: 'PDF Renderer (Chromium)',
                status: HealthCheckResult::STATUS_FAIL,
                details: $e->getMessage(),
                critical: true,
            );
        }
    }
}
