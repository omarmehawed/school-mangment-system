<?php

declare(strict_types=1);

use App\Modules\Core\Jobs\VerifyQueueConnectivityJob;
use App\Shared\Support\StoragePaths;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

test('application boots and database connection responds', function (): void {
    $result = DB::select('SELECT 1 AS ok');

    expect($result)->not->toBeEmpty();
});

test('cache supports write, read, and delete operations', function (): void {
    $key = 'foundation-test-key';

    Cache::put($key, 'foundation-value', 60);
    expect(Cache::get($key))->toBe('foundation-value');

    Cache::forget($key);
    expect(Cache::get($key))->toBeNull();
});

test('private, public, and temporary storage disks are configured and writable', function (): void {
    Storage::fake(StoragePaths::DISK_PRIVATE);
    Storage::fake(StoragePaths::DISK_PUBLIC);
    Storage::fake(StoragePaths::DISK_TEMPORARY);

    foreach ([StoragePaths::DISK_PRIVATE, StoragePaths::DISK_PUBLIC, StoragePaths::DISK_TEMPORARY] as $disk) {
        Storage::disk($disk)->put('probe.txt', 'ok');
        expect(Storage::disk($disk)->get('probe.txt'))->toBe('ok');
        Storage::disk($disk)->delete('probe.txt');
        expect(Storage::disk($disk)->exists('probe.txt'))->toBeFalse();
    }

    expect(config('filesystems.disks.r2.driver'))->toBe('s3')
        ->and(config('filesystems.disks.r2.visibility'))->toBe('private');
});

test('queue dispatches infrastructure verification job', function (): void {
    Queue::fake();

    VerifyQueueConnectivityJob::dispatch('test-marker', 'done');

    Queue::assertPushed(VerifyQueueConnectivityJob::class, function (VerifyQueueConnectivityJob $job): bool {
        return $job->cacheKey === 'test-marker' && $job->expectedValue === 'done';
    });
});

test('horizon dashboard gate denies access by default in non-local environments', function (): void {
    expect(Gate::allows('viewHorizon'))->toBeFalse();
});
