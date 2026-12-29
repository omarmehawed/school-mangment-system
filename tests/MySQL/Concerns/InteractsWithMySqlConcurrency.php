<?php

declare(strict_types=1);

namespace Tests\MySQL\Concerns;

use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

trait InteractsWithMySqlConcurrency
{
    /** @var list<string> */
    private array $concurrentConnectionNames = [];

    /**
     * Opens a fresh, independent MySQL connection pointing to the active test database
     * so tests can exercise real InnoDB row locks (SELECT ... FOR UPDATE) and races.
     */
    protected function openSecondMySqlConnection(
        int $lockWaitTimeoutSeconds = 1,
        string $name = 'mysql_concurrent'
    ): Connection {
        $baseConfig = Config::get('database.connections.mysql');

        Config::set("database.connections.{$name}", $baseConfig);
        DB::purge($name);

        $connection = DB::connection($name);
        $connection->statement('SET SESSION innodb_lock_wait_timeout = '.max(1, $lockWaitTimeoutSeconds));

        if (! in_array($name, $this->concurrentConnectionNames, true)) {
            $this->concurrentConnectionNames[] = $name;
        }

        return $connection;
    }

    /**
     * Closes and purges any secondary MySQL connections opened during the test.
     */
    protected function closeConcurrentMySqlConnections(): void
    {
        foreach ($this->concurrentConnectionNames as $name) {
            try {
                $connection = DB::connection($name);
                while ($connection->transactionLevel() > 0) {
                    $connection->rollBack();
                }
            } catch (\Throwable) {
                // Ignore disconnect errors during teardown.
            }

            DB::purge($name);
        }

        $this->concurrentConnectionNames = [];
    }

    /**
     * Asserts that a second independent MySQL connection cannot acquire a FOR UPDATE lock
     * on the specified row because the primary connection currently holds the InnoDB lock.
     */
    protected function assertRowLockedForUpdate(
        string $table,
        string $column,
        mixed $value,
        int $lockWaitTimeoutSeconds = 1
    ): void {
        $second = $this->openSecondMySqlConnection($lockWaitTimeoutSeconds);
        $second->beginTransaction();

        try {
            $second->table($table)
                ->where($column, $value)
                ->lockForUpdate()
                ->first();

            $second->rollBack();
            $this->fail("Expected row [{$table}.{$column}={$value}] to be locked for update, but second connection acquired it.");
        } catch (QueryException $e) {
            if ($second->transactionLevel() > 0) {
                $second->rollBack();
            }

            $driverCode = (int) ($e->errorInfo[1] ?? 0);
            $this->assertSame(
                1205,
                $driverCode,
                "Expected InnoDB lock wait timeout (MySQL error 1205), got [{$driverCode}]: {$e->getMessage()}"
            );
        }
    }

    /**
     * Asserts that executing the callback triggers a MySQL unique constraint violation (error 1062).
     */
    protected function assertUniqueConstraintViolation(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Expected MySQL unique constraint violation (error 1062), but operation succeeded.');
        } catch (UniqueConstraintViolationException $e) {
            $driverCode = (int) ($e->errorInfo[1] ?? 0);
            $this->assertSame(1062, $driverCode, "Expected MySQL duplicate entry error 1062, got [{$driverCode}].");
        } catch (QueryException $e) {
            $driverCode = (int) ($e->errorInfo[1] ?? 0);
            $this->assertSame(
                1062,
                $driverCode,
                "Expected MySQL unique constraint violation (1062), got [{$driverCode}]: {$e->getMessage()}"
            );
        }
    }
}
