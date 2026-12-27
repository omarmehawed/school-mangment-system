<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\SchoolOtherFee;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Student;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('strictly isolates empty academic years with zero data bleed across Students, Admissions, and Teachers', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    $profile = SchoolProfile::query()->firstOrFail();

    $emptyYear = AcademicYear::query()->create([
        'school_profile_id' => $profile->id,
        'code' => 'AY-2029-2030',
        'name_en' => '2029-2030',
        'name_ar' => '2029-2030',
        'start_date' => '2029-09-01',
        'end_date' => '2030-06-30',
        'status' => 'draft',
        'is_current' => false,
    ]);

    $this->actingAs($admin)
        ->post('/context/academic-year', ['academic_year_id' => $emptyYear->id])
        ->assertRedirect();

    $this->actingAs($admin)
        ->get('/students')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('students/index')
            ->has('students.data', 0)
        );

    $this->actingAs($admin)
        ->get('/students/applications')
        ->assertOk()
        ->assertInertia(fn ($p) => $p->has('applications.data', 0));

    $this->actingAs($admin)
        ->get('/staff/teachers')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('staff/teachers/index')
            ->has('teachers.data', 0)
        );
});

it('returns accurate historical current_year_status progression notes when viewing a past academic year', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    $prevYear = AcademicYear::query()->where('is_current', false)->orderByDesc('start_date')->first();
    expect($prevYear)->not->toBeNull();

    $this->actingAs($admin)
        ->post('/context/academic-year', ['academic_year_id' => $prevYear->id])
        ->assertRedirect();

    $response = $this->actingAs($admin)->get('/students')->assertOk();
    $response->assertInertia(function ($page): void {
        $page->component('students/index');
        $rows = $page->toArray()['props']['students']['data'] ?? [];
        expect(count($rows))->toBeGreaterThan(0);
        $hasStatusNote = collect($rows)->contains(fn ($r) => isset($r['current_year_status']['type'])
            && in_array($r['current_year_status']['type'], ['currently_in_grade', 'no_longer_enrolled'], true));
        expect($hasStatusNote)->toBeTrue();
    });
});

it('includes mandatory previous-year arrears and strictly excludes unpaid optional other fees', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $branch = Branch::query()->firstOrFail();
    $student = Student::query()->firstOrFail();
    $account = StudentFinancialAccount::query()->firstOrCreate(
        ['student_id' => $student->id],
        [
            'branch_id' => $branch->id,
            'account_number' => 'ACC-TEST-19-'.$student->id,
            'currency' => 'EGP',
            'total_charged' => 0,
            'total_discounted' => 0,
            'total_paid' => 0,
            'balance' => 0,
        ],
    );

    $profile = SchoolProfile::query()->firstOrFail();
    $pastYear = AcademicYear::query()->where('is_current', false)->first() ?? AcademicYear::query()->create([
        'school_profile_id' => $profile->id,
        'code' => 'AY-2024-2025',
        'name_en' => '2024-2025',
        'name_ar' => '2024-2025',
        'start_date' => '2024-09-01',
        'end_date' => '2025-06-30',
        'status' => 'archived',
        'is_current' => false,
    ]);

    // 1) Create an unpaid OPTIONAL other fee from the past year (MUST be excluded from arrears)
    $optionalFee = SchoolOtherFee::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $pastYear->id,
        'name_en' => 'Optional Summer Trip',
        'name_ar' => 'رحلة صيفية اختيارية',
        'amount' => '1500.00',
        'currency' => 'EGP',
        'obligation_type' => 'optional',
        'expires_at' => now()->subMonths(6),
        'is_active' => false,
    ]);

    Invoice::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $pastYear->id,
        'student_id' => $student->id,
        'student_financial_account_id' => $account->id,
        'school_other_fee_id' => $optionalFee->id,
        'invoice_number' => 'INV-OPT-PAST-19',
        'status' => InvoiceStatus::Issued->value,
        'currency' => 'EGP',
        'subtotal' => '1500.00',
        'discount_total' => '0.00',
        'total_amount' => '1500.00',
        'paid_amount' => '0.00',
        'outstanding_amount' => '1500.00',
        'issue_date' => now()->subYear()->toDateString(),
        'issued_at' => now()->subYear(),
        'due_date' => now()->subMonths(10),
    ]);

    // 2) Create an unpaid MANDATORY other fee from the past year (MUST be included in arrears)
    $mandatoryFee = SchoolOtherFee::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $pastYear->id,
        'name_en' => 'Mandatory Lab Fee',
        'name_ar' => 'رسوم معامل إجبارية',
        'amount' => '750.00',
        'currency' => 'EGP',
        'obligation_type' => 'mandatory',
        'is_active' => true,
    ]);

    Invoice::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $pastYear->id,
        'student_id' => $student->id,
        'student_financial_account_id' => $account->id,
        'school_other_fee_id' => $mandatoryFee->id,
        'invoice_number' => 'INV-MAND-PAST-19',
        'status' => InvoiceStatus::Issued->value,
        'currency' => 'EGP',
        'subtotal' => '750.00',
        'discount_total' => '0.00',
        'total_amount' => '750.00',
        'paid_amount' => '0.00',
        'outstanding_amount' => '750.00',
        'issue_date' => now()->subYear()->toDateString(),
        'issued_at' => now()->subYear(),
        'due_date' => now()->subMonths(10),
    ]);

    $response = $this->actingAs($admin)
        ->get("/finance/students/{$student->id}")
        ->assertOk();

    $response->assertInertia(function ($page): void {
        $arrears = $page->toArray()['props']['previousYearArrears'] ?? [];
        $numbers = collect($arrears)->pluck('invoice_number')->all();
        expect($numbers)->toContain('INV-MAND-PAST-19');
        expect($numbers)->not->toContain('INV-OPT-PAST-19');
    });
});

it('loads Unified Settings Hub routes with 200 OK for School Administrator', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    $this->actingAs($admin)->get('/school-setup/profile')->assertOk();
    $this->actingAs($admin)->get('/school-setup/academic-years')->assertOk();
    $this->actingAs($admin)->get('/school-setup/branches')->assertOk();
});

it('runs CompleteDemoVerificationSeeder twice cleanly even after soft-deleting finance_officer', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);

    $financeOfficer = User::query()->where('email', 'finance.officer@school.local')->firstOrFail();
    $financeOfficer->delete();
    expect(User::onlyTrashed()->where('email', 'finance.officer@school.local')->exists())->toBeTrue();

    // Re-run seeder: must restore & update cleanly with ZERO 1062 Duplicate entry errors
    $this->seed(CompleteDemoVerificationSeeder::class);

    $restored = User::query()->where('email', 'finance.officer@school.local')->first();
    expect($restored)->not->toBeNull();
    expect($restored->trashed())->toBeFalse();
});
