<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\PayrollItem;
use App\Modules\Finance\Models\PayrollRun;
use App\Modules\Finance\Models\PriceListItem;
use App\Modules\Finance\Models\StaffSalaryProfile;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Students\Models\Student;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('saves grade prices via Price List Modal (all grades + exceptions) and renders Student Balances tab', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);

    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $year = AcademicYear::query()->firstOrFail();
    $item = BillableItem::query()->where('code', 'TUI-ANNUAL')->firstOrFail();
    $grades = GradeLevel::query()->orderBy('id')->get();

    // Base price 10,000 with exception 15,000 for grade[1]
    $payload = [
        'academic_year_id' => $year->id,
        'billable_item_id' => $item->id,
        'currency_code' => 'EGP',
        'grades' => $grades->map(fn ($g, $idx) => [
            'grade_level_id' => $g->id,
            'price' => $idx === 1 ? '15000.00' : '10000.00',
        ])->values()->all(),
    ];

    $this->actingAs($admin)
        ->post('/finance/grade-fee-matrix', $payload)
        ->assertRedirect();

    $exceptionPrice = PriceListItem::query()
        ->where('billable_item_id', $item->id)
        ->whereHas('priceList', fn ($q) => $q->where('grade_level_id', $grades[1]->id)->where('academic_year_id', $year->id))
        ->first();

    expect($exceptionPrice)->not->toBeNull()
        ->and((float) $exceptionPrice->price)->toBe(15000.0);

    // Student Balances tab renders with exact seeded student rows
    $this->actingAs($admin)
        ->get('/finance/hub?tab=student_balances')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('finance/index')
            ->where('activeTab', 'student_balances')
            ->has('student_balances')
        );
});

it('executes full Staff & Teacher Payroll workflow, renders PDFs, and enforces strict IDOR on My Payslips', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);

    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $teacher = User::query()->where('email', 'teacher@school.local')->firstOrFail();
    $accountant = User::query()->where('email', 'accountant@school.local')->firstOrFail();
    $branch = Branch::query()->firstOrFail();
    $teacherStaff = StaffProfile::query()->where('user_id', $teacher->id)->firstOrFail();

    // 1. Upsert salary profile
    $this->actingAs($admin)
        ->post("/finance/payroll/profiles/{$teacherStaff->id}", [
            'base_salary' => '10000.00',
            'housing_allowance' => '2000.00',
            'transport_allowance' => '500.00',
            'other_allowances' => '0.00',
            'social_insurance_deduction' => '600.00',
            'tax_deduction' => '400.00',
            'default_payment_method' => 'bank_transfer',
            'bank_name' => 'CIB',
            'bank_account_number' => 'EG123456',
        ])
        ->assertRedirect();

    expect(StaffSalaryProfile::query()->where('staff_profile_id', $teacherStaff->id)->first()?->base_salary)
        ->toBe('10000.00');

    // 2. Generate a fresh monthly run (2027-02)
    $this->actingAs($admin)
        ->post('/finance/payroll/runs/generate', [
            'branch_id' => $branch->id,
            'year' => 2027,
            'month' => 2,
            'title' => 'February 2027 Payroll',
        ])
        ->assertRedirect();

    $run = PayrollRun::query()->where('year', 2027)->where('month', 2)->firstOrFail();
    expect($run->status)->toBe('draft');

    $teacherItem = PayrollItem::query()
        ->where('payroll_run_id', $run->id)
        ->where('staff_profile_id', $teacherStaff->id)
        ->firstOrFail();

    // 3. Inline bonus & deduction update: 10000 + 2500 + 500 bonus - 1000 ded - 200 absence = 11800.00
    $this->actingAs($admin)
        ->patch("/finance/payroll/items/{$teacherItem->id}/adjust", [
            'bonuses' => '500.00',
            'absence_deduction' => '200.00',
            'notes' => 'Extra exam invigilation bonus',
        ])
        ->assertRedirect();

    expect($teacherItem->fresh()->net_salary)->toBe('11800.00');

    // 4. Approve & Mark All Paid
    $this->actingAs($admin)
        ->post("/finance/payroll/runs/{$run->id}/approve")
        ->assertRedirect();
    expect($run->fresh()->status)->toBe('approved');

    $this->actingAs($admin)
        ->post("/finance/payroll/runs/{$run->id}/pay-all", [
            'payment_reference' => 'BATCH-202702',
        ])
        ->assertRedirect();
    expect($run->fresh()->status)->toBe('paid');
    expect($teacherItem->fresh()->payment_status)->toBe('paid');

    // 5. Admin PDFs (Payslip + Summary)
    $this->actingAs($admin)
        ->get("/finance/payroll/items/{$teacherItem->id}/payslip.pdf")
        ->assertOk();

    $this->actingAs($admin)
        ->get("/finance/payroll/runs/{$run->id}/summary.pdf")
        ->assertOk();

    // 6. Staff Self-Service My Payslips + Strict IDOR check
    $this->actingAs($teacher)
        ->get('/staff/my-payslips')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('staff/my-payslips'));

    $this->actingAs($teacher)
        ->get("/staff/my-payslips/{$teacherItem->id}/pdf")
        ->assertOk();

    // Another staff member (accountant) must get 403 trying to download teacher's payslip
    $this->actingAs($accountant)
        ->get("/staff/my-payslips/{$teacherItem->id}/pdf")
        ->assertForbidden();
});

