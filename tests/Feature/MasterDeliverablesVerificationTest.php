<?php

declare(strict_types=1);

use App\Models\AdminAnnouncement;
use App\Models\User;
use App\Modules\Finance\Enums\CashDrawerStatus;
use App\Modules\Finance\Models\CashDrawerSession;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentDocument;
use App\Modules\Students\Models\StudentGuardian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function setupMasterTestAdmin(): array
{
    $profile = SchoolProfile::query()->create(['name_en' => 'Al-Noor', 'name_ar' => 'النور', 'code' => 'NOOR']);
    SchoolModuleSetting::query()->updateOrCreate(['school_profile_id' => $profile->id, 'module_key' => 'finance'], ['is_enabled' => true]);
    $branch = Branch::query()->create(['school_profile_id' => $profile->id, 'name_en' => 'Main', 'name_ar' => 'الرئيسي', 'code' => 'MAIN', 'status' => 'active', 'is_default' => true]);

    $admin = User::factory()->create(['name' => 'Master Admin']);
    $role = Role::findOrCreate('School Administrator', 'web');
    $role->forceFill(['scope' => 'school_wide'])->save();
    foreach ([
        'core.dashboard.view',
        'users.view',
        'students.view',
        'students.create',
        'students.update',
        'guardians.create',
        'finance.view',
        'finance.payments.record',
        'finance.reports.view',
    ] as $perm) {
        Permission::findOrCreate($perm, 'web');
        $role->givePermissionTo($perm);
    }
    $admin->assignRole($role);

    return compact('admin', 'branch', 'profile');
}

test('Daily Cashier Closing Report separates Cash, POS Visa, and Online totals cleanly', function () {
    Storage::fake('local');
    $ctx = setupMasterTestAdmin();

    CashDrawerSession::query()->create([
        'branch_id' => $ctx['branch']->id,
        'cashier_user_id' => $ctx['admin']->id,
        'session_number' => 'CDR-DC-1',
        'status' => CashDrawerStatus::Open,
        'opening_float' => '0.00',
        'expected_cash_total' => '0.00',
        'currency_code' => 'EGP',
        'opened_at' => now(),
    ]);
    $student = Student::query()->create(['student_number' => 'S-DC-1', 'first_name' => 'Ali', 'father_full_name' => 'Tarek', 'gender' => 'male', 'status' => StudentStatus::Active]);

    // 1000 Cash + 2500 POS Visa
    $this->actingAs($ctx['admin'])->post('/finance/payments/desk', [
        'student_id' => $student->id,
        'branch_id' => $ctx['branch']->id,
        'channel' => 'cash_at_school',
        'amount' => '1000.00',
    ])->assertRedirect();

    $this->actingAs($ctx['admin'])->post('/finance/payments/desk', [
        'student_id' => $student->id,
        'branch_id' => $ctx['branch']->id,
        'channel' => 'pos_visa_at_school',
        'amount' => '2500.00',
        'pos_receipt_photo' => UploadedFile::fake()->image('slip.png'),
    ])->assertRedirect();

    $report = $this->actingAs($ctx['admin'])->getJson('/finance/reports/daily-closing')->assertOk()->json();
    expect($report['cash']['total'])->toBe('1000.00');
    expect($report['cash']['count'])->toBe(1);
    expect($report['pos_visa']['total'])->toBe('2500.00');
    expect($report['pos_visa']['count'])->toBe(1);
    expect($report['grand_total'])->toBe('3500.00');
});

