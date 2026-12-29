<?php

declare(strict_types=1);

namespace App\Modules\Finance\Core;

use App\Modules\Finance\Enums\InstallmentStatus;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\InstallmentPlan;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\InvoiceItem;
use App\Modules\Finance\Support\MoneyMath;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * F-2 (Decision D7): Single authoritative installment plan service.
 *
 * Guarantees:
 * - Sum of stages equals invoice.outstanding_amount EXACTLY (MoneyMath).
 * - Every stage amount is strictly positive and due dates are strictly ascending.
 * - Supersedes previous active plan(s) on the invoice while preserving paid/partially-paid
 *   installments as history; the new plan covers ONLY the current remaining balance.
 * - Populates charge_id and installment_charges pivot rows so payment allocation updates
 *   installment statuses reliably.
 */
final class InstallmentPlanService
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
    ) {}

    /**
     * @param  list<array{amount: string|int|float, due_date: string}>  $stages
     */
    public function createOrReplaceForInvoice(
        Invoice $invoice,
        array $stages,
        int $actorId,
        ?int $gatewayId = null,
        string $allowedMethods = 'both',
        ?string $nameEn = null,
        ?string $nameAr = null,
    ): InstallmentPlan {
        if ($stages === []) {
            throw ValidationException::withMessages([
                'stages' => __('At least one installment stage is required.'),
            ]);
        }

        return DB::transaction(function () use ($invoice, $stages, $actorId, $gatewayId, $allowedMethods, $nameEn, $nameAr): InstallmentPlan {
            /** @var Invoice $lockedInvoice */
            $lockedInvoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            $targetDebt = MoneyMath::normalize((string) $lockedInvoice->outstanding_amount);
            if (! MoneyMath::isPositive($targetDebt)) {
                throw ValidationException::withMessages([
                    'invoice_id' => __('Cannot create an installment plan for an invoice with zero remaining balance.'),
                ]);
            }

            $totalStages = '0.00';
            $previousDate = null;
            $normalizedStages = [];

            foreach ($stages as $index => $stage) {
                $amt = MoneyMath::normalize((string) $stage['amount']);
                if (! MoneyMath::isPositive($amt)) {
                    throw ValidationException::withMessages([
                        "stages.{$index}.amount" => __('Every installment amount must be greater than zero.'),
                    ]);
                }

                $dueDate = trim((string) $stage['due_date']);
                if ($previousDate !== null && strcmp($dueDate, $previousDate) <= 0) {
                    throw ValidationException::withMessages([
                        "stages.{$index}.due_date" => __('Installment due dates must be in strictly ascending order.'),
                    ]);
                }
                $previousDate = $dueDate;
                $totalStages = MoneyMath::add($totalStages, $amt);
                $normalizedStages[] = ['amount' => $amt, 'due_date' => $dueDate];
            }

            if (MoneyMath::cmp($totalStages, $targetDebt) !== 0) {
                throw ValidationException::withMessages([
                    'stages' => __(
                        'Installment total (:total) must equal the invoice remaining balance (:due) exactly.',
                        ['total' => $totalStages, 'due' => $targetDebt]
                    ),
                ]);
            }

            // Decision D7: Supersede previous active plan(s); paid installments stay preserved in history.
            InstallmentPlan::query()
                ->where('invoice_id', $lockedInvoice->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->update([
                    'status' => 'superseded',
                    'updated_by' => $actorId,
                ]);

            $invoiceItems = InvoiceItem::query()
                ->with('charge')
                ->where('invoice_id', $lockedInvoice->id)
                ->whereNotNull('charge_id')
                ->orderBy('id')
                ->get();

            $chargeIds = $invoiceItems->pluck('charge_id')->filter()->unique()->values()->all();
            $singleChargeId = count($chargeIds) === 1 ? (int) $chargeIds[0] : null;

            // Track remaining balance per charge to populate installment_charges pivot cleanly.
            /** @var array<int, string> $chargeRemaining */
            $chargeRemaining = [];
            foreach ($invoiceItems as $item) {
                if ($item->charge !== null && MoneyMath::isPositive((string) $item->charge->remaining_amount)) {
                    $chargeRemaining[(int) $item->charge_id] = MoneyMath::normalize((string) $item->charge->remaining_amount);
                }
            }

            $plan = InstallmentPlan::query()->create([
                'student_financial_account_id' => $lockedInvoice->student_financial_account_id,
                'invoice_id' => $lockedInvoice->id,
                'academic_year_id' => $lockedInvoice->academic_year_id,
                'plan_number' => $this->numbers->next('PLN'),
                'name_en' => $nameEn ?? ('Installment Plan — '.$lockedInvoice->invoice_number),
                'name_ar' => $nameAr ?? ('خطة أقساط — '.$lockedInvoice->invoice_number),
                'schedule_type' => 'custom',
                'allocation_policy' => 'oldest_first',
                'installment_count' => count($normalizedStages),
                'total_planned_amount' => $totalStages,
                'status' => 'active',
                'payment_gateway_id' => $gatewayId,
                'allowed_online_methods' => $allowedMethods,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            foreach ($normalizedStages as $idx => $st) {
                $installment = Installment::query()->create([
                    'installment_plan_id' => $plan->id,
                    'charge_id' => $singleChargeId,
                    'sequence_number' => $idx + 1,
                    'due_date' => $st['due_date'],
                    'amount_due' => $st['amount'],
                    'paid_amount' => '0.00',
                    'remaining_amount' => $st['amount'],
                    'status' => InstallmentStatus::Upcoming,
                ]);

                // Link installment to underlying charge(s) via installment_charges pivot.
                $toAssign = $st['amount'];
                foreach ($chargeRemaining as $cid => $rem) {
                    if (! MoneyMath::isPositive($toAssign) || ! MoneyMath::isPositive($rem)) {
                        continue;
                    }
                    $portion = MoneyMath::cmp($toAssign, $rem) <= 0 ? $toAssign : $rem;
                    DB::table('installment_charges')->insert([
                        'installment_id' => $installment->id,
                        'charge_id' => $cid,
                        'amount' => $portion,
                        'created_at' => now(),
                    ]);
                    if ($installment->charge_id === null) {
                        $installment->update(['charge_id' => $cid]);
                    }
                    $chargeRemaining[$cid] = MoneyMath::sub($rem, $portion);
                    $toAssign = MoneyMath::sub($toAssign, $portion);
                }
            }

            return $plan->load('installments');
        });
    }
}
