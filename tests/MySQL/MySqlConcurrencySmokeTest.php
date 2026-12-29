<?php

declare(strict_types=1);

namespace Tests\MySQL;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MySqlConcurrencySmokeTest extends MySqlTestCase
{
    public function test_runs_against_real_mysql_8_4_database(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());

        $row = DB::selectOne('SELECT VERSION() AS version, DATABASE() AS db');
        $this->assertNotNull($row);
        $this->assertStringStartsWith('8.4.', (string) $row->version);
        $this->assertSame('school_management_testing', (string) $row->db);
    }

    public function test_select_for_update_blocks_a_second_connection_and_releases_on_commit(): void
    {
        $table = '_tmp_mysql_lock_smoke';
        Schema::dropIfExists($table);
        Schema::create($table, function ($t): void {
            $t->id();
            $t->string('code')->unique();
            $t->unsignedInteger('balance')->default(0);
        });

        try {
            $id = DB::table($table)->insertGetId([
                'code' => 'LOCK-001',
                'balance' => 100,
            ]);

            // Connection 1 acquires an InnoDB row lock via SELECT ... FOR UPDATE.
            DB::beginTransaction();
            $locked = DB::table($table)->where('id', $id)->lockForUpdate()->first();
            $this->assertNotNull($locked);

            // Connection 2 must be blocked and time out with MySQL error 1205.
            $this->assertRowLockedForUpdate($table, 'id', $id, lockWaitTimeoutSeconds: 1);

            DB::table($table)->where('id', $id)->update(['balance' => 250]);
            DB::commit();

            // After Connection 1 commits, Connection 2 can lock and read the updated row immediately.
            $second = $this->openSecondMySqlConnection(1);
            $second->beginTransaction();
            $afterCommit = $second->table($table)->where('id', $id)->lockForUpdate()->first();
            $second->commit();

            $this->assertNotNull($afterCommit);
            $this->assertSame(250, (int) $afterCommit->balance);
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Schema::dropIfExists($table);
        }
    }

    public function test_unique_index_raises_mysql_duplicate_entry_violation(): void
    {
        $table = '_tmp_mysql_unique_smoke';
        Schema::dropIfExists($table);
        Schema::create($table, function ($t): void {
            $t->id();
            $t->string('code')->unique();
        });

        try {
            DB::table($table)->insert(['code' => 'UNIQ-001']);

            $this->assertUniqueConstraintViolation(function () use ($table): void {
                DB::table($table)->insert(['code' => 'UNIQ-001']);
            });
        } finally {
            Schema::dropIfExists($table);
        }
    }
}
