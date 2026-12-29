<?php

declare(strict_types=1);

use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\InstallmentStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Exceptions\AllocationMismatchException;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\InstallmentPlan;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\InvoiceItem;
use App\Modules\Finance\Models\PaymentAllocation;
use App\Modules\Finance\Models\PaymentMethod;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\PaymentLedgerService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Student;

/**
 * Helper to scaffold two students (Ahmed & Mohamed) with accounts, charges, invoices, installments, and a payment.
 *
 * @return array<string, mixed>
 */
function buildAllocationFixture(): array
{
    $school = SchoolProfile::query()->create(['name_en' => 'Alloc School', 'name_ar' => 'مدرسة التخصيص', 'code' => 'ALC-SCH']);
    $branch = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Main', 'name_ar' => 'الرئيسي', 'code' => 'ALC-BR', 'is_default' => true]);
    $year = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '٢٠٢٦-٢٠٢٧', 'code' => 'ALC-AY', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true]);
    $cat = BillableCategory::query()->create(['code' => 'ALC-TUI', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
    $item = BillableItem::query()->create(['billable_category_id' => $cat->id, 'code' => 'ALC-TUI-1', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
    $method = PaymentMethod::query()->create(['code' => 'CASH', 'name_en' => 'Cash', 'name_ar' => 'نقدي']);

    $ahmed = Student::query()->create(['student_number' => 'ALC-AHM', 'first_name' => 'Ahmed', 'last_name' => 'One', 'first_name_en' => 'Ahmed', 'last_name_en' => 'One', 'first_name_ar' => 'أحمد', 'last_name_ar' => 'واحد']);
    $mohamed = Student::query()->create(['student_number' => 'ALC-MOH', 'first_name' => 'Mohamed', 'last_name' => 'Two', 'first_name_en' => 'Mohamed', 'last_name_en' => 'Two', 'first_name_ar' => 'محمد', 'last_name_ar' => 'اثنين']);

    $ahmedAccount = StudentFinancialAccount::query()->create([
        'student_id' => $ahmed->id, 'branch_id' => $branch->id, 'account_number' => 'ACC-ALC-1', 'currency_code' => 'EGP',
        'balance' => '5000.00', 'total_charged' => '5000.00', 'total_paid' => '0.00',
    ]);
    $mohamedAccount = StudentFinancialAccount::query()->create([
        'student_id' => $mohamed->id, 'branch_id' => $branch->id, 'account_number' => 'ACC-ALC-2', 'currency_code' => 'EGP',
        'balance' => '5000.00', 'total_charged' => '5000.00', 'total_paid' => '0.00',
    ]);

    $ahmedCharge = Charge::query()->create([
        'student_financial_account_id' => $ahmedAccount->id, 'student_id' => $ahmed->id, 'academic_year_id' => $year->id,
        'branch_id' => $branch->id, 'billable_item_id' => $item->id, 'charge_number' => 'CHG-ALC-1',
        'source_type' => 'manual', 'source_id' => 101, 'description_en_snapshot' => 'Tuition', 'description_ar_snapshot' => 'مصروفات',
        'quantity' => 1, 'unit_amount' => '5000.00', 'original_amount' => '5000.00', 'final_amount' => '5000.00',
        'paid_amount' => '0.00', 'remaining_amount' => '5000.00', 'currency_code' => 'EGP', 'status' => ChargeStatus::Open,
    ]);

    $ahmedUsdCharge = Charge::query()->create([
        'student_financial_account_id' => $ahmedAccount->id, 'student_id' => $ahmed->id, 'academic_year_id' => $year->id,
        'branch_id' => $branch->id, 'billable_item_id' => $item->id, 'charge_number' => 'CHG-ALC-USD',
        'source_type' => 'manual', 'source_id' => 102, 'description_en_snapshot' => 'USD Fee', 'description_ar_snapshot' => 'رسوم دولار',
        'quantity' => 1, 'unit_amount' => '1000.00', 'original_amount' => '1000.00', 'final_amount' => '1000.00',
        'paid_amount' => '0.00', 'remaining_amount' => '1000.00', 'currency_code' => 'USD', 'status' => ChargeStatus::Open,
    ]);

    $mohamedCharge = Charge::query()->create([
        'student_financial_account_id' => $mohamedAccount->id, 'student_id' => $mohamed->id, 'academic_year_id' => $year->id,
        'branch_id' => $branch->id, 'billable_item_id' => $item->id, 'charge_number' => 'CHG-ALC-2',
        'source_type' => 'manual', 'source_id' => 103, 'description_en_snapshot' => 'Tuition', 'description_ar_snapshot' => 'مصروفات',
        'quantity' => 1, 'unit_amount' => '5000.00', 'original_amount' => '5000.00', 'final_amount' => '5000.00',
        'paid_amount' => '0.00', 'remaining_amount' => '5000.00', 'currency_code' => 'EGP', 'status' => ChargeStatus::Open,
    ]);

    $ahmedInvoice = Invoice::query()->create([
        'invoice_number' => 'INV-ALC-1', 'branch_id' => $branch->id, 'student_financial_account_id' => $ahmedAccount->id,
        'student_id' => $ahmed->id, 'academic_year_id' => $year->id, 'issue_date' => '2026-09-01',
        'subtotal' => '5000.00', 'total_amount' => '5000.00', 'paid_amount' => '0.00', 'outstanding_amount' => '5000.00',
        'currency_code' => 'EGP', 'status' => 'issued',
    ]);
    InvoiceItem::query()->create([
        'invoice_id' => $ahmedInvoice->id, 'charge_id' => $ahmedCharge->id, 'student_id' => $ahmed->id,
        'description' => 'Tuition', 'quantity' => 1, 'unit_price' => '5000.00', 'line_total' => '5000.00',
    ]);

    $mohamedInvoice = Invoice::query()->create([
        'invoice_number' => 'INV-ALC-2', 'branch_id' => $branch->id, 'student_financial_account_id' => $mohamedAccount->id,
        'student_id' => $mohamed->id, 'academic_year_id' => $year->id, 'issue_date' => '2026-09-01',
        'subtotal' => '5000.00', 'total_amount' => '5000.00', 'paid_amount' => '0.00', 'outstanding_amount' => '5000.00',
        'currency_code' => 'EGP', 'status' => 'issued',
    ]);
    InvoiceItem::query()->create([
        'invoice_id' => $mohamedInvoice->id, 'charge_id' => $mohamedCharge->id, 'student_id' => $mohamed->id,
        'description' => 'Tuition', 'quantity' => 1, 'unit_price' => '5000.00', 'line_total' => '5000.00',
    ]);

    $ahmedPlan = InstallmentPlan::query()->create([
        'student_financial_account_id' => $ahmedAccount->id, 'invoice_id' => $ahmedInvoice->id, 'academic_year_id' => $year->id,
        'plan_number' => 'PLN-ALC-1', 'name_en' => 'Ahmed Plan', 'name_ar' => 'خطة أحمد',
        'installment_count' => 2, 'total_planned_amount' => '5000.00', 'status' => 'active',
    ]);
    $ahmedInstallment = Installment::query()->create([
        'installment_plan_id' => $ahmedPlan->id, 'charge_id' => $ahmedCharge->id, 'sequence_number' => 1,
        'due_date' => '2027-01-01', 'amount_due' => '1000.00', 'paid_amount' => '0.00', 'remaining_amount' => '1000.00',
        'status' => InstallmentStatus::Upcoming,
    ]);

    $mohamedPlan = InstallmentPlan::query()->create([
        'student_financial_account_id' => $mohamedAccount->id, 'invoice_id' => $mohamedInvoice->id, 'academic_year_id' => $year->id,
        'plan_number' => 'PLN-ALC-2', 'name_en' => 'Mohamed Plan', 'name_ar' => 'خطة محمد',
        'installment_count' => 2, 'total_planned_amount' => '5000.00', 'status' => 'active',
    ]);
    $mohamedInstallment = Installment::query()->create([
        'installment_plan_id' => $mohamedPlan->id, 'charge_id' => $mohamedCharge->id, 'sequence_number' => 1,
        'due_date' => '2027-01-01', 'amount_due' => '1000.00', 'paid_amount' => '0.00', 'remaining_amount' => '1000.00',
        'status' => InstallmentStatus::Upcoming,
    ]);

    $ahmedPayment = PaymentTransaction::query()->create([
        'reference' => 'PAY-ALC-1', 'branch_id' => $branch->id, 'student_financial_account_id' => $ahmedAccount->id,
        'payment_method_id' => $method->id, 'gateway_code' => 'cash_desk', 'amount' => '3000.00',
        'allocated_amount' => '0.00', 'refunded_amount' => '0.00', 'currency_code' => 'EGP',
        'status' => PaymentStatus::Succeeded, 'confirmed_at' => now(),
    ]);

    return compact(
        'ahmedAccount', 'mohamedAccount', 'ahmedCharge', 'ahmedUsdCharge', 'mohamedCharge',
        'ahmedInvoice', 'mohamedInvoice', 'ahmedInstallment', 'mohamedInstallment', 'ahmedPayment'
    );
}

it('rejects allocating a payment to another student charge with zero rows mutated', function (): void {
    $fx = buildAllocationFixture();
    $ledger = app(PaymentLedgerService::class);

    expect(static fn () => $ledger->allocatePayment($fx['ahmedPayment'], [
        ['charge_id' => $fx['mohamedCharge']->id, 'amount' => '500.00'],
    ]))->toThrow(AllocationMismatchException::class);

    expect(PaymentAllocation::query()->count())->toBe(0);
    expect((string) $fx['ahmedPayment']->fresh()->allocated_amount)->toBe('0.00');
    expect((string) $fx['mohamedCharge']->fresh()->paid_amount)->toBe('0.00');
});

it('rejects allocating a payment with a foreign invoice_id and leaves zero rows mutated', function (): void {
    $fx = buildAllocationFixture();
    $ledger = app(PaymentLedgerService::class);

    expect(static fn () => $ledger->allocatePayment($fx['ahmedPayment'], [
        ['charge_id' => $fx['ahmedCharge']->id, 'invoice_id' => $fx['mohamedInvoice']->id, 'amount' => '500.00'],
    ]))->toThrow(AllocationMismatchException::class);

    expect(PaymentAllocation::query()->count())->toBe(0);
    expect((string) $fx['ahmedPayment']->fresh()->allocated_amount)->toBe('0.00');
});

it('rejects allocating a payment with a foreign installment_id and leaves zero rows mutated', function (): void {
    $fx = buildAllocationFixture();
    $ledger = app(PaymentLedgerService::class);

    expect(static fn () => $ledger->allocatePayment($fx['ahmedPayment'], [
        [
            'charge_id' => $fx['ahmedCharge']->id,
            'invoice_id' => $fx['ahmedInvoice']->id,
            'installment_id' => $fx['mohamedInstallment']->id,
            'amount' => '500.00',
        ],
    ]))->toThrow(AllocationMismatchException::class);

    expect(PaymentAllocation::query()->count())->toBe(0);
    expect((string) $fx['mohamedInstallment']->fresh()->paid_amount)->toBe('0.00');
});

it('rejects currency mismatch between payment and charge', function (): void {
    $fx = buildAllocationFixture();
    $ledger = app(PaymentLedgerService::class);

    expect(static fn () => $ledger->allocatePayment($fx['ahmedPayment'], [
        ['charge_id' => $fx['ahmedUsdCharge']->id, 'amount' => '500.00'],
    ]))->toThrow(AllocationMismatchException::class);

    expect(PaymentAllocation::query()->count())->toBe(0);
});

it('rejects over-allocating an installment beyond its remaining amount', function (): void {
    $fx = buildAllocationFixture();
    $ledger = app(PaymentLedgerService::class);

    // Installment remaining is 1000.00; attempting to allocate 1500.00 must fail atomically.
    expect(static fn () => $ledger->allocatePayment($fx['ahmedPayment'], [
        [
            'charge_id' => $fx['ahmedCharge']->id,
            'invoice_id' => $fx['ahmedInvoice']->id,
            'installment_id' => $fx['ahmedInstallment']->id,
            'amount' => '1500.00',
        ],
    ]))->toThrow(AllocationMismatchException::class);

    expect(PaymentAllocation::query()->count())->toBe(0);
    expect((string) $fx['ahmedInstallment']->fresh()->paid_amount)->toBe('0.00');
    expect((string) $fx['ahmedPayment']->fresh()->allocated_amount)->toBe('0.00');
});

it('succeeds when payment, charge, invoice, installment, account, and currency all match', function (): void {
    $fx = buildAllocationFixture();
    $ledger = app(PaymentLedgerService::class);

    $created = $ledger->allocatePayment($fx['ahmedPayment'], [
        [
            'charge_id' => $fx['ahmedCharge']->id,
            'invoice_id' => $fx['ahmedInvoice']->id,
            'installment_id' => $fx['ahmedInstallment']->id,
            'amount' => '1000.00',
        ],
    ]);

    expect($created)->toHaveCount(1);
    expect((string) $fx['ahmedPayment']->fresh()->allocated_amount)->toBe('1000.00');
    expect((string) $fx['ahmedCharge']->fresh()->paid_amount)->toBe('1000.00');
    expect($fx['ahmedInstallment']->fresh()->status)->toBe(InstallmentStatus::Paid);
});
