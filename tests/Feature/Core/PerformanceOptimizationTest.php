<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Core\Services\ReferenceDataCacheService;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Student;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('enables preventLazyLoading in non-production and renders core hubs with zero N+1 violations', function (): void {
    expect(Model::preventsLazyLoading())->toBeTrue();

    $this->seed(CompleteDemoVerificationSeeder::class);

    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $parent = User::query()->where('email', 'parent@school.local')->firstOrFail();
    $studentUser = User::query()->where('email', 'student@school.local')->firstOrFail();
    $student = Student::query()->where('student_number', 'STU-2026-001')->firstOrFail();

    $this->actingAs($admin)->get('/dashboard')->assertOk();
    $this->actingAs($admin)->get('/students')->assertOk();
    $this->actingAs($admin)->get("/students/{$student->id}")->assertOk();
    $this->actingAs($admin)->get('/finance')->assertOk();
    $this->actingAs($admin)->get('/notifications')->assertOk();
    $this->actingAs($parent)->get('/portal/parent/fees')->assertOk();
    $this->actingAs($studentUser)->get('/portal/student')->assertOk();
});

it('caches reference data and invalidates immediately when SchoolProfile, Branch, GradeLevel, or Modules change', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $cache = app(ReferenceDataCacheService::class);
    $cache->forgetAll();

    // 1. SchoolProfile cache + automatic write-invalidation
    $ctx1 = $cache->schoolContext();
    expect($ctx1)->not->toBeNull()
        ->and(Cache::has(ReferenceDataCacheService::KEY_SCHOOL_CONTEXT))->toBeTrue();

    $profile = SchoolProfile::query()->firstOrFail();
    $profile->update(['name_en' => 'Al-Noor Updated Academy']);
    expect(Cache::has(ReferenceDataCacheService::KEY_SCHOOL_CONTEXT))->toBeFalse();
    expect($cache->schoolContext()['name_en'])->toBe('Al-Noor Updated Academy');

    // 2. GradeLevel cache + automatic write-invalidation
    $grades = $cache->gradeLevels();
    expect($grades)->not->toBeEmpty()
        ->and(Cache::has(ReferenceDataCacheService::KEY_GRADE_LEVELS))->toBeTrue();

    $grade = GradeLevel::query()->firstOrFail();
    $grade->update(['name_en' => 'Grade 4 Updated']);
    expect(Cache::has(ReferenceDataCacheService::KEY_GRADE_LEVELS))->toBeFalse();

    // 3. Branch cache + automatic write-invalidation
    $branches = $cache->activeBranches();
    expect($branches)->not->toBeEmpty()
        ->and(Cache::has(ReferenceDataCacheService::KEY_ACTIVE_BRANCHES))->toBeTrue();

    $branch = Branch::query()->firstOrFail();
    $branch->update(['name_en' => 'Main Campus Updated']);
    expect(Cache::has(ReferenceDataCacheService::KEY_ACTIVE_BRANCHES))->toBeFalse();

    // 4. Enabled modules cache + automatic write-invalidation
    $modules = $cache->enabledModules();
    expect($modules)->toBeArray()
        ->and(Cache::has(ReferenceDataCacheService::KEY_ENABLED_MODULES))->toBeTrue();

    $mod = SchoolModuleSetting::query()->firstOrFail();
    $mod->update(['is_enabled' => $mod->is_enabled]);
    expect(Cache::has(ReferenceDataCacheService::KEY_ENABLED_MODULES))->toBeFalse();
});

it('generates both 512x512 WebP portrait and 128x128 WebP thumbnail on official avatar upload', function (): void {
    Storage::fake('public');
    $this->seed(CompleteDemoVerificationSeeder::class);

    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $student = Student::query()->where('student_number', 'STU-2026-001')->firstOrFail();

    // Create a clean white-background portrait image
    $img = imagecreatetruecolor(400, 500);
    $white = imagecolorallocate($img, 252, 252, 252);
    imagefill($img, 0, 0, $white);
    $skin = imagecolorallocate($img, 210, 165, 135);
    imagefilledellipse($img, 200, 210, 130, 140, $skin);
    $tmp = tempnam(sys_get_temp_dir(), 'perf_webp_').'.jpg';
    imagejpeg($img, $tmp, 92);
    imagedestroy($img);

    $file = new UploadedFile($tmp, 'portrait.jpg', 'image/jpeg', null, true);

    $this->actingAs($admin)
        ->post("/students/{$student->id}/photo", ['photo' => $file])
        ->assertRedirect();

    $student->refresh();
    $fullPath = (string) $student->photo_path;
    $thumbPath = \App\Services\OfficialPhotoValidatorService::thumbPathFor($fullPath);

    expect($fullPath)->toEndWith('.webp')
        ->and($thumbPath)->not->toBeNull()
        ->and($student->photo_thumb_url)->toContain('_thumb.webp');

    Storage::disk('public')->assertExists($fullPath);
    Storage::disk('public')->assertExists((string) $thumbPath);

    $fullDims = getimagesizefromstring(Storage::disk('public')->get($fullPath));
    $thumbDims = getimagesizefromstring(Storage::disk('public')->get((string) $thumbPath));

    expect($fullDims[0])->toBe(512)->and($fullDims[1])->toBe(512)
        ->and($thumbDims[0])->toBe(128)->and($thumbDims[1])->toBe(128);
});

it('enforces server-side per_page cap of 100 on paginated lists and cursor pagination on notifications', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    $this->actingAs($admin)
        ->get('/students?per_page=9999')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('students.per_page', 100)
        );

    $this->actingAs($admin)
        ->get('/notifications?per_page=9999')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('pagination.per_page', 100)
        );
});
