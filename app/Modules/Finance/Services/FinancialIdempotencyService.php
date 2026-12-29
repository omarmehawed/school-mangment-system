<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * P0-6: Concurrency-safe idempotency guard for financial mutations
 * (invoice creation, payment allocation, charge generation, refunds).
 */
final class FinancialIdempotencyService
{
    /**
     * Executes $callback at most once for a given ($operation, $idempotencyKey).
     * When replayed with the same key, returns the stored resource via $resolver (if provided)
     * or the stored response payload without re-running $callback.
     *
     * @template TResult
     *
     * @param  callable(): array{resource_type: string, resource_id: int|null, result: TResult, payload?: array<string, mixed>}  $callback
     * @param  (callable(int|null, array<string, mixed>): TResult)|null  $resolver
     * @return TResult
     */
    public function run(
        string $operation,
        ?string $idempotencyKey,
        callable $callback,
        ?callable $resolver = null,
    ): mixed {
        $key = $idempotencyKey !== null ? trim($idempotencyKey) : '';
        if ($key === '') {
            return $callback()['result'];
        }

        return DB::transaction(static function () use ($operation, $key, $callback, $resolver): mixed {
            $existing = DB::table('financial_idempotency_keys')
                ->where('operation', $operation)
                ->where('idempotency_key', $key)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                $payload = is_string($existing->response_payload)
                    ? (json_decode($existing->response_payload, true) ?: [])
                    : [];

                return $resolver !== null
                    ? $resolver($existing->resource_id !== null ? (int) $existing->resource_id : null, $payload)
                    : $payload;
            }

            $outcome = $callback();
            $payload = $outcome['payload'] ?? [];

            try {
                DB::table('financial_idempotency_keys')->insert([
                    'operation' => $operation,
                    'idempotency_key' => $key,
                    'resource_type' => $outcome['resource_type'],
                    'resource_id' => $outcome['resource_id'],
                    'response_payload' => json_encode($payload),
                    'created_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException|QueryException $e) {
                $code = (int) ($e->errorInfo[1] ?? 0);
                if ($code !== 1062 && ! str_contains($e->getMessage(), 'UNIQUE constraint failed')) {
                    throw $e;
                }

                $winner = DB::table('financial_idempotency_keys')
                    ->where('operation', $operation)
                    ->where('idempotency_key', $key)
                    ->first();

                if ($winner !== null && $resolver !== null) {
                    $winnerPayload = is_string($winner->response_payload)
                        ? (json_decode($winner->response_payload, true) ?: [])
                        : [];

                    return $resolver($winner->resource_id !== null ? (int) $winner->resource_id : null, $winnerPayload);
                }
            }

            return $outcome['result'];
        });
    }
}
