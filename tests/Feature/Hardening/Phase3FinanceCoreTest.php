<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Finance\Core\AccountTotalsService;
use App\Modules\Finance\Core\DiscountService;
use App\Modules\Finance\Core\InstallmentPlanService;
use App\Modules\Finance\Core\ManualRefundService;
use App\Modules\Finance\Core\PaymentAttemptTrackingService;
use App\Modules\Finance\Core\PaymentReconciliationService;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\DiscountStatus;
use App\Modules\Finance\Enums\PaymentAttemptStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Enums\RefundStatus;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\InstallmentPlan;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\InvoiceItem;
use App\Modules\Finance\Models\PaymentAllocation;
use App\Modules\Finance\Models\PaymentAttempt;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\PaymentMethod;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\PaymentLedgerService;
use App\Modules\Finance\Services\ThreePillarFinanceService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Student;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Phase 3 comprehensive verification suite (F-1 through F-13, with Manual Refund Recording Only for F-10).
 *
 * @return array<string, mixed>
 */
function buildPhase3Fixture(): array
{
    $school = SchoolProfile::query()->create(['name_en' => 'P3 School', 'name_ar' => 'مدرسة', 'code' => 'P3-SCH']);
    $branchA = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Branch A', 'name_ar' => 'فرع أ', 'code' => 'P3-BRA', 'is_default' => true]);
    $branchB = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Branch B', 'name_ar' => 'فرع ب', 'code' => 'P3-BRB', 'is_default' => false]);
    $year = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '٢٠٢٦', 'code' => 'P3-AY', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true]);

    $tuitionCat = BillableCategory::query()->create(['code' => 'TUITION', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
    $tripCat = BillableCategory::query()->create(['code' => 'TRIPS', 'name_en' => 'Trips', 'name_ar' => 'رحلات']);
    $tuitionItem = BillableItem::query()->create(['billable_category_id' => $tuitionCat->id, 'code' => 'P3-TUI', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
    $tripItem = BillableItem::query()->create(['billable_category_id' => $tripCat->id, 'code' => 'P3-TRP', 'name_en' => 'Trip', 'name_ar' => 'رحلة']);
    $method = PaymentMethod::query()->create(['code' => 'CASH', 'name_en' => 'Cash', 'name_ar' => 'نقدي']);

    $student = Student::query()->create(['student_number' => 'P3-STU-1', 'first_name' => 'Ahmed', 'last_name' => 'Ali', 'first_name_en' => 'Ahmed', 'last_name_en' => 'Ali', 'first_name_ar' => 'أحمد', 'last_name_ar' => 'علي']);
    $account = StudentFinancialAccount::query()->create([
        'student_id' => $student->id, 'branch_id' => $branchA->id, 'account_number' => 'P3-ACC-1', 'currency_code' => 'EGP',
        'balance' => '11000.00', 'total_charged' => '11000.00', 'total_paid' => '0.00',
    ]);

    $charge = Charge::query()->create([
        'student_financial_account_id' => $account->id, 'student_id' => $student->id, 'academic_year_id' => $year->id,
        'branch_id' => $branchA->id, 'billable_item_id' => $tuitionItem->id, 'charge_number' => 'P3-CHG-1',
        'source_type' => 'p3_test', 'source_id' => 1, 'description_en_snapshot' => 'Tuition', 'description_ar_snapshot' => 'مصروفات',
        'quantity' => 1, 'unit_amount' => '11000.00', 'original_amount' => '11000.00', 'final_amount' => '11000.00',
        'paid_amount' => '0.00', 'remaining_amount' => '11000.00', 'currency_code' => 'EGP', 'status' => ChargeStatus::Open,
    ]);

    $invoice = Invoice::query()->create([
        'invoice_number' => 'P3-INV-1', 'branch_id' => $branchA->id, 'student_financial_account_id' => $account->id,
        'student_id' => $student->id, 'academic_year_id' => $year->id, 'issue_date' => '2026-09-01',
        'subtotal' => '11000.00', 'total_amount' => '11000.00', 'paid_amount' => '0.00', 'outstanding_amount' => '11000.00',
        'currency_code' => 'EGP', 'status' => 'issued',
    ]);
    InvoiceItem::query()->create([
        'invoice_id' => $invoice->id, 'charge_id' => $charge->id, 'student_id' => $student->id,
        'description' => 'Tuition', 'quantity' => 1, 'unit_price' => '11000.00', 'line_total' => '11000.00',
    ]);

    return compact('school', 'branchA', 'branchB', 'year', 'tuitionItem', 'tripItem', 'method', 'student', 'account', 'charge', 'invoice');
}

it('enforces exact installment totals, supersedes previous plans, and links charge_id + pivot (F-2 / D7)', function (): void {
    $fx = buildPhase3Fixture();
    $actor = User::factory()->create(['status' => 'active']);
    $planSvc = app(InstallmentPlanService::class);

    // 11,000 invoice vs 12,000 stages -> REJECTED!
    expect(static fn () => $planSvc->createOrReplaceForInvoice($fx['invoice'], [
        ['amount' => '4000.00', 'due_date' => '2027-01-01'],
        ['amount' => '4000.00', 'due_date' => '2027-02-01'],
        ['amount' => '4000.00', 'due_date' => '2027-03-01'],
    ], $actor->id))->toThrow(ValidationException::class);

    // Valid 11,000 plan -> succeeds, links charge_id and installment_charges pivot.
    $plan1 = $planSvc->createOrReplaceForInvoice($fx['invoice'], [
        ['amount' => '5000.00', 'due_date' => '2027-01-01'],
        ['amount' => '6000.00', 'due_date' => '2027-02-01'],
    ], $actor->id);

    expect($plan1->installments)->toHaveCount(2);
    expect($plan1->installments->first()->charge_id)->toBe($fx['charge']->id);
    expect(DB::table('installment_charges')->where('charge_id', $fx['charge']->id)->count())->toBe(2);

    // After 2,000 is paid (9,000 remaining), replacing the plan supersedes plan1 and covers ONLY 9,000.
    $fx['invoice']->update(['paid_amount' => '2000.00', 'outstanding_amount' => '9000.00']);
    $fx['charge']->update(['paid_amount' => '2000.00', 'remaining_amount' => '9000.00', 'status' => ChargeStatus::PartiallyPaid]);

    $plan2 = $planSvc->createOrReplaceForInvoice($fx['invoice']->fresh(), [
        ['amount' => '3000.00', 'due_date' => '2027-01-01'],
        ['amount' => '3000.00', 'due_date' => '2027-02-01'],
        ['amount' => '3000.00', 'due_date' => '2027-03-01'],
    ], $actor->id);

    expect($plan1->fresh()->status)->toBe('superseded');
    expect($plan2->status)->toBe('active');
    expect((string) $plan2->total_planned_amount)->toBe('9000.00');
    expect(InstallmentPlan::query()->where('invoice_id', $fx['invoice']->id)->where('status', 'active')->count())->toBe(1);
});

it('enforces F-3 Discounted status (never Paid) and F-5 Discount approval workflow (D3)', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    $fx = buildPhase3Fixture();

    $accountant = User::factory()->create(['status' => 'active']);
    $accountant->assignRole('Accountant');
    $financeManager = User::factory()->create(['status' => 'active']);
    $financeManager->assignRole('Finance Manager');

    // F-5: Accountant without finance.discounts.approve creates Pending discount; charge unchanged until approved.
    $discountSvc = app(DiscountService::class);
    $req = $discountSvc->requestCustomDiscount(
        $fx['charge'],
        'Full Scholarship',
        'منحة كاملة',
        'fixed',
        '11000.00',
        '100% scholarship',
        $accountant
    );

    expect($req->status)->toBe(DiscountStatus::Pending);
    expect((string) $fx['charge']->fresh()->remaining_amount)->toBe('11000.00');

    // Finance Manager approves -> charge remaining becomes 0.00 and status becomes Discounted, NEVER Paid!
    $approved = $discountSvc->approve($req, $financeManager);
    expect($approved->status)->toBe(DiscountStatus::Approved);
    expect((string) $fx['charge']->fresh()->remaining_amount)->toBe('0.00');
    expect($fx['charge']->fresh()->status)->toBe(ChargeStatus::Discounted);

    // F-3: Quick tuition discount rejects when only a non-tuition (trip) charge exists.
    $tripCharge = Charge::query()->create([
        'student_financial_account_id' => $fx['account']->id, 'student_id' => $fx['student']->id, 'academic_year_id' => $fx['year']->id,
        'branch_id' => $fx['branchA']->id, 'billable_item_id' => $fx['tripItem']->id, 'charge_number' => 'P3-CHG-TRP',
        'source_type' => 'p3_test', 'source_id' => 2, 'description_en_snapshot' => 'Trip', 'description_ar_snapshot' => 'رحلة',
        'quantity' => 1, 'unit_amount' => '500.00', 'original_amount' => '500.00', 'final_amount' => '500.00',
        'paid_amount' => '0.00', 'remaining_amount' => '500.00', 'currency_code' => 'EGP', 'status' => ChargeStatus::Open,
    ]);

    expect(static fn () => app(ThreePillarFinanceService::class)->applyQuickTuitionDiscount($fx['student'], [
        'discount_type' => 'fixed',
        'value' => '100.00',
        'academic_year_id' => $fx['year']->id,
    ], $financeManager->id))->toThrow(ValidationException::class);

    expect((string) $tripCharge->fresh()->remaining_amount)->toBe('500.00');
});

it('records manual refunds only (F-10), reverses allocations (D6), prevents over-refund, and computes net paid (F-9)', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    $fx = buildPhase3Fixture();

    $accountant = User::factory()->create(['status' => 'active']);
    $accountant->assignRole('Accountant');
    $financeManager = User::factory()->create(['status' => 'active']);
    $financeManager->assignRole('Finance Manager');

    $payment = PaymentTransaction::query()->create([
        'reference' => 'PAY-P3-5000',
        'branch_id' => $fx['branchA']->id,
        'student_financial_account_id' => $fx['account']->id,
        'payment_method_id' => $fx['method']->id,
        'gateway_code' => 'cash_desk',
        'amount' => '5000.00',
        'allocated_amount' => '0.00',
        'refunded_amount' => '0.00',
        'currency_code' => 'EGP',
        'status' => PaymentStatus::Succeeded,
        'confirmed_at' => now(),
    ]);

    // Allocate 5,000 to the tuition charge & invoice.
    app(PaymentLedgerService::class)->allocatePayment($payment, [
        ['charge_id' => $fx['charge']->id, 'invoice_id' => $fx['invoice']->id, 'amount' => '5000.00'],
    ], $financeManager->id);

    $refundSvc = app(ManualRefundService::class);

    // 1. Lookup by transaction reference verifies payment and refundable balance.
    $lookup = $refundSvc->lookupByReference('PAY-P3-5000');
    expect($lookup['remaining_refundable'])->toBe('5000.00');

    // 2. Finance Manager records & confirms a 2,000 manual InstaPay refund (idempotent).
    $r1 = $refundSvc->recordManualRefund($payment, [
        'amount' => '2000.00',
        'refund_method' => 'instapay',
        'reason_code' => 'overpayment',
        'reason' => 'Parent paid extra via InstaPay',
        'external_reference' => 'IPN-2026-8899',
        'idempotency_key' => 'rfd-key-001',
    ], $financeManager);

    $r1Replay = $refundSvc->recordManualRefund($payment, [
        'amount' => '2000.00',
        'refund_method' => 'instapay',
        'reason_code' => 'overpayment',
        'reason' => 'Parent paid extra via InstaPay',
        'external_reference' => 'IPN-2026-8899',
        'idempotency_key' => 'rfd-key-001',
    ], $financeManager);

    expect($r1Replay->id)->toBe($r1->id);
    expect($r1->status)->toBe(RefundStatus::Completed);
    expect((string) $payment->fresh()->refunded_amount)->toBe('2000.00');
    expect((string) $payment->fresh()->allocated_amount)->toBe('3000.00');
    expect((string) $fx['charge']->fresh()->paid_amount)->toBe('3000.00');
    expect(PaymentAllocation::query()->where('entry_type', 'reversal')->count())->toBe(1);

    // F-9: Net Paid = 5,000 - 2,000 = 3,000.
    $totals = app(AccountTotalsService::class)->paymentTotalsByCurrency($fx['account']);
    expect($totals['EGP']['gross_paid'])->toBe('5000.00');
    expect($totals['EGP']['refunded'])->toBe('2000.00');
    expect($totals['EGP']['net_paid'])->toBe('3000.00');

    // 3. Second refund of 3,500 is REJECTED (only 3,000 refundable).
    expect(static fn () => $refundSvc->recordManualRefund($payment->fresh(), [
        'amount' => '3500.00',
        'refund_method' => 'cash',
        'reason_code' => 'approved_other',
        'reason' => 'Too large',
    ], $financeManager))->toThrow(ValidationException::class);

    // 4. Accountant requesting a 1,000 manual refund stays Requested awaiting approval (no balances changed yet).
    $pending = $refundSvc->recordManualRefund($payment->fresh(), [
        'amount' => '1000.00',
        'refund_method' => 'cash',
        'reason_code' => 'paid_by_mistake',
        'reason' => 'Needs manager approval',
    ], $accountant);
    expect($pending->status)->toBe(RefundStatus::Requested);
    expect((string) $payment->fresh()->refunded_amount)->toBe('2000.00');

    // 5. Static guard: NO automatic gateway refund API calls exist in ManualRefundService or PaymentLedgerService.
    expect((string) file_get_contents(app_path('Modules/Finance/Core/ManualRefundService.php')))->not->toContain('->refund(');
    expect((string) file_get_contents(app_path('Modules/Finance/Services/PaymentLedgerService.php')))->not->toContain('->refund(');
});

it('tracks all payment attempts (F-11), enforces reconciliation evidence & dual approval (F-12), and shows branch transfer breakdown (F-13)', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    $fx = buildPhase3Fixture();

    $accountant = User::factory()->create(['status' => 'active']);
    $accountant->assignRole('Accountant');
    $financeManager = User::factory()->create(['status' => 'active']);
    $financeManager->assignRole('Finance Manager');

    $gw = PaymentGateway::query()->create([
        'code' => 'paymob_p3', 'name_en' => 'Paymob', 'name_ar' => 'بايموب', 'provider_type' => 'online', 'is_active' => true,
    ]);
    $tx = PaymentTransaction::query()->create([
        'reference' => 'PAY-RECON-7000', 'branch_id' => $fx['branchA']->id, 'student_financial_account_id' => $fx['account']->id,
        'payment_method_id' => $fx['method']->id, 'gateway_code' => 'paymob_p3', 'amount' => '7000.00',
        'allocated_amount' => '0.00', 'refunded_amount' => '0.00', 'currency_code' => 'EGP', 'status' => PaymentStatus::Pending,
    ]);

    $attempt = PaymentAttempt::query()->create([
        'attempt_reference' => 'ATT-P3-1', 'idempotency_key' => 'att-key-p3-1',
        'payment_transaction_id' => $tx->id, 'payment_gateway_id' => $gw->id,
        'attempt_number' => 1, 'gateway_code' => 'paymob_p3', 'status' => PaymentAttemptStatus::Initiated,
        'initiated_at' => now()->subHours(2),
    ]);
    DB::table('payment_attempts')->where('id', $attempt->id)->update(['created_at' => now()->subHours(2)]);

    // F-11: Stale attempt past TTL becomes `unknown` (NEVER `failed`) and logs history.
    $marked = app(PaymentAttemptTrackingService::class)->markStaleAttemptsUnknown(30);
    expect($marked)->toBe(1);
    expect($attempt->fresh()->status)->toBe(PaymentAttemptStatus::Unknown);
    expect(DB::table('payment_attempt_status_changes')->where('payment_attempt_id', $attempt->id)->count())->toBe(1);

    // F-12: Confirming without provider reference/evidence is rejected (422).
    $reconSvc = app(PaymentReconciliationService::class);
    expect(static fn () => $reconSvc->submit($attempt->fresh(), $accountant, [
        'method' => 'manual_evidence',
        'result' => 'confirmed_paid',
    ]))->toThrow(ValidationException::class);

    // Above dual-approval threshold (7,000 > 5,000) -> stays pending_approval until second approver confirms!
    $submission = $reconSvc->submit($attempt->fresh(), $accountant, [
        'method' => 'gateway_api',
        'result' => 'confirmed_paid',
        'provider_reference' => 'PM-SETTLE-7000',
        'notes' => 'Verified via gateway transaction API',
    ]);
    expect($submission['status'])->toBe('pending_approval');
    expect($tx->fresh()->status)->toBe(PaymentStatus::Pending);

    // Same actor cannot self-approve above threshold.
    expect(static fn () => $reconSvc->approvePending($submission['reconciliation_id'], $accountant))
        ->toThrow(ValidationException::class);

    // Second approver (Finance Manager) confirms -> transaction becomes Succeeded & allocated!
    $reconSvc->approvePending($submission['reconciliation_id'], $financeManager);
    expect($tx->fresh()->status)->toBe(PaymentStatus::Succeeded);
    expect((string) $fx['charge']->fresh()->paid_amount)->toBe('7000.00');

    // F-13 (Decision D8): Student transfers to Branch B; historical Branch A remaining balance is flagged as previous branch.
    $fx['account']->update(['branch_id' => $fx['branchB']->id]);
    $breakdown = app(AccountTotalsService::class)->branchOutstandingBreakdown($fx['account']->fresh());
    expect($breakdown)->toHaveCount(1);
    expect($breakdown[0]['branch_id'])->toBe($fx['branchA']->id);
    expect($breakdown[0]['is_previous_branch'])->toBeTrue();
    expect($breakdown[0]['outstanding'])->toBe('4000.00');
});
