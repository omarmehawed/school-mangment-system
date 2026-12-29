<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

trait AssertsQueryBudget
{
    private bool $queryBudgetMeasuring = false;

    /**
     * Executes $callback while counting every SQL query executed across all connections,
     * failing with top repeated query fingerprints if count >= $maxQueries.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    protected function assertQueryCountLessThan(int $maxQueries, callable $callback, string $label = ''): mixed
    {
        $measurement = $this->measureQueryCount($callback);

        if ($measurement['count'] >= $maxQueries) {
            $top = array_slice($measurement['fingerprints'], 0, 5, true);
            $summary = [];
            foreach ($top as $sql => $hits) {
                $summary[] = "  [{$hits}x] {$sql}";
            }

            $prefix = $label !== '' ? "[{$label}] " : '';
            $this->fail(
                "{$prefix}Expected fewer than {$maxQueries} SQL queries, executed {$measurement['count']} "
                .'('.round($measurement['duration_ms'], 1)."ms).\nTop repeated queries:\n".implode("\n", $summary)
            );
        }

        $this->assertLessThan($maxQueries, $measurement['count']);

        return $measurement['result'];
    }

    /**
     * Measures total SQL query count, wall duration, and normalized query fingerprints.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return array{count: int, duration_ms: float, result: TReturn, fingerprints: array<string, int>}
     */
    protected function measureQueryCount(callable $callback): array
    {
        $count = 0;
        $fingerprints = [];
        $this->queryBudgetMeasuring = true;

        DB::listen(function (QueryExecuted $query) use (&$count, &$fingerprints): void {
            if (! $this->queryBudgetMeasuring) {
                return;
            }
            $count++;
            $normalized = preg_replace('/\s+/', ' ', trim($query->sql)) ?? $query->sql;
            $normalized = preg_replace('/\b\d+\b/', '?', $normalized) ?? $normalized;
            $fingerprints[$normalized] = ($fingerprints[$normalized] ?? 0) + 1;
        });

        $start = microtime(true);
        try {
            $result = $callback();
        } finally {
            $this->queryBudgetMeasuring = false;
        }
        $durationMs = (microtime(true) - $start) * 1000.0;

        arsort($fingerprints);

        return [
            'count' => $count,
            'duration_ms' => $durationMs,
            'result' => $result,
            'fingerprints' => $fingerprints,
        ];
    }
}
