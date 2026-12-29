<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Concerns\AssertsQueryBudget;

uses(AssertsQueryBudget::class);

it('passes when query count is strictly below the budget', function (): void {
    $result = $this->assertQueryCountLessThan(5, static function (): int {
        DB::select('SELECT 1');
        DB::select('SELECT 2');

        return 42;
    }, 'smoke-under-budget');

    expect($result)->toBe(42);
});

it('fails with repeated query fingerprints when query count meets or exceeds the budget', function (): void {
    expect(function (): void {
        $this->assertQueryCountLessThan(3, static function (): void {
            DB::select('SELECT 1');
            DB::select('SELECT 1');
            DB::select('SELECT 1');
        }, 'smoke-over-budget');
    })->toThrow(AssertionFailedError::class, '[smoke-over-budget] Expected fewer than 3 SQL queries, executed 3');
});
