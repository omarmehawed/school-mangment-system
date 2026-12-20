<?php

declare(strict_types=1);

namespace App\Shared\Support;

final class StoragePaths
{
    public const string DISK_PRIVATE = 'local';

    public const string DISK_PUBLIC = 'public';

    public const string DISK_TEMPORARY = 'temporary';

    public const string DISK_CLOUD = 'r2';

    public const string HEALTH_CHECK_PREFIX = '_health-check';

    public static function healthCheckProbe(string $token): string
    {
        return self::HEALTH_CHECK_PREFIX.'/probe-'.$token.'.txt';
    }
}
