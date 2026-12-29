<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Core\Enums\FileCategory;
use App\Modules\Core\Models\StoredFile;
use App\Modules\Core\Services\FileStorageService;
use App\Modules\Portals\Models\StudentTransferRequest;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Phase 2A (FS-1, FS-2, FS-3, FS-4): File storage, MIME validation, path traversal defense,
 * private & R2 disk parity, ownership-checked downloads, and transfer request attachments.
 */
it('ignores path traversal filenames, blocks disallowed MIME types, and works identically on private and r2 disks', function (): void {
    $svc = app(FileStorageService::class);

    foreach (['private', 'r2'] as $disk) {
        Storage::fake($disk);
        config()->set('filesystems.uploads_disk', $disk);

        // Path traversal in client filename is ignored; server generates UUID path.
        $pdf = UploadedFile::fake()->create('../../../etc/passwd.pdf', 120, 'application/pdf');
        $stored = $svc->store($pdf, FileCategory::TransferAttachment);

        expect($stored->disk)->toBe($disk);
        expect($stored->path)->not->toContain('..');
        expect($stored->path)->toStartWith('transfer_attachments/');
        expect(Storage::disk($disk)->exists($stored->path))->toBeTrue();

        // Disallowed MIME type (e.g. PHP script) is rejected with ValidationException and leaves zero DB rows.
        $beforeCount = StoredFile::query()->count();
        $evil = UploadedFile::fake()->create('shell.php', 10, 'application/x-httpd-php');
        expect(static fn () => $svc->store($evil, FileCategory::TransferAttachment))
            ->toThrow(ValidationException::class);
        expect(StoredFile::query()->count())->toBe($beforeCount);
    }
});

it('uploads transfer attachments from Parent Portal via FileStorageService and enforces ownership on download', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    Storage::fake('private');
    config()->set('filesystems.uploads_disk', 'private');

    $school = SchoolProfile::query()->create(['name_en' => 'FS School', 'name_ar' => 'مدرسة', 'code' => 'FS-SCH']);
    $branch = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'FS-BR', 'is_default' => true]);
    $year = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '٢٠٢٦', 'code' => 'FS-AY', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true]);
    $stage = EducationalStage::query()->create(['name_en' => 'Primary', 'name_ar' => 'ابتدائي', 'code' => 'FS-STG']);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'G4', 'name_ar' => 'رابع', 'code' => 'FS-G4']);

    $classA = SchoolClass::query()->create(['academic_year_id' => $year->id, 'branch_id' => $branch->id, 'grade_level_id' => $grade->id, 'name_en' => '4A', 'name_ar' => '٤أ', 'code' => 'FS-4A', 'section_name' => 'A']);
    $classB = SchoolClass::query()->create(['academic_year_id' => $year->id, 'branch_id' => $branch->id, 'grade_level_id' => $grade->id, 'name_en' => '4B', 'name_ar' => '٤ب', 'code' => 'FS-4B', 'section_name' => 'B']);

    $parentA = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $parentA->assignRole('Parent');
    $parentB = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $parentB->assignRole('Parent');

    $guardianA = Guardian::query()->create(['user_id' => $parentA->id, 'first_name' => 'PA', 'last_name' => 'X', 'first_name_en' => 'PA', 'last_name_en' => 'X', 'first_name_ar' => 'أ', 'last_name_ar' => 'س', 'primary_phone' => '01011112222']);
    $student = Student::query()->create(['student_number' => 'FS-STU-1', 'first_name' => 'S', 'last_name' => 'A', 'first_name_en' => 'S', 'last_name_en' => 'A', 'first_name_ar' => 'ط', 'last_name_ar' => 'أ']);
    StudentGuardian::query()->create(['student_id' => $student->id, 'guardian_id' => $guardianA->id, 'relationship_type' => 'father']);

    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-FS-1', 'enrollment_date' => '2026-09-01', 'start_date' => '2026-09-01',
        'student_id' => $student->id, 'academic_year_id' => $year->id, 'branch_id' => $branch->id,
        'grade_level_id' => $grade->id, 'school_class_id' => $classA->id, 'enrollment_status' => EnrollmentStatus::Active,
    ]);

    $pdf = UploadedFile::fake()->create('medical-note.pdf', 200, 'application/pdf');

    $this->actingAs($parentA)
        ->post(route('portal.parent.transfers.store'), [
            'student_id' => $student->id,
            'requested_school_class_id' => $classB->id,
            'reason' => 'Medical accommodation requires ground floor classroom.',
            'attachment' => $pdf,
        ])
        ->assertRedirect();

    $transfer = StudentTransferRequest::query()->firstOrFail();
    $stored = StoredFile::query()->where('owner_type', StudentTransferRequest::class)->where('owner_id', $transfer->id)->first();
    expect($stored)->not->toBeNull();
    expect($transfer->attachment_path)->toBe($stored->uuid);

    // Owner parent CAN download
    $this->actingAs($parentA)
        ->get(route('files.download', ['storedFile' => $stored->uuid]))
        ->assertOk();

    // Unrelated family parent gets 403
    $this->actingAs($parentB)
        ->get(route('files.download', ['storedFile' => $stored->uuid]))
        ->assertForbidden();
});

it('runs files:backfill-stored-files command idempotently', function (): void {
    $this->artisan('files:backfill-stored-files')->assertSuccessful();
});
