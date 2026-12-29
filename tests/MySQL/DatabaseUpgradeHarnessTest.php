<?php

declare(strict_types=1);

namespace Tests\MySQL;

use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\MySQL\Support\UpgradeDatasetHarness;

/**
 * T-UPG: Verifies that migrating from the pre-remediation baseline schema to HEAD
 * against a populated MySQL 8.4 database preserves all legacy financial and exam data.
 *
 * Every future [Migration] task (F-2, F-4, F-6, F-7, X-1, X-3, X-4, X-5) adds its
 * post-upgrade assertions to test_upgrade_from_baseline_preserves_existing_data().
 */
final class DatabaseUpgradeHarnessTest extends MySqlTestCase
{
    private const UPGRADE_DB_NAME = 'school_management_upgrade_testing';

    protected function ensureMySqlTestDatabaseMigrated(): void
    {
        // This test manages its own isolated upgrade database lifecycle.
    }

    public function test_upgrade_from_baseline_preserves_existing_data(): void
    {
        $baseConfig = Config::get('database.connections.mysql');
        $host = (string) ($baseConfig['host'] ?? '127.0.0.1');
        $port = (string) ($baseConfig['port'] ?? '3306');
        $username = (string) ($baseConfig['username'] ?? 'root');
        $password = (string) ($baseConfig['password'] ?? '');

        $pdo = new PDO("mysql:host={$host};port={$port}", $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->exec('DROP DATABASE IF EXISTS `'.self::UPGRADE_DB_NAME.'`');
        $pdo->exec('CREATE DATABASE `'.self::UPGRADE_DB_NAME.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

        $upgradeConfig = $baseConfig;
        $upgradeConfig['database'] = self::UPGRADE_DB_NAME;
        Config::set('database.connections.mysql_upgrade', $upgradeConfig);
        DB::purge('mysql_upgrade');

        try {
            $db = DB::connection('mysql_upgrade');

            /** @var Migrator $migrator */
            $migrator = app('migrator');
            $migrator->setConnection('mysql_upgrade');

            if (! $migrator->repositoryExists()) {
                $migrator->getRepository()->createRepository();
            }

            $allFiles = $migrator->getMigrationFiles([database_path('migrations')]);
            ksort($allFiles);

            $baselineFiles = [];
            $upgradeFiles = [];
            foreach ($allFiles as $name => $path) {
                if (strcmp($name, UpgradeDatasetHarness::BASELINE_MIGRATION) <= 0) {
                    $baselineFiles[$name] = $path;
                } else {
                    $upgradeFiles[$name] = $path;
                }
            }

            $this->assertNotEmpty($baselineFiles, 'Baseline migrations must be discovered.');

            // 1. Migrate isolated DB to the pre-remediation baseline schema.
            $migrator->runPending($baselineFiles);

            // 2. Seed realistic legacy multi-branch finance + exam dataset.
            UpgradeDatasetHarness::seed($db);

            // 3. Snapshot all invariants before applying post-baseline migrations.
            $before = UpgradeDatasetHarness::snapshot($db);

            // 4. Apply all post-baseline remediation migrations on top of the live data.
            if ($upgradeFiles !== []) {
                $migrator->runPending($upgradeFiles);
            }

            // 5. Re-snapshot and assert every invariant is preserved.
            $after = UpgradeDatasetHarness::snapshot($db);

            $this->assertSame($before['counts'], $after['counts'], 'Row counts must be preserved across upgrade.');
            $this->assertSame($before['sums'], $after['sums'], 'Financial totals must be preserved across upgrade.');
            $this->assertSame($before['numbers'], $after['numbers'], 'Document & account numbers must be preserved.');
            $this->assertSame($before['currencies'], $after['currencies'], 'Historical currencies must be preserved.');
            $this->assertSame($before['branch_links'], $after['branch_links'], 'Branch relationships must be preserved.');

            // P0-1 post-upgrade assertion: void tracking columns exist on expense tables.
            $schema = $db->getSchemaBuilder();
            $this->assertTrue($schema->hasColumns('school_expenses', ['voided_at', 'voided_by', 'void_reason']));
            $this->assertTrue($schema->hasColumns('school_expense_payments', ['voided_at', 'voided_by', 'void_reason']));

            // P0-6 & P0-8 post-upgrade assertions: idempotency table & aligned payment_events columns exist.
            $this->assertTrue($schema->hasTable('financial_idempotency_keys'));
            $this->assertTrue($schema->hasColumns('payment_events', ['payment_attempt_id', 'gateway_code', 'signature_verified', 'processed_at']));

            // Phase 2A & 2C post-upgrade assertions: stored_files table & enrollment/year guards exist.
            $this->assertTrue($schema->hasTable('stored_files'));
            $this->assertTrue($schema->hasColumn('student_enrollments', 'active_enrollment_guard'));
            $this->assertTrue($schema->hasColumn('academic_years', 'current_year_guard'));

            // Phase 3 post-upgrade assertions: sequences, installment_charges pivot, legacy charge_id backfill, refunds, attempts, reconciliations.
            $this->assertTrue($schema->hasTable('document_sequences'));
            $this->assertTrue($schema->hasTable('installment_charges'));
            $this->assertTrue($schema->hasTable('payment_attempt_status_changes'));
            $this->assertTrue($schema->hasTable('payment_reconciliations'));
            $this->assertTrue($schema->hasColumn('charges', 'waived_amount'));
            $this->assertSame(0, $db->table('installments')->whereNull('charge_id')->count(), 'Legacy single-charge installments must be backfilled with charge_id.');
        } finally {
            DB::purge('mysql_upgrade');
            $pdo->exec('DROP DATABASE IF EXISTS `'.self::UPGRADE_DB_NAME.'`');
        }
    }
}
