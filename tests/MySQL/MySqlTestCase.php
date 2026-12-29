<?php

declare(strict_types=1);

namespace Tests\MySQL;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\MySQL\Concerns\InteractsWithMySqlConcurrency;
use Tests\TestCase;

abstract class MySqlTestCase extends TestCase
{
    use InteractsWithMySqlConcurrency;

    protected static bool $mysqlSchemaMigrated = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureMySqlTestingConnection();
        $this->ensureMySqlTestDatabaseMigrated();
    }

    protected function tearDown(): void
    {
        $this->closeConcurrentMySqlConnections();

        parent::tearDown();
    }

    /**
     * Configures the default connection to point at the dedicated MySQL 8.4 test database,
     * even when invoked through the main phpunit.xml (--testsuite=MySQL).
     */
    protected function configureMySqlTestingConnection(): void
    {
        $envFile = $this->parseEnvTestingMySql();

        $host = (string) ($envFile['DB_HOST'] ?? '127.0.0.1');
        $port = (string) ($envFile['DB_PORT'] ?? '3306');
        $database = (string) ($envFile['DB_DATABASE'] ?? 'school_management_testing');
        $username = (string) ($envFile['DB_USERNAME'] ?? 'root');
        $password = (string) ($envFile['DB_PASSWORD'] ?? '');

        if (! str_ends_with($database, '_testing') && ! str_ends_with($database, '_test')) {
            $this->fail("Refusing to run MySQL test suite against non-test database [{$database}].");
        }

        $pdo = new PDO("mysql:host={$host};port={$port}", $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        Config::set('database.default', 'mysql');
        Config::set('database.connections.mysql.host', $host);
        Config::set('database.connections.mysql.port', $port);
        Config::set('database.connections.mysql.database', $database);
        Config::set('database.connections.mysql.username', $username);
        Config::set('database.connections.mysql.password', $password);
        Config::set('database.connections.mysql.url', null);

        DB::purge('mysql');
        DB::setDefaultConnection('mysql');
    }

    /**
     * Ensures the MySQL testing schema is migrated up to date once per process.
     * Subclasses that need a clean wiped schema can call migrateFreshMySqlDatabase() explicitly.
     */
    protected function ensureMySqlTestDatabaseMigrated(): void
    {
        if (self::$mysqlSchemaMigrated) {
            return;
        }

        Artisan::call('migrate', ['--database' => 'mysql', '--force' => true]);
        self::$mysqlSchemaMigrated = true;
    }

    protected function migrateFreshMySqlDatabase(): void
    {
        Artisan::call('migrate:fresh', ['--database' => 'mysql', '--force' => true]);
        self::$mysqlSchemaMigrated = true;
    }

    /**
     * @return array<string, string>
     */
    private function parseEnvTestingMySql(): array
    {
        $path = base_path('.env.testing.mysql');
        if (! is_file($path)) {
            return [];
        }

        $result = [];
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return [];
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || ! str_contains($trimmed, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $trimmed, 2);
            $result[trim($key)] = trim($value, " \t\n\r\0\x0B\"'");
        }

        return $result;
    }
}