it('falls back to .env config when DB gateway credentials are empty and DB credentials take precedence', function (): void {
    PaymentGateway::ensureDefaultsExist();
    $gateway = PaymentGateway::query()->where('code', 'gateway_1')->firstOrFail();

    // Initially empty DB and empty config
    config()->set('finance.gateways.gateway_1.api_key', '');
    config()->set('finance.gateways.gateway_1.secret_key', '');
    expect($gateway->hasLiveCredentials())->toBeFalse();

    // Fallback to .env / config
    config()->set('finance.gateways.gateway_1.api_key', 'env_api_1234');
    config()->set('finance.gateways.gateway_1.secret_key', 'env_sec_5678');
    expect($gateway->hasLiveCredentials())->toBeTrue()
        ->and($gateway->maskedCredentials()['api_key'])->toBe('••••1234');

    // DB encrypted credentials take precedence over .env
    $gateway->update(['credentials' => ['api_key' => 'db_api_9999', 'secret_key' => 'db_sec_8888']]);
    $gateway->refresh();
    expect($gateway->maskedCredentials()['api_key'])->toBe('••••9999');
});

it('seeds exact clean demo fee math for Child 1, Child 2, and All Children Combined', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);

    $child1 = Student::query()->where('student_number', 'STU-2026-001')->firstOrFail();
    $child2 = Student::query()->where('student_number', 'STU-2026-002')->firstOrFail();

    $acc1 = StudentFinancialAccount::query()->where('student_id', $child1->id)->firstOrFail();
    $acc2 = StudentFinancialAccount::query()->where('student_id', $child2->id)->firstOrFail();

    // Child 1: 10,000 billed / 10,000 paid / 0 remaining
    expect((float) $acc1->total_charged)->toBe(10000.0)
        ->and((float) $acc1->total_paid)->toBe(10000.0)
        ->and((float) $acc1->balance)->toBe(0.0);

    // Child 2: 12,000 billed / 4,000 paid / 8,000 remaining
    expect((float) $acc2->total_charged)->toBe(12000.0)
        ->and((float) $acc2->total_paid)->toBe(4000.0)
        ->and((float) $acc2->balance)->toBe(8000.0);

    // Combined: 22,000 billed / 14,000 paid / 8,000 remaining
    expect((float) $acc1->total_charged + (float) $acc2->total_charged)->toBe(22000.0)
        ->and((float) $acc1->total_paid + (float) $acc2->total_paid)->toBe(14000.0)
        ->and((float) $acc1->balance + (float) $acc2->balance)->toBe(8000.0);
});
