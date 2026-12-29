<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Models\SchoolExpense;
use App\Modules\Finance\Models\SchoolExpensePayment;
use App\Modules\Finance\Support\MoneyMath;
use App\Services\OfficialPhotoValidatorService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Manages School Operating Expenses (One-Time, Monthly Recurring, Annual Recurring)
 * and exact-timestamp payment records with WebP receipt compression and actor attribution.
 */
final class SchoolExpenseService
{
    /**
     * Record a One-Time expense AND its immediate payment atomically.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordOneTimeExpense(array $data, int $actorId, ?UploadedFile $receipt = null): SchoolExpensePayment
    {
        return DB::transaction(function () use ($data, $actorId, $receipt): SchoolExpensePayment {
            $paidAt = ! empty($data['paid_at']) ? Carbon::parse((string) $data['paid_at']) : now();
            $amount = MoneyMath::normalize((string) $data['amount_paid']);

            $expense = SchoolExpense::query()->create([
                'branch_id' => (int) $data['branch_id'],
                'title' => trim((string) $data['title']),
                'category' => trim((string) $data['category']),
                'frequency' => SchoolExpense::FREQ_ONE_TIME,
                'default_amount' => $amount,
                'is_active' => true,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            $receiptPath = $receipt !== null
                ? app(OfficialPhotoValidatorService::class)->optimizeGeneralImage($receipt, 'local', 'finance/expense-receipts', 1600)
                : null;

            return SchoolExpensePayment::query()->create([
                'school_expense_id' => $expense->id,
                'branch_id' => $expense->branch_id,
                'period_year' => (int) $paidAt->year,
                'period_month' => (int) $paidAt->month,
                'amount_paid' => $amount,
                'payment_method' => (string) ($data['payment_method'] ?? 'cash'),
                'paid_at' => $paidAt,
                'paid_by' => $actorId,
                'reference_number' => $data['reference_number'] ?? null,
                'receipt_path' => $receiptPath,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
        });
    }

    /**
     * Create a recurring Monthly or Annual expense template.
     *
     * @param  array<string, mixed>  $data
     */
    public function createRecurringExpense(array $data, int $actorId): SchoolExpense
    {
        return SchoolExpense::query()->create([
            'branch_id' => (int) $data['branch_id'],
            'title' => trim((string) $data['title']),
            'category' => trim((string) $data['category']),
            'frequency' => (string) $data['frequency'],
            'default_amount' => MoneyMath::normalize((string) ($data['default_amount'] ?? '0')),
            'due_day_of_month' => isset($data['due_day_of_month']) && $data['due_day_of_month'] !== '' ? (int) $data['due_day_of_month'] : null,
            'due_month' => isset($data['due_month']) && $data['due_month'] !== '' ? (int) $data['due_month'] : null,
            'is_active' => true,
            'notes' => $data['notes'] ?? null,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);
    }

    /**
     * Mark a recurring Monthly or Annual expense as Paid for a specific period (with adjustable bill amount).
     *
     * @param  array<string, mixed>  $data
     */
    public function markRecurringPaid(
        SchoolExpense $expense,
        array $data,
        int $actorId,
        ?UploadedFile $receipt = null,
    ): SchoolExpensePayment {
        $year = (int) ($data['period_year'] ?? now()->year);
        $month = $expense->frequency === SchoolExpense::FREQ_MONTHLY
            ? (int) ($data['period_month'] ?? now()->month)
            : null;
        $paidAt = ! empty($data['paid_at']) ? Carbon::parse((string) $data['paid_at']) : now();
        $amount = MoneyMath::normalize((string) ($data['amount_paid'] ?? $expense->default_amount));

        $receiptPath = $receipt !== null
            ? app(OfficialPhotoValidatorService::class)->optimizeGeneralImage($receipt, 'local', 'finance/expense-receipts', 1600)
            : null;

        return SchoolExpensePayment::query()->create([
            'school_expense_id' => $expense->id,
            'branch_id' => $expense->branch_id,
            'period_year' => $year,
            'period_month' => $month,
            'amount_paid' => $amount,
            'payment_method' => (string) ($data['payment_method'] ?? 'cash'),
            'paid_at' => $paidAt,
            'paid_by' => $actorId,
            'reference_number' => $data['reference_number'] ?? null,
            'receipt_path' => $receiptPath,
            'notes' => $data['notes'] ?? null,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);
    }

    /**
     * Count active recurring Monthly expenses that have NOT yet been paid for the given year/month.
     *
     * @param  list<int>|null  $branchIds
     */
    public function countUnpaidMonthlyBills(?array $branchIds, int $year, int $month): int
    {
        $monthlyExpenses = SchoolExpense::query()
            ->where('frequency', SchoolExpense::FREQ_MONTHLY)
            ->where('is_active', true)
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->pluck('id');

        if ($monthlyExpenses->isEmpty()) {
            return 0;
        }

        $paidExpenseIds = SchoolExpensePayment::query()
            ->whereIn('school_expense_id', $monthlyExpenses)
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->whereNull('voided_at')
            ->pluck('school_expense_id')
            ->unique();

        return max(0, $monthlyExpenses->count() - $paidExpenseIds->count());
    }
}