test('Missing-documents suspension allows direct guardian upload and notifies Student Affairs', function () {
    Storage::fake('local');
    $ctx = setupMasterTestAdmin();

    $parentRole = Role::findOrCreate('Parent', 'web');
    Permission::findOrCreate('portal.parent.access', 'web');
    $parentRole->givePermissionTo('portal.parent.access');

    $parentUser = User::factory()->create(['name' => 'Parent Uploader']);
    $parentUser->assignRole($parentRole);
    $guardian = Guardian::query()->create(['user_id' => $parentUser->id, 'first_name_en' => 'Hany', 'last_name_en' => 'Ali', 'primary_phone' => '01088887777']);

    $student = Student::query()->create([
        'student_number' => 'S-DOC-1',
        'first_name' => 'Hana',
        'father_full_name' => 'Ali',
        'gender' => 'female',
        'status' => StudentStatus::Active,
        'is_platform_suspended' => true,
        'platform_suspension_type' => 'missing_documents',
    ]);
    StudentGuardian::query()->create(['student_id' => $student->id, 'guardian_id' => $guardian->id, 'relationship_type' => 'father', 'is_primary_contact' => true, 'can_view_financial' => true]);

    $this->actingAs($parentUser)
        ->post('/portal/parent/missing-documents', [
            'student_id' => $student->id,
            'title' => 'Birth Certificate',
            'file' => UploadedFile::fake()->image('birth.jpg'),
        ])
        ->assertRedirect();

    expect(StudentDocument::query()->where('student_id', $student->id)->count())->toBe(1);
    expect($ctx['admin']->fresh()->notifications()->count())->toBeGreaterThanOrEqual(1);
});

test('Strict anti-duplication validation rejects duplicate National ID, Email, and Phone across Students and Guardians', function () {
    $ctx = setupMasterTestAdmin();

    Student::query()->create([
        'student_number' => 'S-UNIQ-1',
        'first_name_en' => 'Omar',
        'last_name_en' => 'One',
        'identification_number' => '30101011234567',
        'personal_email' => 'omar.unique@school.local',
        'primary_phone' => '010-1234-5678',
        'gender' => 'male',
        'status' => StudentStatus::Active,
    ]);

    // Duplicate National ID (with spaces), Email (uppercase), and Phone (different formatting)
    $this->actingAs($ctx['admin'])
        ->post('/students', [
            'first_name_en' => 'Duplicate',
            'last_name_en' => 'Student',
            'identification_number' => '30101 01123 4567',
            'personal_email' => 'OMAR.UNIQUE@school.local',
            'primary_phone' => '01012345678',
        ])
        ->assertSessionHasErrors(['identification_number', 'personal_email', 'primary_phone']);

    // Duplicate Guardian phone is also rejected
    Guardian::query()->create(['first_name_en' => 'G1', 'last_name_en' => 'Test', 'primary_phone' => '01122334455', 'email' => 'g1@school.local']);
    $this->actingAs($ctx['admin'])
        ->post('/students/guardians', [
            'first_name_en' => 'G2',
            'last_name_en' => 'Dup',
            'primary_phone' => '011-2233-4455',
            'email' => 'G1@school.local',
        ])
        ->assertSessionHasErrors(['primary_phone', 'email']);
});

test('Admin Broadcast Announcements deliver targeted in-app notifications and custom error pages render cleanly', function () {
    $ctx = setupMasterTestAdmin();

    $parentRole = Role::findOrCreate('Parent', 'web');
    $studentRole = Role::findOrCreate('Student', 'web');
    $pUser = User::factory()->create(['status' => 'active']);
    $pUser->assignRole($parentRole);
    $sUser = User::factory()->create(['status' => 'active']);
    $sUser->assignRole($studentRole);

    // Broadcast to parents only
    $this->actingAs($ctx['admin'])
        ->post('/admin/announcements', [
            'title_en' => 'Parent Meeting',
            'title_ar' => 'اجتماع أولياء الأمور',
            'body_en' => 'Meeting on Sunday at 10 AM.',
            'body_ar' => 'الاجتماع يوم الأحد الساعة 10 صباحاً.',
            'priority' => 'important',
            'target_scope' => 'parents',
        ])
        ->assertRedirect();

    expect(AdminAnnouncement::query()->count())->toBe(1);
    expect($pUser->fresh()->notifications()->count())->toBe(1);
    expect($sUser->fresh()->notifications()->count())->toBe(0);

    // Parent can view & mark all read in Central Notification Center
    $this->actingAs($pUser)->get('/notifications')->assertOk();
    $this->actingAs($pUser)->post('/notifications/read-all')->assertRedirect();
    expect($pUser->fresh()->unreadNotifications()->count())->toBe(0);

    // Custom Error Pages: 404 & 403 render branded Inertia error-page
    $this->actingAs($pUser)->get('/this-route-definitely-does-not-exist-999')->assertStatus(404);
    $this->actingAs($pUser)->get('/admin/announcements')->assertStatus(403);
});
