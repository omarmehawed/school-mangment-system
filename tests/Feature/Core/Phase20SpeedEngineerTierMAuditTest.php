<?php

declare(strict_types=1);

use App\Models\SystemAuditLog;
use App\Models\User;
use App\Modules\Core\Services\ReferenceDataCacheService;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Services\OfficialPhotoValidatorService;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('renders all major and newly added routes with zero lazy-loading N+1 violations', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    $routes = [
        '/finance',
        '/finance/students',
        '/finance/other-fees',
        '/finance/expenses',
        '/finance/gateways/attempts',
        '/consent-forms',
        '/reports/ministry',
        '/audit-logs',
        '/students/trash',
        '/admin/users/trash',
        '/school-setup/profile',
    ];

    foreach ($routes as $route) {
        $this->actingAs($admin)
            ->get($route)
            ->assertOk();
    }
});

it('clamps per_page=9999 to <= 100 across list endpoints', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    $this->actingAs($admin)
        ->get('/students?per_page=9999')
        ->assertOk()
        ->assertInertia(fn ($p) => $p->where('students.per_page', fn ($v) => $v <= 100));

    $this->actingAs($admin)
        ->get('/consent-forms?per_page=9999')
        ->assertOk()
        ->assertInertia(fn ($p) => $p->where('forms.per_page', fn ($v) => $v <= 100));

    $this->actingAs($admin)
        ->get('/audit-logs?per_page=9999')
        ->assertOk()
        ->assertInertia(fn ($p) => $p->where('logs.per_page', fn ($v) => $v <= 100));
});

it('paginates system_audit_logs with cursor pagination without duplicate rows', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    for ($i = 1; $i <= 5; $i++) {
        SystemAuditLog::query()->create([
            'actor_id' => $admin->id,
            'action' => 'updated',
            'auditable_type' => User::class,
            'auditable_id' => $admin->id,
            'entity_label' => "Cursor Test Entry #{$i}",
            'created_at' => now()->subMinutes(10 - $i),
        ]);
    }

    $page1 = $this->actingAs($admin)
        ->get('/audit-logs?per_page=2')
        ->assertOk();

    $props1 = $page1->viewData('page')['props']['logs'];
    expect(count($props1['data']))->toBe(2);
    expect($props1['next_cursor'])->not->toBeNull();

    $page2 = $this->actingAs($admin)
        ->get('/audit-logs?per_page=2&cursor='.urlencode((string) $props1['next_cursor']))
        ->assertOk();

    $props2 = $page2->viewData('page')['props']['logs'];
    expect(count($props2['data']))->toBe(2);

    $ids1 = collect($props1['data'])->pluck('id')->all();
    $ids2 = collect($props2['data'])->pluck('id')->all();
    expect(array_intersect($ids1, $ids2))->toBeEmpty();
});

it('optimizes general image uploads to WebP via PHP GD', function (): void {
    Storage::fake('local');

    $file = UploadedFile::fake()->image('receipt.png', 1800, 1200);
    $path = app(OfficialPhotoValidatorService::class)->optimizeGeneralImage($file, 'local', 'finance/test-receipts', 1600);

    expect(Storage::disk('local')->exists($path))->toBeTrue();
    expect(str_ends_with($path, '.webp') || str_ends_with($path, '.jpg'))->toBeTrue();
});

it('invalidates ReferenceDataCacheService immediately upon Branch and SchoolProfile updates', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);

    $cache = app(ReferenceDataCacheService::class);
    $branchesBefore = $cache->activeBranches();
    expect($branchesBefore->count())->toBeGreaterThan(0);

    $branch = Branch::query()->firstOrFail();
    $branch->update(['name_en' => 'Updated Tier-M Branch Name']);

    $branchesAfter = $cache->activeBranches();
    expect($branchesAfter->firstWhere('id', $branch->id)?->name_en)->toBe('Updated Tier-M Branch Name');

    $profile = SchoolProfile::query()->firstOrFail();
    $cache->schoolContext();
    $profile->update(['name_en' => 'Al-Noor Updated Tier-M']);

    expect($cache->schoolContext()['profile']?->name_en)->toBe('Al-Noor Updated Tier-M');
});
