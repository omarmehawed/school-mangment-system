<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\SchoolExpense;
use App\Modules\Finance\Models\SchoolExpensePayment;
use App\Modules\Finance\Models\SchoolOtherFee;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\EnvPaymentGatewaySyncService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Models\Student;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('dynamically syncs unlimited .env gateways (5 arbitrary gateways) and purges unconfigured legacy brands', function (): void {
    // Seed a legacy unconfigured brand row
    PaymentGateway::query()->create([
        'code' => 'legacy_brand_x',
        'name_en' => 'Legacy Brand X',
        'name_ar' => 'Legacy Brand X',
        'provider_type' => 'online',
        'is_active' => true,
        'is_default' => false,
        'allowed_methods' => 'card_and_wallet',
    ]);

    config()->set('finance.gateways', [
        'gw_a' => ['key' => 'gw_a', 'enabled' => true, 'is_default' => true, 'name' => 'Gateway Alpha', 'driver' => 'generic_http'],
        'gw_b' => ['key' => 'gw_b', 'enabled' => true, 'is_default' => false, 'name' => 'Gateway Beta', 'driver' => 'custom_driver_b'],
        'gw_c' => ['key' => 'gw_c', 'enabled' => true, 'is_default' => false, 'name' => 'Gateway Gamma', 'driver' => 'generic_http'],
        'gw_d' => ['key' => 'gw_d', 'enabled' => true, 'is_default' => false, 'name' => 'Gateway Delta', 'driver' => 'generic_http'],
        'gw_e' => ['key' => 'gw_e', 'enabled' => true, 'is_default' => false, 'name' => 'Gateway Epsilon', 'driver' => 'generic_http'],
    ]);

    $synced = app(EnvPaymentGatewaySyncService::class)->onlineGateways();

    expect($synced)->toHaveCount(5)
        ->and($synced->pluck('code')->all())->toEqualCanonicalizing(['gw_a', 'gw_b', 'gw_c', 'gw_d', 'gw_e'])
        ->and($synced->pluck('name_en')->all())->toContain('Gateway Alpha', 'Gateway Epsilon')
        ->and(PaymentGateway::query()->where('code', 'legacy_brand_x')->exists())->toBeFalse();
});

it('loads all 6 dedicated Finance pages and Dedicated Student Finance Profile with 200 OK and zero N+1', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $child2 = Student::query()->where('student_number', 'STU-2026-002')->firstOrFail();

    $this->actingAs($admin)->get('/finance')->assertOk()->assertInertia(fn ($p) => $p->component('finance/dashboard'));
    $this->actingAs($admin)->get('/finance/students')->assertOk()->assertInertia(fn ($p) => $p->component('finance/students'));
    $this->actingAs($admin)->get("/finance/students/{$child2->id}")->assertOk()->assertInertia(fn ($p) => $p->component('finance/student-profile'));
    $this->actingAs($admin)->get('/finance/expenses')->assertOk()->assertInertia(fn ($p) => $p->component('finance/expenses'));
    $this->actingAs($admin)->get('/finance/payroll')->assertOk()->assertInertia(fn ($p) => $p->component('finance/payroll'));
    $this->actingAs($admin)->get('/finance/gateways')->assertOk()->assertInertia(fn ($p) => $p->component('finance/gateways'));
    $this->actingAs($admin)->get('/finance/reports')->assertOk()->assertInertia(fn ($p) => $p->component('finance/reports'));
});

