<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Services\ReferenceDataCacheService;
use App\Modules\Finance\Models\SchoolExpense;
use App\Modules\Finance\Models\SchoolExpensePayment;
use App\Modules\Finance\Services\SchoolExpenseService;
use App\Modules\Finance\Support\FinanceBranchScope;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SchoolExpenseController extends Controller
{
    public function __construct(
        private readonly SchoolExpenseService $expenseService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, $request->filled('branch_id') ? $request->integer('branch_id') : null);
        $year = is_numeric($request->query('year')) ? (int) $request->query('year') : (int) now()->year;
        $month = is_numeric($request->query('month')) ? max(1, min(12, (int) $request->query('month'))) : (int) now()->month;
        $frequency = is_string($request->query('frequency')) ? trim($request->query('frequency')) : 'all';
        $currency = FinanceCurrency::defaultCode();

        $recurringTemplates = SchoolExpense::query()
            ->with(['creator:id,name,avatar_path', 'updater:id,name,avatar_path'])
            ->whereIn('frequency', [SchoolExpense::FREQ_MONTHLY, SchoolExpense::FREQ_ANNUAL])
            ->where('is_active', true)
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->orderBy('frequency')
            ->orderBy('due_day_of_month')
            ->orderBy('id')
            ->get();

        $periodPayments = SchoolExpensePayment::query()
            ->with(['payer:id,name,avatar_path', 'expense:id,title,category,frequency'])
            ->whereIn('school_expense_id', $recurringTemplates->pluck('id'))
            ->where('period_year', $year)
            ->whereNull('voided_at')
            ->where(static fn ($q) => $q->whereNull('period_month')->orWhere('period_month', $month))
            ->get()
            ->keyBy('school_expense_id');

        $recurringChecklist = $recurringTemplates->map(static function (SchoolExpense $exp) use ($periodPayments): array {
            /** @var SchoolExpensePayment|null $paid */
            $paid = $periodPayments->get($exp->id);

            return [
                'id' => $exp->id,
                'branch_id' => $exp->branch_id,
                'title' => $exp->title,
                'category' => $exp->category,
                'frequency' => $exp->frequency,
                'default_amount' => (string) $exp->default_amount,
                'due_day_of_month' => $exp->due_day_of_month,
                'due_month' => $exp->due_month,
                'notes' => $exp->notes,
                'is_paid' => $paid !== null,
                'payment' => $paid !== null ? [
                    'id' => $paid->id,
                    'amount_paid' => (string) $paid->amount_paid,
                    'payment_method' => $paid->payment_method,
                    'paid_at' => $paid->paid_at->toIso8601String(),
                    'reference_number' => $paid->reference_number,
                    'has_receipt' => ! empty($paid->receipt_path),
                    'receipt_url' => ! empty($paid->receipt_path) ? "/finance/expense-payments/{$paid->id}/receipt" : null,
                    'actor' => $paid->payer !== null
                        ? ['id' => $paid->payer->id, 'name' => $paid->payer->name, 'avatar_url' => $paid->payer->avatar_thumb_url ?? $paid->payer->avatar_url]
                        : null,
                ] : null,
                'actor' => $exp->primaryAuditActor(),
                'updated_at' => $exp->updated_at?->toIso8601String(),
            ];
        })->values()->all();

        $ledger = SchoolExpensePayment::query()
            ->with(['expense:id,title,category,frequency', 'payer:id,name,avatar_path', 'updater:id,name,avatar_path'])
            ->where('period_year', $year)
            ->when($frequency !== 'all' && $frequency !== '', static fn ($q) => $q->whereHas('expense', static fn ($eq) => $eq->where('frequency', $frequency)))
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(static fn (SchoolExpensePayment $p): array => [
                'id' => $p->id,
                'school_expense_id' => $p->school_expense_id,
                'title' => $p->expense->title ?? '—',
                'category' => $p->expense->category ?? '—',
                'frequency' => $p->expense->frequency ?? 'one_time',
                'period_year' => $p->period_year,
                'period_month' => $p->period_month,
                'amount_paid' => (string) $p->amount_paid,
                'payment_method' => $p->payment_method,
                'paid_at' => $p->paid_at->toIso8601String(),
                'reference_number' => $p->reference_number,
                'has_receipt' => ! empty($p->receipt_path),
                'receipt_url' => ! empty($p->receipt_path) ? "/finance/expense-payments/{$p->id}/receipt" : null,
                'notes' => $p->notes,
                'actor' => $p->payer !== null
                    ? ['id' => $p->payer->id, 'name' => $p->payer->name, 'avatar_url' => $p->payer->avatar_thumb_url ?? $p->payer->avatar_url]
                    : null,
            ])
            ->values()
            ->all();

        $totalMonthPaid = MoneyMath::normalize((string) SchoolExpensePayment::query()
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->whereNull('voided_at')
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->sum('amount_paid'));

        $totalYearPaid = MoneyMath::normalize((string) SchoolExpensePayment::query()
            ->where('period_year', $year)
            ->whereNull('voided_at')
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->sum('amount_paid'));

        $unpaidMonthlyCount = $this->expenseService->countUnpaidMonthlyBills($branchIds, $year, $month);

        return Inertia::render('finance/expenses', [
            'currencyCode' => $currency,
            'filters' => [
                'year' => $year,
                'month' => $month,
                'frequency' => $frequency,
            ],
            'summary' => [
                'total_month_paid' => $totalMonthPaid,
                'total_year_paid' => $totalYearPaid,
                'unpaid_monthly_count' => $unpaidMonthlyCount,
            ],
            'recurringChecklist' => $recurringChecklist,
            'ledger' => $ledger,
            'branches' => app(ReferenceDataCacheService::class)->activeBranches(),
        ]);
    }

    public function storeOneTime(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:100'],
            'amount_paid' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'in:cash,bank_transfer,card,cheque'],
            'paid_at' => ['nullable', 'date'],
            'reference_number' => ['nullable', 'string', 'max:120'],
            'receipt_photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['branch_id'] = ! empty($validated['branch_id'])
            ? (int) $validated['branch_id']
            : (int) Branch::query()->orderByDesc('is_default')->value('id');

        FinanceBranchScope::assertBranchAccess($actor, (int) $validated['branch_id']);
        $this->expenseService->recordOneTimeExpense($validated, $actor->id, $request->file('receipt_photo'));

        return back()->with('success', __('One-time operating expense recorded successfully.'));
    }

    public function storeRecurring(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:100'],
            'frequency' => ['required', 'string', 'in:monthly,annual'],
            'default_amount' => ['required', 'numeric', 'min:0'],
            'due_day_of_month' => ['nullable', 'integer', 'min:1', 'max:31'],
            'due_month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['branch_id'] = ! empty($validated['branch_id'])
            ? (int) $validated['branch_id']
            : (int) Branch::query()->orderByDesc('is_default')->value('id');

        FinanceBranchScope::assertBranchAccess($actor, (int) $validated['branch_id']);
        $this->expenseService->createRecurringExpense($validated, $actor->id);

        return back()->with('success', __('Recurring expense template created successfully.'));
    }

    public function update(Request $request, SchoolExpense $expense): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        FinanceBranchScope::assertBranchAccess($actor, $expense->branch_id);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:180'],
            'category' => ['sometimes', 'string', 'max:100'],
            'default_amount' => ['sometimes', 'numeric', 'min:0'],
            'due_day_of_month' => ['nullable', 'integer', 'min:1', 'max:31'],
            'due_month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $expense->update(array_merge($validated, ['updated_by' => $actor->id]));

        return back()->with('success', __('Operating expense updated successfully.'));
    }

    public function destroy(Request $request, SchoolExpense $expense): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        FinanceBranchScope::assertBranchAccess($actor, $expense->branch_id);

        if ($expense->payments()->whereNull('voided_at')->exists()) {
            throw ValidationException::withMessages([
                'expense' => __('Paid expenses cannot be deleted. Void the associated payment(s) instead.'),
            ]);
        }

        $expense->update(['deleted_by' => $actor->id]);
        $expense->delete();

        return back()->with('success', __('Operating expense deleted.'));
    }

    public function markPaid(Request $request, SchoolExpense $expense): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        FinanceBranchScope::assertBranchAccess($actor, $expense->branch_id);

        $validated = $request->validate([
            'period_year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'period_month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'amount_paid' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'in:cash,bank_transfer,card,cheque'],
            'paid_at' => ['nullable', 'date'],
            'reference_number' => ['nullable', 'string', 'max:120'],
            'receipt_photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->expenseService->markRecurringPaid($expense, $validated, $actor->id, $request->file('receipt_photo'));

        return back()->with('success', __('Expense marked as paid.'));
    }

    public function voidPayment(Request $request, SchoolExpensePayment $payment): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        FinanceBranchScope::assertBranchAccess($actor, $payment->branch_id);

        if ($payment->voided_at !== null) {
            throw ValidationException::withMessages([
                'payment' => __('This expense payment has already been voided.'),
            ]);
        }

        $validated = $request->validate([
            'void_reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $payment->update([
            'voided_at' => now(),
            'voided_by' => $actor->id,
            'void_reason' => trim((string) $validated['void_reason']),
            'updated_by' => $actor->id,
        ]);

        return back()->with('success', __('Expense payment voided and retained in audit history.'));
    }

    public function destroyPayment(Request $request, SchoolExpensePayment $payment): RedirectResponse
    {
        return $this->voidPayment($request, $payment);
    }

    public function showReceipt(Request $request, SchoolExpensePayment $payment): StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        FinanceBranchScope::assertBranchAccess($actor, $payment->branch_id);
        abort_if(empty($payment->receipt_path) || ! Storage::disk('local')->exists($payment->receipt_path), 404);

        return Storage::disk('local')->response($payment->receipt_path, basename($payment->receipt_path), [
            'Content-Disposition' => 'inline; filename="'.basename($payment->receipt_path).'"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
