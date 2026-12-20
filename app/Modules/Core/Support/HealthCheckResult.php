<?php

declare(strict_types=1);

namespace App\Modules\Core\Support;

final readonly class HealthCheckResult
{
    public const string STATUS_PASS = 'PASS';

    public const string STATUS_WARN = 'WARN';

    public const string STATUS_FAIL = 'FAIL';

    public function __construct(
        public string $component,
        public string $status,
        public string $details = '',
        public bool $critical = true,
    ) {}

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAIL;
    }

    public function isCriticalFailure(): bool
    {
        return $this->critical && $this->isFailed();
    }
}
