<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Adapters\FakeSandboxGatewayAdapter;
use App\Modules\Finance\Adapters\PaymentGatewayManager;
use App\Modules\Finance\Models\CashDrawerSession;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Services\PaymentLedgerService;
use App\Modules\Finance\Support\FinanceBranchScope;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class FinancePaymentController extends Controller
{
    public function __construct(
        private readonly PaymentLedgerService $ledgerService,
        private readonly PaymentGatewayManager $gateways,
    ) {}

    public function recordManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'student_financial_account_id' => ['nullable', 'integer', 'exists:student_financial_accounts,id'],
            'guardian_id' => ['nullable', 'integer', 'exists:guardians,id'],
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'cash_drawer_session_id' => ['nullable', 'integer', 'exists:cash_drawer_sessions,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency_code' => ['sometimes', 'string', 'size:3'],
            'external_bank_reference' => ['nullable', 'string', 'max:120'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
        ]);

        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, (int) $validated['branch_id']);

        $this->ledgerService->recordManualPayment([
            'branch_id' => (int) $validated['branch_id'],
            'student_financial_account_id' => isset($validated['student_financial_account_id']) ? (int) $validated['student_financial_account_id'] : null,
            'guardian_id' => isset($validated['guardian_id']) ? (int) $validated['guardian_id'] : null,
            'payment_method_id' => (int) $validated['payment_method_id'],
            'cash_drawer_session_id' => isset($validated['cash_drawer_session_id']) ? (int) $validated['cash_drawer_session_id'] : null,
            'amount' => MoneyMath::normalize((string) $validated['amount']),
            'currency_code' => $validated['currency_code'] ?? FinanceCurrency::defaultCode(),
            'external_bank_reference' => $validated['external_bank_reference'] ?? null,
            'idempotency_key' => $validated['idempotency_key'] ?? null,
        ], $user->id);

        return back()->with('success', 'Manual payment recorded.');
    }

    public function verifyManual(Request $request, PaymentTransaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'approve' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $transaction->branch_id);
        $this->ledgerService->verifyManualPayment($transaction, $user->id, (bool) $validated['approve'], $validated['reason'] ?? null);

        return back()->with('success', (bool) $validated['approve'] ? 'Payment verified.' : 'Payment rejected.');
    }

    public function allocate(Request $request, PaymentTransaction $transaction): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $transaction->branch_id);

        $validated = $request->validate([
            'allocations' => ['required', 'array', 'min:1'],
            'allocations.*.charge_id' => ['required', 'integer', 'exists:charges,id'],
            'allocations.*.amount' => ['required', 'numeric', 'gt:0'],
            'allocations.*.invoice_id' => ['nullable', 'integer', 'exists:invoices,id'],
            'allocations.*.installment_id' => ['nullable', 'integer', 'exists:installments,id'],
        ]);

        /** @var list<array{charge_id: int, amount: string, invoice_id?: ?int, installment_id?: ?int}> $items */
        $items = array_map(static fn (array $row): array => [
            'charge_id' => (int) $row['charge_id'],
            'amount' => MoneyMath::normalize((string) $row['amount']),
            'invoice_id' => isset($row['invoice_id']) ? (int) $row['invoice_id'] : null,
            'installment_id' => isset($row['installment_id']) ? (int) $row['installment_id'] : null,
        ], $validated['allocations']);

        $this->ledgerService->allocatePayment($transaction, $items, $request->user()?->id);

        return back()->with('success', 'Payment allocated.');
    }

    public function requestRefund(Request $request, PaymentTransaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'max:500'],
            'refund_method' => ['sometimes', 'string', 'max:30'],
        ]);

        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $transaction->branch_id);

        $this->ledgerService->requestRefund(
            $transaction,
            MoneyMath::normalize((string) $validated['amount']),
            $validated['reason'],
            $user->id,
            $validated['refund_method'] ?? 'original_gateway'
        );

        return back()->with('success', 'Refund requested.');
    }

    public function approveRefund(Request $request, Refund $refund): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $refund->branch_id);
        $this->ledgerService->approveAndProcessRefund($refund, $user->id);

        return back()->with('success', 'Refund approved and processed.');
    }

    public function openCashDrawer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'opening_float' => ['sometimes', 'numeric', 'min:0'],
            'currency_code' => ['sometimes', 'string', 'size:3'],
        ]);

        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, (int) $validated['branch_id']);
        $this->ledgerService->openCashDrawer(
            (int) $validated['branch_id'],
            $user->id,
            MoneyMath::normalize((string) ($validated['opening_float'] ?? '0.00')),
            $validated['currency_code'] ?? FinanceCurrency::defaultCode()
        );

        return back()->with('success', 'Cash drawer opened.');
    }

    public function closeCashDrawer(Request $request, CashDrawerSession $session): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $session->branch_id);

        $validated = $request->validate([
            'counted_cash_total' => ['required', 'numeric', 'min:0'],
            'close_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->ledgerService->closeCashDrawer(
            $session,
            MoneyMath::normalize((string) $validated['counted_cash_total']),
            $validated['close_notes'] ?? null
        );

        return back()->with('success', 'Cash drawer closed.');
    }

    public function initiateSandbox(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'student_financial_account_id' => ['nullable', 'integer', 'exists:student_financial_accounts,id'],
            'guardian_id' => ['nullable', 'integer', 'exists:guardians,id'],
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency_code' => ['sometimes', 'string', 'size:3'],
            'scenario' => ['sometimes', 'string', 'in:'.implode(',', FakeSandboxGatewayAdapter::SUPPORTED_SCENARIOS)],
        ]);

        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, (int) $validated['branch_id']);

        $result = $this->ledgerService->initiateGatewayPayment([
            'branch_id' => (int) $validated['branch_id'],
            'student_financial_account_id' => isset($validated['student_financial_account_id']) ? (int) $validated['student_financial_account_id'] : null,
            'guardian_id' => isset($validated['guardian_id']) ? (int) $validated['guardian_id'] : null,
            'payment_method_id' => (int) $validated['payment_method_id'],
            'amount' => MoneyMath::normalize((string) $validated['amount']),
            'currency_code' => $validated['currency_code'] ?? FinanceCurrency::defaultCode(),
            'scenario' => $validated['scenario'] ?? 'success',
        ], $user->id);

        return response()->json([
            'transaction' => $result['transaction'],
            'attempt' => $result['attempt'],
            'checkout' => $result['checkout'],
        ], 201);
    }

    public function sandboxRedirect(Request $request): JsonResponse
    {
        $reference = is_string($request->query('reference')) ? $request->query('reference') : '';
        $transaction = $this->ledgerService->handleRedirectReturn($reference, $request->query());

        return response()->json([
            'reference' => $transaction->reference,
            'status' => $transaction->status->value,
            'note' => 'Redirect recorded. Final confirmation requires signed webhook or reconciliation.',
        ]);
    }

    public function sandboxWebhook(Request $request): JsonResponse
    {
        /** @var array<string, mixed> $payload */
        $payload = $request->all();
        /** @var array<string, mixed> $headers */
        $headers = $request->headers->all();

        $result = $this->ledgerService->handleWebhook('fake_sandbox', $payload, $headers);
        $httpStatus = $result['status'] === 'invalid_signature' ? 401 : ($result['status'] === 'not_found' ? 404 : 200);

        return response()->json([
            'status' => $result['status'],
            'idempotent' => $result['idempotent'],
            'transaction_status' => $result['transaction']?->status->value,
        ], $httpStatus);
    }

    public function simulateSandboxWebhook(Request $request, PaymentTransaction $transaction): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $transaction->branch_id);

        $validated = $request->validate([
            'scenario' => ['required', 'string', 'in:'.implode(',', FakeSandboxGatewayAdapter::SUPPORTED_SCENARIOS)],
            'external_event_id' => ['nullable', 'string', 'max:120'],
        ]);

        $built = $this->gateways->fakeSandbox()->buildSimulatedWebhook(
            $transaction,
            $validated['scenario'],
            $validated['external_event_id'] ?? null
        );

        $result = $this->ledgerService->handleWebhook('fake_sandbox', $built['payload'], $built['headers']);

        return response()->json([
            'status' => $result['status'],
            'idempotent' => $result['idempotent'],
            'transaction_status' => $result['transaction']?->status->value,
        ]);
    }

    public function reconcile(Request $request, PaymentTransaction $transaction): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $transaction->branch_id);

        $this->ledgerService->reconcileTransaction($transaction, $user->id);

        return back()->with('success', 'Transaction reconciled against gateway.');
    }
}
