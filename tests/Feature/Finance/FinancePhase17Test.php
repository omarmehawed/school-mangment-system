<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Auth\Models\Role;
use App\Modules\Finance\Adapters\FakeSandboxGatewayAdapter;
use App\Modules\Finance\Contracts\FinanceChargeContract;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\DiscountStatus;
use App\Modules\Finance\Enums\DiscountType;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Enums\PriceListStatus;
use App\Modules\Finance\Enums\RefundStatus;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\Discount;
use App\Modules\Finance\Models\InstallmentPlan;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentMethod;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\PriceList;
use App\Modules\Finance\Models\PriceListItem;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Services\FinanceBillingService;
use App\Modules\Finance\Services\PaymentLedgerService;
use App\Modules\Finance\Services\PriceResolutionService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolLocalizationSetting;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Student;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{
 *   financeOfficer: User,
 *   financeApprover: User,
 *   teacherUser: User,
 *   branchA: Branch,
 *   branchB: Branch,
 *   year: AcademicYear,
 *   stage: EducationalStage,
 *   grade: GradeLevel,
 *   studentA: Student,
 *   studentB: Student,
 *   category: BillableCategory,
 *   tuitionItem: BillableItem,
 *   freeItem: BillableItem,
 *   cashMethod: PaymentMethod,
 *   bankMethod: PaymentMethod,
 *   sandboxMethod: PaymentMethod,
 * }
 */
