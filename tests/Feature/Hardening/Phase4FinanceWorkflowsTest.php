<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Enums\RefundStatus;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\InstallmentPlan;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\InvoiceItem;
use App\Modules\Finance\Models\PaymentMethod;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Student;
use Database\Seeders\RolesAndPermissionsSeeder;

/**
 * Phase 4 (FU-1..FU-5): End-to-end Finance Workflow UI & Controller verification.
 */
it('executes FU-1 Installment Wizard, FU-2 Record Payment, FU-3 Allocation Desk, FU-4 Manual Refund Lookup & Confirm, and FU-5 Reconciliation Desk', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $school = SchoolProfile::query()->create(['name_en' => 'P4 School', 'name_ar' => 'مدرسة', 'code' => 'P4-SCH']);
    SchoolModuleSetting::query()->updateOrCreate(
        ['school_profile_id' => $school->id, 'module_key' => 'finance'],
        ['is_enabled' => true]
    );
    $branch = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'P4-BR', 'is_default' => true]);
    $year = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '٢٠٢٦', 'code' => 'P4-AY', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true]);
    $cat = BillableCategory::query()->create(['code' => 'P4-TUI', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
    $item = BillableItem::query()->create(['billable_category_id' => $cat->id, 'code' => 'P4-TUI-1', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
    $method = PaymentMethod::query()->create(['code' => 'CASH', 'name_en' => 'Cash', 'name_ar' => 'نقدي']);

    $student = Student::query()->create(['student_number' => 'P4-STU-1', 'first_name' => 'Ahmed', 'last_name' => 'Mohamed', 'first_name_en' => 'Ahmed', 'last_name_en' => 'Mohamed', 'first_name_ar' => 'أحمد', 'last_name_ar' => 'محمد']);
    $account = StudentFinancialAccount::query()->create([
        'student_id' => $student->id, 'branch_id' => $branch->id, 'account_number' => 'P4-ACC-1', 'currency_code' => 'EGP',
        'balance' => '9000.00', 'total_charged' => '11000.00', 'total_paid' => '2000.00',
    ]);
    $charge = Charge::query()->create([
        'student_financial_account_id' => $account->id, 'student_id' => $student->id, 'academic_year_id' => $year->id,
        'branch_id' => $branch->id, 'billable_item_id' => $item->id, 'charge_number' => 'P4-CHG-1',
        'source_type' => 'p4_test', 'source_id' => 1, 'description_en_snapshot' => 'Tuition', 'description_ar_snapshot' => 'مصروفات',
        'quantity' => 1, 'unit_amount' => '11000.00', 'original_amount' => '11000.00', 'final_amount' => '11000.00',
        'paid_amount' => '2000.00', 'remaining_amount' => '9000.00', 'currency_code' => 'EGP', 'status' => ChargeStatus::PartiallyPaid,
    ]);
    $invoice = Invoice::query()->create([
        'invoice_number' => 'INV-2026-001', 'branch_id' => $branch->id, 'student_financial_account_id' => $account->id,
        'student_id' => $student->id, 'academic_year_id' => $year->id, 'issue_date' => '2026-09-01',
        'subtotal' => '11000.00', 'total_amount' => '11000.00', 'paid_amount' => '2000.00', 'outstanding_amount' => '9000.00',
        'currency_code' => 'EGP', 'status' => 'partially_paid',
    ]);
    InvoiceItem::query()->create([
        'invoice_id' => $invoice->id, 'charge_id' => $charge->id, 'student_id' => $student->id,
        'description' => 'Tuition', 'quantity' => 1, 'unit_price' => '11000.00', 'line_total' => '11000.00',
    ]);

    $financeManager = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $financeManager->assignRole('Finance Manager');

    // FU-1: Wizard GET + Create 3 x 3,000 = 9,000 plan end to end.
    $this->actingAs($financeManager)
        ->get(route('finance.workflows.installments.index', ['student_id' => $student->id]))
        ->assertOk();

    $this->actingAs($financeManager)
        ->post(route('finance.workflows.installments.store'), [
            'invoice_id' => $invoice->id,
            'stages' => [
                ['amount' => '3000.00', 'due_date' => '2027-01-01'],
                ['amount' => '3000.00', 'due_date' => '2027-02-01'],
                ['amount' => '3000.00', 'due_date' => '2027-03-01'],
            ],
        ])
        ->assertRedirect();

    expect(InstallmentPlan::query()->where('invoice_id', $invoice->id)->where('status', 'active')->count())->toBe(1);

    // FU-2: Record Payment page + POST with idempotency key generates 1 payment & receipt flash.
    $this->actingAs($financeManager)
        ->get(route('finance.workflows.record-payment.index', ['student_id' => $student->id]))
        ->assertOk();

    $this->actingAs($financeManager)
        ->post(route('finance.workflows.record-payment.store'), [
            'student_id' => $student->id,
            'charge_id' => $charge->id,
            'invoice_id' => $invoice->id,
            'payment_method_id' => $method->id,
            'amount' => '3000.00',
            'idempotency_key' => 'fu2-pay-key-001',
        ])
        ->assertRedirect()
        ->assertSessionHas('last_receipt');

    $tx = PaymentTransaction::query()->where('idempotency_key', 'fu2-pay-key-001')->firstOrFail();
    expect((string) $tx->allocated_amount)->toBe('3000.00');

    // FU-3: Allocation Desk renders cleanly.
    $this->actingAs($financeManager)
        ->get(route('finance.workflows.allocations.index', ['allocation_status' => 'fully_allocated']))
        ->assertOk();

    // FU-4: Manual Refund Lookup by Reference + Confirm OK (NO gateway refund).
    $this->actingAs($financeManager)
        ->get(route('finance.workflows.refunds.index'))
        ->assertOk();

    $this->actingAs($financeManager)
        ->getJson(route('finance.workflows.refunds.lookup', ['reference' => $tx->reference]))
        ->assertOk()
        ->assertJsonPath('transaction.remaining_refundable', '3000.00');

    $this->actingAs($financeManager)
        ->post(route('finance.workflows.refunds.store'), [
            'transaction_reference' => $tx->reference,
            'amount' => '1000.00',
            'refund_method' => 'instapay',
            'reason_code' => 'overpayment',
            'reason' => 'Returned via InstaPay manually',
            'refund_date' => '2026-12-28',
            'external_reference' => 'IPN-9988',
            'idempotency_key' => 'fu4-rfd-001',
        ])
        ->assertRedirect();

    $refund = Refund::query()->where('payment_transaction_id', $tx->id)->firstOrFail();
    expect($refund->status)->toBe(RefundStatus::Completed);
    expect($refund->refund_method)->toBe('instapay');
    expect($tx->fresh()->status)->toBe(PaymentStatus::PartiallyRefunded);

    // FU-5: Reconciliation Desk renders cleanly.
    $this->actingAs($financeManager)
        ->get(route('finance.workflows.reconciliation.index'))
        ->assertOk();
});
