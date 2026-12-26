<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Students\Models\Student;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Helper: Create a synthetic JPEG UploadedFile with an arbitrary background RGB color
 * and a centered portrait silhouette.
 */
function makePortraitFile(string $filename, int $bgR, int $bgG, int $bgB, int $width = 400, int $height = 500): UploadedFile
{
    $img = imagecreatetruecolor($width, $height);
    $bg = imagecolorallocate($img, $bgR, $bgG, $bgB);
    imagefill($img, 0, 0, $bg);

    // Draw a centered head + shoulders silhouette (inside the middle area, away from upper borders)
    $skin = imagecolorallocate($img, 210, 165, 135);
    $suit = imagecolorallocate($img, 30, 58, 138);
    imagefilledellipse($img, (int) ($width / 2), (int) ($height * 0.42), (int) ($width * 0.34), (int) ($height * 0.28), $skin);
    imagefilledrectangle($img, (int) ($width * 0.22), (int) ($height * 0.65), (int) ($width * 0.78), $height, $suit);

    $tmpPath = tempnam(sys_get_temp_dir(), 'official_photo_test_').'.jpg';
    imagejpeg($img, $tmpPath, 92);
    imagedestroy($img);

    return new UploadedFile($tmpPath, $filename, 'image/jpeg', null, true);
}

it('accepts a valid white-background portrait, resizes to 512x512, and syncs avatar_url & photo_url', function (): void {
    Storage::fake('public');
    $this->seed(CompleteDemoVerificationSeeder::class);

    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $student = Student::query()->where('student_number', 'STU-2026-001')->firstOrFail();

    $validPhoto = makePortraitFile('official-white.jpg', 252, 252, 252);

    $this->actingAs($admin)
        ->post("/students/{$student->id}/photo", ['photo' => $validPhoto])
        ->assertRedirect();

    $student->refresh();
    expect($student->photo_path)->not->toBeNull()
        ->and($student->photo_url)->toStartWith('/storage/official-photos/students/');

    // Verify synced User avatar_path
    $studentUser = User::query()->findOrFail($student->user_id);
    expect($studentUser->avatar_path)->toBe($student->photo_path)
        ->and($studentUser->avatar_url)->toBe($student->photo_url);

    // Verify stored file is resized to exact 512x512 JPEG
    Storage::disk('public')->assertExists($student->photo_path);
    $storedBytes = Storage::disk('public')->get($student->photo_path);
    $dims = getimagesizefromstring($storedBytes);
    expect($dims)->not->toBeFalse()
        ->and($dims[0])->toBe(512)
        ->and($dims[1])->toBe(512);
});

it('rejects non-white / colorful background images with 422 validation error', function (): void {
    Storage::fake('public');
    $this->seed(CompleteDemoVerificationSeeder::class);

    $teacher = User::query()->where('email', 'teacher@school.local')->firstOrFail();
    $darkBluePhoto = makePortraitFile('colored-bg.jpg', 35, 95, 190);

    $this->actingAs($teacher)
        ->post('/profile/photo', ['photo' => $darkBluePhoto])
        ->assertSessionHasErrors('photo');

    expect($teacher->fresh()->avatar_path)->toBeNull();
});

it('blocks students from uploading or deleting their own photo with 403 Forbidden', function (): void {
    Storage::fake('public');
    $this->seed(CompleteDemoVerificationSeeder::class);

    $studentUser = User::query()->where('email', 'student@school.local')->firstOrFail();
    $validPhoto = makePortraitFile('student-self.jpg', 250, 250, 250);

    $this->actingAs($studentUser)
        ->post('/profile/photo', ['photo' => $validPhoto])
        ->assertForbidden();

    $this->actingAs($studentUser)
        ->delete('/profile/photo')
        ->assertForbidden();
});

it('allows parents to upload their own photo and linked child photo, but blocks unlinked child with 403 IDOR', function (): void {
    Storage::fake('public');
    $this->seed(CompleteDemoVerificationSeeder::class);

    $parent = User::query()->where('email', 'parent@school.local')->firstOrFail();
    $linkedChild = Student::query()->where('student_number', 'STU-2026-001')->firstOrFail();
    $unlinkedStudent = Student::query()->where('student_number', 'STU-2026-016')->firstOrFail();

    // 1. Parent uploads own photo
    $this->actingAs($parent)
        ->post('/profile/photo', ['photo' => makePortraitFile('parent.jpg', 250, 250, 250)])
        ->assertRedirect();
    expect($parent->fresh()->avatar_path)->not->toBeNull();

    // 2. Parent uploads linked child's official photo
    $this->actingAs($parent)
        ->post("/portal/parent/children/{$linkedChild->id}/photo", ['photo' => makePortraitFile('child.jpg', 250, 250, 250)])
        ->assertRedirect();
    expect($linkedChild->fresh()->photo_path)->not->toBeNull();

    // 3. Parent cannot upload photo for another family's student (strict IDOR -> 403)
    $this->actingAs($parent)
        ->post("/portal/parent/children/{$unlinkedStudent->id}/photo", ['photo' => makePortraitFile('other.jpg', 250, 250, 250)])
        ->assertForbidden();
    expect($unlinkedStudent->fresh()->photo_path)->toBeNull();
});

it('allows teachers and admins to upload own photos and admins to update staff photos with optional off-white override', function (): void {
    Storage::fake('public');
    $this->seed(CompleteDemoVerificationSeeder::class);

    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $teacher = User::query()->where('email', 'teacher@school.local')->firstOrFail();
    $teacherStaff = StaffProfile::query()->where('user_id', $teacher->id)->firstOrFail();

    // Teacher uploads own valid photo -> synced to StaffProfile
    $this->actingAs($teacher)
        ->post('/profile/photo', ['photo' => makePortraitFile('teacher.jpg', 248, 248, 248)])
        ->assertRedirect();
    expect($teacher->fresh()->avatar_path)->not->toBeNull()
        ->and($teacherStaff->fresh()->photo_path)->toBe($teacher->fresh()->avatar_path);

    // Admin can update staff photo using Admin-only off-white override for slightly warm studio lighting
    $warmStudioPhoto = makePortraitFile('warm-studio.jpg', 195, 185, 170);
    $this->actingAs($admin)
        ->post("/staff/{$teacherStaff->id}/photo", [
            'photo' => $warmStudioPhoto,
            'allow_off_white_override' => 1,
        ])
        ->assertRedirect();
    expect($teacherStaff->fresh()->photo_path)->not->toBeNull();
});