function seedFinancePhase17Fixture(): array
{
    (new RolesAndPermissionsSeeder)->run();

    if (Schema::hasTable('school_modules')) {
        DB::table('school_modules')->updateOrInsert(
            ['module_key' => 'finance'],
            ['is_enabled' => true, 'updated_at' => now(), 'created_at' => now()],
        );
    }

    $school = SchoolProfile::query()->create([
        'name_en' => 'Finance Academy',
        'name_ar' => 'أكاديمية المالية',
        'code' => 'FIN-P17',
    ]);

    $branchA = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'code' => 'MAIN-F17',
        'status' => 'active',
        'is_default' => true,
    ]);

    $branchB = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'East Branch',
        'name_ar' => 'الفرع الشرقي',
        'code' => 'EAST-F17',
        'status' => 'active',
        'is_default' => false,
    ]);

    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => '2026-2027',
        'name_ar' => '2026-2027',
        'code' => 'AY2627-F17',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    $stage = EducationalStage::query()->create([
        'name_en' => 'Primary',
        'name_ar' => 'الابتدائية',
        'code' => 'PRI-F17',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $grade = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 5',
        'name_ar' => 'الصف الخامس',
        'code' => 'G5-F17',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $financeOfficer = User::factory()->create([
        'name' => 'Finance Cashier',
        'email' => 'cashier.f17@example.com',
        'email_verified_at' => now(),
    ]);
    $financeOfficer->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $financeApprover = User::factory()->create([
        'name' => 'Finance Approver',
        'email' => 'approver.f17@example.com',
        'email_verified_at' => now(),
    ]);
    $financeApprover->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $teacherUser = User::factory()->create([
        'name' => 'Non-Finance Teacher',
        'email' => 'teacher.f17@example.com',
        'email_verified_at' => now(),
    ]);
    $teacherUser->assignRole('Teacher');

    $studentA = Student::query()->create([
        'student_number' => 'STU-F17-001',
        'first_name_en' => 'Youssef',
        'last_name_en' => 'Nabil',
        'first_name_ar' => 'يوسف',
        'last_name_ar' => 'نبيل',
        'gender' => 'male',
        'date_of_birth' => '2015-04-10',
        'status' => 'active',
        'branch_id' => $branchA->id,
    ]);

    $studentB = Student::query()->create([
        'student_number' => 'STU-F17-002',
        'first_name_en' => 'Mariam',
        'last_name_en' => 'Tarek',
        'first_name_ar' => 'مريم',
        'last_name_ar' => 'طارق',
        'gender' => 'female',
        'date_of_birth' => '2015-07-18',
        'status' => 'active',
        'branch_id' => $branchB->id,
    ]);

    $category = BillableCategory::query()->create([
        'code' => 'TUITION-F17',
        'name_en' => 'Tuition Fees',
        'name_ar' => 'الرسوم الدراسية',
        'category_type' => 'tuition',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $tuitionItem = BillableItem::query()->create([
        'billable_category_id' => $category->id,
        'code' => 'ANNUAL-TUITION-F17',
        'name_en' => 'Annual Tuition',
        'name_ar' => 'الرسوم السنوية',
        'billing_frequency' => 'annual',
        'is_mandatory' => true,
        'allow_installments' => true,
        'allow_discounts' => true,
        'is_active' => true,
    ]);

    $freeItem = BillableItem::query()->create([
        'billable_category_id' => $category->id,
        'code' => 'FREE-ORIENTATION-F17',
        'name_en' => 'Free Orientation',
        'name_ar' => 'توجيه مجاني',
        'billing_frequency' => 'one_time',
        'is_mandatory' => false,
        'allow_installments' => false,
        'allow_discounts' => false,
        'is_active' => true,
    ]);

    $cashMethod = PaymentMethod::query()->create([
        'code' => 'CASH-F17',
        'name_en' => 'Cash',
        'name_ar' => 'نقدي',
        'channel_type' => 'manual_cash',
        'gateway_driver' => 'manual_cash',
        'requires_verification' => false,
        'requires_cash_drawer' => true,
        'is_active' => true,
    ]);

    $bankMethod = PaymentMethod::query()->create([
        'code' => 'BANK-F17',
        'name_en' => 'Bank Transfer',
        'name_ar' => 'تحويل بنكي',
        'channel_type' => 'bank_transfer',
        'gateway_driver' => 'bank_transfer',
        'requires_verification' => true,
        'requires_cash_drawer' => false,
        'is_active' => true,
    ]);

    $sandboxMethod = PaymentMethod::query()->create([
        'code' => 'SANDBOX-F17',
        'name_en' => 'Fake Sandbox Online',
        'name_ar' => 'بوابة تجريبية',
        'channel_type' => 'online_gateway',
        'gateway_driver' => 'fake_sandbox',
        'requires_verification' => false,
        'requires_cash_drawer' => false,
        'is_active' => true,
    ]);

    return [
        'financeOfficer' => $financeOfficer,
        'financeApprover' => $financeApprover,
        'teacherUser' => $teacherUser,
        'branchA' => $branchA,
        'branchB' => $branchB,
        'year' => $year,
        'stage' => $stage,
        'grade' => $grade,
        'studentA' => $studentA,
        'studentB' => $studentB,
        'category' => $category,
        'tuitionItem' => $tuitionItem,
        'freeItem' => $freeItem,
        'cashMethod' => $cashMethod,
        'bankMethod' => $bankMethod,
        'sandboxMethod' => $sandboxMethod,
    ];
}

it('resolves dynamic pricing, detects conflicts, and preserves immutable charge price snapshots', function (): void {
    $fx = seedFinancePhase17Fixture();
    $resolver = app(PriceResolutionService::class);
    $billing = app(FinanceBillingService::class);

    $priceList = PriceList::query()->create([
        'academic_year_id' => $fx['year']->id,
        'branch_id' => $fx['branchA']->id,
        'code' => 'PL-2026-MAIN',
        'name_en' => '2026 Main Price List',
        'name_ar' => 'قائمة أسعار 2026',
        'effective_from' => '2026-09-01',
        'effective_to' => '2027-06-30',
        'currency_code' => 'USD',
        'status' => PriceListStatus::Published,
    ]);

    $priceItem = PriceListItem::query()->create([
        'price_list_id' => $priceList->id,
        'billable_item_id' => $fx['tuitionItem']->id,
        'educational_stage_id' => $fx['stage']->id,
        'grade_level_id' => $fx['grade']->id,
        'price' => '1500.00',
        'is_active' => true,
    ]);

    $resolved = $resolver->resolve($fx['tuitionItem']->id, [
        'academic_year_id' => $fx['year']->id,
        'branch_id' => $fx['branchA']->id,
        'educational_stage_id' => $fx['stage']->id,
        'grade_level_id' => $fx['grade']->id,
        'effective_date' => '2026-10-01',
    ]);

    expect($resolved['resolved'])->toBeTrue()
        ->and($resolved['conflict'])->toBeFalse()
        ->and($resolved['price'])->toBe('1500.00');

    // Create charge -> captures immutable price snapshot
    $charge = $billing->createCharge(
        sourceType: 'enrollment',
        sourceId: 'enr-snap-1',
        studentId: $fx['studentA']->id,
        guardianId: null,
        billableItemId: $fx['tuitionItem']->id,
        context: [
            'academic_year_id' => $fx['year']->id,
            'branch_id' => $fx['branchA']->id,
            'educational_stage_id' => $fx['stage']->id,
            'grade_level_id' => $fx['grade']->id,
            'effective_date' => '2026-10-01',
        ],
    );

    expect($charge)->not->toBeNull()
        ->and((string) $charge?->unit_amount)->toBe('1500.00')
        ->and((string) $charge?->final_amount)->toBe('1500.00');

    // Editing the price list after charge creation MUST NOT alter the existing charge
    $priceItem->update(['price' => '2200.00']);
    $charge?->refresh();
    expect((string) $charge?->unit_amount)->toBe('1500.00')
        ->and((string) $charge?->final_amount)->toBe('1500.00');

    // Conflict detection: second equally specific published price list item
    $priceList2 = PriceList::query()->create([
        'academic_year_id' => $fx['year']->id,
        'branch_id' => $fx['branchA']->id,
        'code' => 'PL-2026-CONFLICT',
        'name_en' => '2026 Duplicate Price List',
        'name_ar' => 'قائمة مكررة',
        'effective_from' => '2026-09-01',
        'effective_to' => '2027-06-30',
        'currency_code' => 'USD',
        'status' => PriceListStatus::Published,
    ]);

    PriceListItem::query()->create([
        'price_list_id' => $priceList2->id,
        'billable_item_id' => $fx['tuitionItem']->id,
        'educational_stage_id' => $fx['stage']->id,
        'grade_level_id' => $fx['grade']->id,
        'price' => '1800.00',
        'is_active' => true,
    ]);

    $conflictResult = $resolver->resolve($fx['tuitionItem']->id, [
        'academic_year_id' => $fx['year']->id,
        'branch_id' => $fx['branchA']->id,
        'educational_stage_id' => $fx['stage']->id,
        'grade_level_id' => $fx['grade']->id,
        'effective_date' => '2026-10-01',
    ]);

    expect($conflictResult['conflict'])->toBeTrue();
});

it('enforces D13 idempotency, D14 optional-module pass-through when finance is disabled, and 0.00 free-item skip', function (): void {
    $fx = seedFinancePhase17Fixture();
    $contract = app(FinanceChargeContract::class);

    // D13 idempotency: same (source_type, source_id) returns the exact same charge
    $first = $contract->createCharge(
        sourceType: 'transport_route',
        sourceId: 'route-77',
        studentId: $fx['studentA']->id,
        guardianId: null,
        billableItemId: $fx['tuitionItem']->id,
        context: [
            'academic_year_id' => $fx['year']->id,
            'branch_id' => $fx['branchA']->id,
            'unit_amount' => '300.00',
        ],
    );

    $second = $contract->createCharge(
        sourceType: 'transport_route',
        sourceId: 'route-77',
        studentId: $fx['studentA']->id,
        guardianId: null,
        billableItemId: $fx['tuitionItem']->id,
        context: [
            'academic_year_id' => $fx['year']->id,
            'branch_id' => $fx['branchA']->id,
            'unit_amount' => '300.00',
        ],
    );

    expect($first)->not->toBeNull()
        ->and($second?->id)->toBe($first?->id)
        ->and(Charge::query()->where('source_type', 'transport_route')->where('source_id', 'route-77')->count())->toBe(1);

    // Free item (0.00) skip -> returns null and creates no charge
    $free = $contract->createCharge(
        sourceType: 'orientation',
        sourceId: 'orient-1',
        studentId: $fx['studentA']->id,
        guardianId: null,
        billableItemId: $fx['freeItem']->id,
        context: [
            'academic_year_id' => $fx['year']->id,
            'branch_id' => $fx['branchA']->id,
            'unit_amount' => '0.00',
        ],
    );

    expect($free)->toBeNull()
        ->and(Charge::query()->where('source_type', 'orientation')->where('source_id', 'orient-1')->exists())->toBeFalse();

    // D14 optional-module pass-through when finance is disabled
    if (Schema::hasTable('school_modules')) {
        DB::table('school_modules')->where('module_key', 'finance')->update(['is_enabled' => false]);

        $disabledResult = $contract->createCharge(
            sourceType: 'library_fine',
            sourceId: 'fine-99',
            studentId: $fx['studentA']->id,
            guardianId: null,
            billableItemId: $fx['tuitionItem']->id,
            context: [
                'academic_year_id' => $fx['year']->id,
                'branch_id' => $fx['branchA']->id,
                'unit_amount' => '25.00',
            ],
        );

        expect($contract->isFinanceEnabled())->toBeFalse()
            ->and($disabledResult)->toBeNull()
            ->and(Charge::query()->where('source_type', 'library_fine')->exists())->toBeFalse();
    }
});

it('handles invoices, installments, discounts with anti-stacking, non-negative invariant, and segregation of duties', function (): void {
    $fx = seedFinancePhase17Fixture();
    $billing = app(FinanceBillingService::class);
    $ledger = app(PaymentLedgerService::class);

    $charge = $billing->createCharge(
        sourceType: 'manual_charge',
        sourceId: 'inv-chg-1',
        studentId: $fx['studentA']->id,
        guardianId: null,
        billableItemId: $fx['tuitionItem']->id,
        context: [
            'academic_year_id' => $fx['year']->id,
            'branch_id' => $fx['branchA']->id,
            'unit_amount' => '1000.00',
        ],
    );
    expect($charge)->not->toBeNull();
    assert($charge instanceof Charge);

    // Non-stackable discount requiring approval
    $discount1 = Discount::query()->create([
        'code' => 'SCHOLAR-500',
        'name_en' => 'Scholarship 500',
        'name_ar' => 'منحة 500',
        'discount_type' => DiscountType::Fixed,
        'category' => 'scholarship',
        'value' => '500.00',
        'is_stackable' => false,
        'requires_approval' => true,
        'is_active' => true,
    ]);

    $chargeDiscount1 = $billing->applyDiscount($charge, $discount1, $fx['financeOfficer']->id, 'Merit');
    expect($chargeDiscount1->status)->toBe(DiscountStatus::Pending);

    // Approver approves discount (Segregation of Duties: approver != cashier)
    $billing->approveDiscount($chargeDiscount1, $fx['financeApprover']->id);
    $charge->refresh();
    expect((string) $charge->discount_amount)->toBe('500.00')
        ->and((string) $charge->final_amount)->toBe('500.00')
        ->and($chargeDiscount1->fresh()?->approved_by)->toBe($fx['financeApprover']->id);

    // Anti-stacking: applying another discount on top of a non-stackable discount must throw
    $discount2 = Discount::query()->create([
        'code' => 'EXTRA-700',
        'name_en' => 'Extra 700',
        'name_ar' => 'إضافي 700',
        'discount_type' => DiscountType::Fixed,
        'category' => 'sibling',
        'value' => '700.00',
        'is_stackable' => true,
        'requires_approval' => false,
        'is_active' => true,
    ]);

    expect(fn () => $billing->applyDiscount($charge, $discount2, $fx['financeOfficer']->id, 'Stack attempt'))
        ->toThrow(RuntimeException::class);

    // Non-negative invariant: discount exceeding gross amount clamps net_amount >= 0.00
    $chargeSmall = $billing->createCharge(
        sourceType: 'manual_charge',
        sourceId: 'inv-chg-small',
        studentId: $fx['studentA']->id,
        guardianId: null,
        billableItemId: $fx['tuitionItem']->id,
        context: [
            'academic_year_id' => $fx['year']->id,
            'branch_id' => $fx['branchA']->id,
            'unit_amount' => '100.00',
        ],
    );
    assert($chargeSmall instanceof Charge);

    $billing->applyDiscount($chargeSmall, $discount2, $fx['financeOfficer']->id, 'Large fixed');
    $chargeSmall->refresh();
    expect((float) $chargeSmall->final_amount)->toBeGreaterThanOrEqual(0.0);

    // Invoice creation & server-side total validation
    $invoice = $billing->createInvoice([
        'branch_id' => $fx['branchA']->id,
        'academic_year_id' => $fx['year']->id,
        'student_id' => $fx['studentA']->id,
        'charge_ids' => [$charge->id],
        'due_date' => '2026-10-15',
    ], $fx['financeOfficer']->id);

    expect($invoice->status)->toBe(InvoiceStatus::Issued)
        ->and((string) $invoice->subtotal)->toBe('1000.00')
        ->and((string) $invoice->discount_total)->toBe('500.00')
        ->and((string) $invoice->total_amount)->toBe('500.00')
        ->and((string) $invoice->outstanding_amount)->toBe('500.00');

    // Installment schedule reconciliation
    $plan = $billing->createInstallmentPlan([
        'student_financial_account_id' => (int) $charge->student_financial_account_id,
        'invoice_id' => $invoice->id,
        'academic_year_id' => $fx['year']->id,
        'name_en' => '2-Part Plan',
        'name_ar' => 'خطة قسطين',
        'total_planned_amount' => '500.00',
        'installment_count' => 2,
        'first_due_date' => '2026-10-15',
        'interval_days' => 30,
    ], $fx['financeOfficer']->id);

    expect($plan)->toBeInstanceOf(InstallmentPlan::class)
        ->and($plan->installments()->count())->toBe(2)
        ->and(number_format((float) $plan->installments()->sum('amount_due'), 2, '.', ''))->toBe('500.00');

    // Cash recorded by cashier (different user from discount approver)
    $payment = $ledger->recordManualPayment([
        'branch_id' => $fx['branchA']->id,
        'student_financial_account_id' => (int) $charge->student_financial_account_id,
        'payment_method_id' => $fx['cashMethod']->id,
        'amount' => '500.00',
        'currency_code' => 'USD',
    ], $fx['financeOfficer']->id);

    expect($payment->recorded_by)->not->toBe($chargeDiscount1->fresh()?->approved_by);
});

it('executes the full Fake Sandbox Gateway scenario suite', function (): void {
    $fx = seedFinancePhase17Fixture();
    $billing = app(FinanceBillingService::class);
    $ledger = app(PaymentLedgerService::class);
    $adapter = app(FakeSandboxGatewayAdapter::class);

    $account = $billing->getOrCreateAccount($fx['studentA']->id, $fx['branchA']->id);

    $initiate = function (string $scenario, string $amount = '250.00') use ($fx, $ledger, $account): PaymentTransaction {
        $res = $ledger->initiateGatewayPayment([
            'branch_id' => $fx['branchA']->id,
            'student_financial_account_id' => $account->id,
            'payment_method_id' => $fx['sandboxMethod']->id,
            'amount' => $amount,
            'currency_code' => 'USD',
            'scenario' => $scenario,
        ], $fx['financeOfficer']->id);

        return $res['transaction'];
    };

    // 1. Success webhook
    $txSuccess = $initiate('success');
    $builtSuccess = $adapter->buildSimulatedWebhook($txSuccess, 'success', 'evt-success-1');
    $this->postJson(route('finance.sandbox.webhook'), $builtSuccess['payload'], $builtSuccess['headers'])
        ->assertOk()
        ->assertJson(['status' => 'succeeded', 'transaction_status' => PaymentStatus::Succeeded->value]);

    // 2. Duplicate webhook idempotency
    $this->postJson(route('finance.sandbox.webhook'), $builtSuccess['payload'], $builtSuccess['headers'])
        ->assertOk()
        ->assertJson(['idempotent' => true, 'transaction_status' => PaymentStatus::Succeeded->value]);

    // 3. Out-of-order webhook guard (late processing webhook after succeeded must NOT downgrade)
    $builtOutOfOrder = $adapter->buildSimulatedWebhook($txSuccess, 'out_of_order_webhook', 'evt-ooo-1');
    $this->postJson(route('finance.sandbox.webhook'), $builtOutOfOrder['payload'], $builtOutOfOrder['headers'])
        ->assertOk();
    expect($txSuccess->fresh()?->status)->toBe(PaymentStatus::Succeeded);

    // 4. Failure webhook
    $txFail = $initiate('failure');
    $builtFail = $adapter->buildSimulatedWebhook($txFail, 'failure', 'evt-fail-1');
    $this->postJson(route('finance.sandbox.webhook'), $builtFail['payload'], $builtFail['headers'])
        ->assertOk()
        ->assertJson(['transaction_status' => PaymentStatus::Failed->value]);

    // 5. Redirect-without-webhook: redirect NEVER marks paid!
    $txRedirect = $initiate('redirect_without_webhook');
    $this->getJson(route('finance.sandbox.redirect', ['reference' => $txRedirect->reference, 'scenario' => 'redirect_without_webhook']))
        ->assertOk();
    expect($txRedirect->fresh()?->status)->not->toBe(PaymentStatus::Succeeded);

    // 6. Delayed/missing webhook -> reconcile (queryStatus)
    $txDelayed = $initiate('delayed_webhook');
    expect($txDelayed->status)->toBe(PaymentStatus::Processing);
    $reconciled = $ledger->reconcileTransaction($txDelayed, $fx['financeOfficer']->id);
    expect($reconciled->status)->toBe(PaymentStatus::Succeeded);

    // 7. Amount mismatch -> under_review
    $txMismatch = $initiate('amount_mismatch', '300.00');
    $builtMismatch = $adapter->buildSimulatedWebhook($txMismatch, 'amount_mismatch', 'evt-mismatch-1');
    $this->postJson(route('finance.sandbox.webhook'), $builtMismatch['payload'], $builtMismatch['headers'])
        ->assertOk()
        ->assertJson(['transaction_status' => PaymentStatus::UnderReview->value]);

    // 8. Invalid HMAC signature -> rejected (401)
    $txInvalidSig = $initiate('invalid_signature');
    $builtInvalidSig = $adapter->buildSimulatedWebhook($txInvalidSig, 'invalid_signature', 'evt-badsig-1');
    $this->postJson(route('finance.sandbox.webhook'), $builtInvalidSig['payload'], $builtInvalidSig['headers'])
        ->assertStatus(401)
        ->assertJson(['status' => 'invalid_signature']);
    expect($txInvalidSig->fresh()?->status)->toBe(PaymentStatus::Processing);
});

it('supports manual bank collection, verify, multi-invoice allocation, partial and full refunds, and branded PDF downloads', function (): void {
    $fx = seedFinancePhase17Fixture();
    $billing = app(FinanceBillingService::class);
    $ledger = app(PaymentLedgerService::class);

    $charge1 = $billing->createCharge('manual_charge', 'multi-1', $fx['studentA']->id, null, $fx['tuitionItem']->id, [
        'academic_year_id' => $fx['year']->id,
        'branch_id' => $fx['branchA']->id,
        'unit_amount' => '400.00',
    ]);
    $charge2 = $billing->createCharge('manual_charge', 'multi-2', $fx['studentA']->id, null, $fx['tuitionItem']->id, [
        'academic_year_id' => $fx['year']->id,
        'branch_id' => $fx['branchA']->id,
        'unit_amount' => '600.00',
    ]);
    assert($charge1 instanceof Charge && $charge2 instanceof Charge);

    $invoice1 = $billing->createInvoice([
        'branch_id' => $fx['branchA']->id,
        'academic_year_id' => $fx['year']->id,
        'student_id' => $fx['studentA']->id,
        'charge_ids' => [$charge1->id],
    ], $fx['financeOfficer']->id);

    $invoice2 = $billing->createInvoice([
        'branch_id' => $fx['branchA']->id,
        'academic_year_id' => $fx['year']->id,
        'student_id' => $fx['studentA']->id,
        'charge_ids' => [$charge2->id],
    ], $fx['financeOfficer']->id);

    // Bank transfer starts pending -> requires verification
    $tx = $ledger->recordManualPayment([
        'branch_id' => $fx['branchA']->id,
        'student_financial_account_id' => (int) $charge1->student_financial_account_id,
        'payment_method_id' => $fx['bankMethod']->id,
        'amount' => '1000.00',
        'currency_code' => 'USD',
        'external_bank_reference' => 'BNK-REF-999',
    ], $fx['financeOfficer']->id);

    expect($tx->status)->toBe(PaymentStatus::Pending);

    $tx = $ledger->verifyManualPayment($tx, $fx['financeApprover']->id, true, 'Bank slip confirmed');
    expect($tx->status)->toBe(PaymentStatus::Succeeded);

    // Multi-invoice allocation
    $ledger->allocatePayment($tx, [
        ['charge_id' => $charge1->id, 'invoice_id' => $invoice1->id, 'amount' => '400.00'],
        ['charge_id' => $charge2->id, 'invoice_id' => $invoice2->id, 'amount' => '600.00'],
    ], $fx['financeOfficer']->id);

    expect($invoice1->fresh()?->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice2->fresh()?->status)->toBe(InvoiceStatus::Paid)
        ->and($charge1->fresh()?->status)->toBe(ChargeStatus::Paid)
        ->and($charge2->fresh()?->status)->toBe(ChargeStatus::Paid);

    // Partial refund (300.00) -> append-only
    $refund1 = $ledger->requestRefund($tx, '300.00', 'Partial withdrawal', $fx['financeOfficer']->id);
    $refund1 = $ledger->approveAndProcessRefund($refund1, $fx['financeApprover']->id);
    expect($refund1->status)->toBe(RefundStatus::Completed)
        ->and($tx->fresh()?->status)->toBe(PaymentStatus::PartiallyRefunded);

    // Exceeding max refundable (800.00 > remaining 700.00) must throw
    expect(fn () => $ledger->requestRefund($tx->fresh() ?? $tx, '800.00', 'Over-refund', $fx['financeOfficer']->id))
        ->toThrow(RuntimeException::class);

    // Remaining full refund (700.00) -> Refunded
    $refund2 = $ledger->requestRefund($tx->fresh() ?? $tx, '700.00', 'Full withdrawal', $fx['financeOfficer']->id);
    $refund2 = $ledger->approveAndProcessRefund($refund2, $fx['financeApprover']->id);
    expect($refund2->status)->toBe(RefundStatus::Completed)
        ->and($tx->fresh()?->status)->toBe(PaymentStatus::Refunded)
        ->and(Refund::query()->where('payment_transaction_id', $tx->id)->count())->toBe(2);

    // Branded PDF downloads (receipt, invoice, statement, refund-note) non-empty check
    $accountId = (int) $charge1->student_financial_account_id;
    expect($accountId)->toBeGreaterThan(0);

    foreach ([
        route('finance.payments.receipt.pdf', $tx),
        route('finance.invoices.pdf', $invoice1),
        route('finance.accounts.statement.pdf', $accountId),
        route('finance.refunds.note.pdf', $refund1),
    ] as $pdfUrl) {
        $pdfResp = $this->actingAs($fx['financeApprover'])->get($pdfUrl);
        $pdfResp->assertOk();
        expect(strlen((string) $pdfResp->getContent()))->toBeGreaterThan(100);
    }
});

it('enforces strict RBAC and branch isolation on Finance Hub', function (): void {
    $this->withoutVite();
    $fx = seedFinancePhase17Fixture();
    $billing = app(FinanceBillingService::class);

    $billing->createCharge('manual_charge', 'br-a-1', $fx['studentA']->id, null, $fx['tuitionItem']->id, [
        'academic_year_id' => $fx['year']->id,
        'branch_id' => $fx['branchA']->id,
        'unit_amount' => '200.00',
    ]);
    $billing->createCharge('manual_charge', 'br-b-1', $fx['studentB']->id, null, $fx['tuitionItem']->id, [
        'academic_year_id' => $fx['year']->id,
        'branch_id' => $fx['branchB']->id,
        'unit_amount' => '350.00',
    ]);

    // Teacher without finance.view permission -> 403
    $this->actingAs($fx['teacherUser'])
        ->get(route('finance.index'))
        ->assertForbidden();

    // Authorized finance user filtering by branchA sees only branchA charges
    $this->actingAs($fx['financeApprover'])
        ->get(route('finance.index', ['branch_id' => $fx['branchA']->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('finance/index')
            ->has('charges.data', 1)
            ->where('charges.data.0.branch_id', $fx['branchA']->id)
        );
});

it('enforces server-side branch scoping for branch-assigned finance users', function (): void {
    $this->withoutVite();
    $fx = seedFinancePhase17Fixture();
    $billing = app(FinanceBillingService::class);

    $chargeA = $billing->createCharge('manual_charge', 'br-scope-a', $fx['studentA']->id, null, $fx['tuitionItem']->id, [
        'academic_year_id' => $fx['year']->id,
        'branch_id' => $fx['branchA']->id,
        'unit_amount' => '250.00',
    ]);
    $chargeB = $billing->createCharge('manual_charge', 'br-scope-b', $fx['studentB']->id, null, $fx['tuitionItem']->id, [
        'academic_year_id' => $fx['year']->id,
        'branch_id' => $fx['branchB']->id,
        'unit_amount' => '450.00',
    ]);
    expect($chargeA)->not->toBeNull()->and($chargeB)->not->toBeNull();

    $branchCashier = User::factory()->create([
        'name' => 'Branch A Cashier',
        'email' => 'branch-a-cashier@example.com',
        'email_verified_at' => now(),
    ]);
    $branchCashier->assignRole('Cashier');
    DB::table('user_branch_assignments')->insert([
        'user_id' => $branchCashier->id,
        'branch_id' => $fx['branchA']->id,
        'is_primary' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Removing branch_id filter still restricts to Branch A only (zero Branch B data)
    $this->actingAs($branchCashier)
        ->get(route('finance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('finance/index')
            ->has('charges.data', 1)
            ->where('charges.data.0.branch_id', $fx['branchA']->id)
            ->has('lookups.branches', 1)
            ->where('lookups.branches.0.id', $fx['branchA']->id)
        );

    // Manipulating branch_id to Branch B returns 403
    $this->actingAs($branchCashier)
        ->get(route('finance.index', ['branch_id' => $fx['branchB']->id]))
        ->assertForbidden();

    // Mutating Branch B payment returns 403
    $this->actingAs($branchCashier)
        ->post(route('finance.payments.manual.store'), [
            'branch_id' => $fx['branchB']->id,
            'payment_method_id' => $fx['cashMethod']->id,
            'amount' => '100.00',
        ])
        ->assertForbidden();
});

it('returns 403 on finance routes when finance module is disabled in school_module_settings', function (): void {
    $this->withoutVite();
    $fx = seedFinancePhase17Fixture();
    $school = SchoolProfile::query()->firstOrFail();

    SchoolModuleSetting::query()->updateOrCreate(
        ['school_profile_id' => $school->id, 'module_key' => 'finance'],
        ['is_enabled' => false, 'disabled_at' => now()],
    );

    $this->actingAs($fx['financeApprover'])
        ->get(route('finance.index'))
        ->assertForbidden();

    $this->actingAs($fx['financeApprover'])
        ->get(route('finance.students.search'))
        ->assertForbidden();

    expect(app(FinanceChargeContract::class)->isFinanceEnabled())->toBeFalse();
});

it('uses SchoolLocalizationSetting currency_code instead of hardcoded USD', function (): void {
    $fx = seedFinancePhase17Fixture();
    $school = SchoolProfile::query()->firstOrFail();

    SchoolLocalizationSetting::query()->create([
        'school_profile_id' => $school->id,
        'default_locale' => 'ar',
        'enabled_locales' => ['ar', 'en'],
        'timezone' => 'Africa/Cairo',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'week_start_day' => 6,
        'number_format' => '1,234.56',
        'decimal_separator' => '.',
        'thousands_separator' => ',',
        'currency_code' => 'SAR',
    ]);

    $billing = app(FinanceBillingService::class);
    $charge = $billing->createCharge('manual_charge', 'curr-sar-1', $fx['studentA']->id, null, $fx['tuitionItem']->id, [
        'academic_year_id' => $fx['year']->id,
        'branch_id' => $fx['branchA']->id,
        'unit_amount' => '500.00',
    ]);

    expect($charge)->not->toBeNull()
        ->and($charge?->currency_code)->toBe('SAR');
});

it('returns branch-scoped paginated results from finance student search', function (): void {
    $fx = seedFinancePhase17Fixture();
    $billing = app(FinanceBillingService::class);
    $billing->getOrCreateAccount($fx['studentA']->id, $fx['branchA']->id);
    $billing->getOrCreateAccount($fx['studentB']->id, $fx['branchB']->id);

    $branchCashier = User::factory()->create([
        'name' => 'Branch A Search Cashier',
        'email' => 'branch-a-search@example.com',
        'email_verified_at' => now(),
    ]);
    $branchCashier->assignRole('Cashier');
    DB::table('user_branch_assignments')->insert([
        'user_id' => $branchCashier->id,
        'branch_id' => $fx['branchA']->id,
        'is_primary' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->actingAs($branchCashier)
        ->getJson(route('finance.students.search', ['search' => 'STU-F17']))
        ->assertOk()
        ->assertJsonPath('per_page', 15)
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $fx['studentA']->id);

    expect($response->json('data.0.student_number'))->toBe('STU-F17-001');

    // Requesting unauthorized branch returns 403
    $this->actingAs($branchCashier)
        ->getJson(route('finance.students.search', ['branch_id' => $fx['branchB']->id]))
        ->assertForbidden();
});
