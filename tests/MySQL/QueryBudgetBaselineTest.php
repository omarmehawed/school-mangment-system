<?php

declare(strict_types=1);

namespace Tests\MySQL;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\Concerns\AssertsQueryBudget;
use Tests\MySQL\Support\LargeScalePerfFixture;

/**
 * T-PERF: Establishes and guards SQL query count baselines on a 5,000-student / 50,000-charge
 * MySQL 8.4 dataset across the 6 critical high-traffic surfaces.
 */
final class QueryBudgetBaselineTest extends MySqlTestCase
{
    use AssertsQueryBudget;

    private const PERF_DB_NAME = 'school_management_perf_testing';

    protected static bool $perfDatabaseReady = false;

    /** @var array{admin_id: int, parent_id: int, branch_id: int, academic_year_id: int} */
    private array $fixture;

    protected function configureMySqlTestingConnection(): void
    {
        parent::configureMySqlTestingConnection();

        $baseConfig = Config::get('database.connections.mysql');
        $host = (string) ($baseConfig['host'] ?? '127.0.0.1');
        $port = (string) ($baseConfig['port'] ?? '3306');
        $username = (string) ($baseConfig['username'] ?? 'root');
        $password = (string) ($baseConfig['password'] ?? '');

        $pdo = new PDO("mysql:host={$host};port={$port}", $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->exec('CREATE DATABASE IF NOT EXISTS `'.self::PERF_DB_NAME.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

        Config::set('database.connections.mysql.database', self::PERF_DB_NAME);
        DB::purge('mysql');
        DB::setDefaultConnection('mysql');
    }

    protected function ensureMySqlTestDatabaseMigrated(): void
    {
        if (! self::$perfDatabaseReady) {
            Artisan::call('migrate', ['--database' => 'mysql', '--force' => true]);
            self::$perfDatabaseReady = true;
        }

        $this->fixture = LargeScalePerfFixture::ensureSeeded();
    }

    public function test_query_budgets_hold_across_all_six_high_traffic_surfaces_on_5k_students_and_50k_charges(): void
    {
        $this->assertSame(5000, DB::table('students')->where('student_number', 'like', 'PERF-STU-%')->count());
        $this->assertSame(50000, DB::table('charges')->where('charge_number', 'like', 'PERF-CHG-%')->count());

        $admin = User::query()->findOrFail($this->fixture['admin_id']);
        $parent = User::query()->findOrFail($this->fixture['parent_id']);

        $surfaces = [
            'Student Directory' => ['user' => $admin, 'route' => route('students.index'), 'budget' => 75],
            'Finance Dashboard' => ['user' => $admin, 'route' => route('finance.index'), 'budget' => 45],
            'Bulk Billing Hub' => ['user' => $admin, 'route' => route('finance.hub'), 'budget' => 85],
            'Parent Portal (3 children)' => ['user' => $parent, 'route' => route('portal.parent.fees'), 'budget' => 75],
            'Finance Reports' => ['user' => $admin, 'route' => route('finance.reports.index'), 'budget' => 35],
            'Exam Timetables' => ['user' => $admin, 'route' => route('examinations.timetable.index'), 'budget' => 45],
        ];

        $recorded = [];

        foreach ($surfaces as $label => $spec) {
            $measurement = $this->measureQueryCount(function () use ($spec) {
                return $this->actingAs($spec['user'])->get($spec['route']);
            });

            $response = $measurement['result'];
            $this->assertTrue(
                in_array($response->getStatusCode(), [200, 302], true),
                "[{$label}] Expected 200/302, got {$response->getStatusCode()}."
            );

            $this->assertLessThan(
                $spec['budget'],
                $measurement['count'],
                "[{$label}] Executed {$measurement['count']} queries (budget < {$spec['budget']})."
            );

            $recorded[$label] = [
                'queries' => $measurement['count'],
                'budget' => $spec['budget'],
                'duration_ms' => round($measurement['duration_ms'], 1),
            ];
        }

        // Persist latest measured baselines for audit visibility.
        $lines = [
            '# Query Budget Baselines (T-PERF)',
            '',
            '**Date:** '.date('Y-m-d').' · **Dataset:** MySQL 8.4 (`5,000` students, `5,000` financial accounts, `50,000` charges, `3`-child parent family, `20` exam timetable entries).',
            '',
            '| Surface | Baseline Queries | Guardrail Budget | Measured Wall Time (ms) |',
            '|---|---:|---:|---:|',
        ];
        foreach ($recorded as $label => $stats) {
            $lines[] = sprintf(
                '| %s | %d | < %d | %.1f |',
                $label,
                $stats['queries'],
                $stats['budget'],
                $stats['duration_ms']
            );
        }
        $lines[] = '';
        file_put_contents(base_path('docs/audit/query-budget-baselines.md'), implode("\n", $lines));
    }
}