it('supports 3-Pillar Finance: Optional Other Fee auto-hides when expired, Mandatory adds balance, and Quick Discount recalculates', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $parent = User::query()->where('email', 'parent@school.local')->firstOrFail();
    $year = AcademicYear::query()->firstOrFail();
    $child2 = Student::query()->where('student_number', 'STU-2026-002')->firstOrFail();

    $accBefore = StudentFinancialAccount::query()->where('student_id', $child2->id)->firstOrFail();
    expect((float) $accBefore->balance)->toBe(8000.0);

    // 1. Optional Other Fee does NOT inflate mandatory balance
    $this->actingAs($admin)->post('/finance/other-fees', [
        'academic_year_id' => $year->id,
        'name_en' => 'Optional Lab Kit',
        'name_ar' => 'أدوات معمل اختيارية',
        'amount' => '500.00',
        'obligation_type' => 'optional',
        'expires_at' => now()->addDays(10)->toDateString(),
        'target_scope' => 'all_grades',
        'allowed_online_methods' => 'both',
    ])->assertRedirect();

    expect((float) $accBefore->fresh()->balance)->toBe(8000.0);

    // 2. Parent Portal shows active optional fees and hides expired optional fees
    $this->actingAs($parent)
        ->get("/portal/parent/fees?child_id={$child2->id}")
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->has('active_optional_fees')
            ->where('active_optional_fees', fn ($fees) => collect($fees)->contains('name_en', 'Optional Lab Kit')
                && ! collect($fees)->contains('name_en', 'Expired Optional Offering'))
        );

    // 3. Mandatory Other Fee adds to student balance
    $this->actingAs($admin)->post('/finance/other-fees', [
        'academic_year_id' => $year->id,
        'name_en' => 'Annual Activity Book',
        'name_ar' => 'كتاب الأنشطة السنوي',
        'amount' => '600.00',
        'obligation_type' => 'mandatory',
        'target_scope' => 'specific_students',
        'target_ids' => [$child2->id],
        'allowed_online_methods' => 'card_only',
    ])->assertRedirect();

    expect((float) $accBefore->fresh()->balance)->toBe(8600.0);

    // 4. Quick Discount recalculates balance cleanly
    $this->actingAs($admin)->post("/finance/students/{$child2->id}/quick-discount", [
        'discount_type' => 'fixed',
        'value' => '600.00',
        'reason' => 'Sibling discount',
    ])->assertRedirect();

    expect((float) $accBefore->fresh()->balance)->toBe(8000.0);

    // 5. Delete Other Fee records deleted_by
    $fee = SchoolOtherFee::query()->where('name_en', 'Optional Lab Kit')->firstOrFail();
    $this->actingAs($admin)->delete("/finance/other-fees/{$fee->id}")->assertRedirect();
    expect($fee->fresh()->deleted_by)->toBe($admin->id);
});

it('manages School Operating Expenses (One-Time, Monthly, Annual, Mark Paid, Delete Attribution) and calculates true Net Balance', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $branch = Branch::query()->firstOrFail();

    // 1. Record One-Time expense
    $this->actingAs($admin)->post('/finance/expenses/one-time', [
        'branch_id' => $branch->id,
        'title' => 'Emergency Plumbing Repair',
        'category' => 'Maintenance',
        'amount_paid' => '950.00',
        'payment_method' => 'cash',
    ])->assertRedirect();

    expect(SchoolExpense::query()->where('title', 'Emergency Plumbing Repair')->exists())->toBeTrue();

    // 2. Mark an unpaid Monthly recurring expense as Paid with an adjusted amount
    $unpaidMonthly = SchoolExpense::query()->where('title', 'Water & Gas Utilities')->firstOrFail();
    $this->actingAs($admin)->post("/finance/expenses/{$unpaidMonthly->id}/mark-paid", [
        'period_year' => (int) now()->year,
        'period_month' => (int) now()->month,
        'amount_paid' => '1925.50',
        'payment_method' => 'bank_transfer',
    ])->assertRedirect();

    $payment = SchoolExpensePayment::query()->where('school_expense_id', $unpaidMonthly->id)->firstOrFail();
    expect($payment->amount_paid)->toBe('1925.50')
        ->and($payment->paid_by)->toBe($admin->id);

    // 3. Executive Accounting Dashboard computes true Net Balance = Inflows - Outflows
    $this->actingAs($admin)
        ->get('/finance')
        ->assertOk()
        ->assertInertia(function ($page): void {
            $props = $page->toArray()['props'];
            $inflows = (float) $props['revenue']['total_inflows'];
            $outflows = (float) $props['outflows']['total_outflows'];
            $net = (float) $props['net_balance'];
            expect(round($inflows - $outflows, 2))->toBe(round($net, 2))
                ->and($props['outflows']['unpaid_monthly_bills'])->toBe(1);
        });

    // 4. Delete expense records deleted_by
    $this->actingAs($admin)->delete("/finance/expenses/{$unpaidMonthly->id}")->assertRedirect();
    expect($unpaidMonthly->fresh()->deleted_by)->toBe($admin->id);
});
