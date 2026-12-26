<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Adapters\FakeSandboxGatewayAdapter;
use App\Modules\Finance\Adapters\PaymentGatewayManager;
use App\Modules\Finance\Models\CashDrawerSession;
use App\Modules\Finance\Models\PaymentMethod;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Services\FinanceBillingService;
use App\Modules\Finance\Services\FinancialDocumentPdfService;
use App\Modules\Finance\Services\PaymentLedgerService;
use App\Modules\Finance\Support\FinanceBranchScope;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class FinancePaymentController extends Controller
{
    public function __construct(
        private readonly PaymentLedgerService $ledgerService,
        private readonly PaymentGatewayManager $gateways,
    ) {}

    /**
     * Streamlined 2-option School Cashier Desk collection:
     * - cash_at_school (requires open CashDrawerSession, counts toward physical cash)
     * - pos_visa_at_school (requires POS slip image upload, tracked separately from physical cash)
     */
    public function collectDeskPayment(
        Request $request,
        FinanceBillingService $billingService,
        FinancialDocumentPdfService $pdfService,
    ): RedirectResponse {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'channel' => ['required', 'in:cash_at_school,pos_visa_at_school'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'pos_receipt_photo' => ['required_if:channel,pos_visa_at_school', 'nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'pos_reference_number' => ['nullable', 'string', 'max:120'],
        ]);

        $studentId = (int) $validated['student_id'];
        $branchId = isset($validated['branch_id']) && is_numeric($validated['branch_id'])
            ? (int) $validated['branch_id']
            : (int) (\App\Modules\Students\Models\StudentEnrollment::query()
                ->where('student_id', $studentId)
                ->latest('id')
                ->value('branch_id')
                ?? \App\Modules\SchoolSetup\Models\Branch::query()->orderByDesc('is_default')->value('id'));

        FinanceBranchScope::assertBranchAccess($user, $branchId);

        $channel = (string) $validated['channel'];
        $drawerSessionId = null;
        $posReceiptPath = null;

        if ($channel === 'cash_at_school') {
            $openDrawer = CashDrawerSession::query()
                ->where('branch_id', $branchId)
                ->where('status', 'open')
                ->latest('id')
                ->first();

            if ($openDrawer === null) {
                return back()->withErrors([
                    'channel' => __('Please open a Cash Drawer shift before collecting Cash at School.'),
                ]);
            }
            $drawerSessionId = $openDrawer->id;
        } else {
            $file = $request->file('pos_receipt_photo');
            if ($file === null) {
                return back()->withErrors([
                    'pos_receipt_photo' => __('A photo of the POS machine slip is required for POS Visa payments.'),
                ]);
            }
            $posReceiptPath = app(\App\Services\OfficialPhotoValidatorService::class)
                ->optimizeGeneralImage($file, 'local', 'finance/pos-slips', 1600);
        }

        $method = PaymentMethod::query()->firstOrCreate(
            ['code' => $channel],
            [
                'name_en' => $channel === 'cash_at_school' ? 'Cash at School' : 'POS Visa at School',
                'name_ar' => $channel === 'cash_at_school' ? 'نقدي (كاش) بالمدرسة' : 'فيزا ماكينة POS بالمدرسة',
                'channel_type' => $channel === 'cash_at_school' ? 'cash' : 'pos_card',
                'gateway_driver' => $channel,
                'requires_verification' => false,
                'requires_cash_drawer' => $channel === 'cash_at_school',
                'is_active' => true,
            ],
        );

        $account = $billingService->getOrCreateAccount($studentId, $branchId);

        $transaction = $this->ledgerService->recordManualPayment([
            'branch_id' => $branchId,
            'student_financial_account_id' => $account->id,
            'payment_method_id' => $method->id,
            'cash_drawer_session_id' => $drawerSessionId,
            'payment_channel' => $channel,
            'pos_receipt_path' => $posReceiptPath,
            'pos_reference_number' => $validated['pos_reference_number'] ?? null,
            'amount' => MoneyMath::normalize((string) $validated['amount']),
            'currency_code' => $account->currency_code ?: FinanceCurrency::defaultCode(),
        ], $user->id);

        $this->ledgerService->autoAllocateAndCheckUnlock($transaction, $user->id);
        $pdfService->issueReceipt($transaction->fresh() ?? $transaction, $user->id);

        return back()
            ->with('success', __('Payment recorded successfully.'))
            ->with('last_receipt_url', "/finance/payments/{$transaction->id}/receipt.pdf")
            ->with('last_payment_reference', $transaction->reference);
    }

    /**
     * Guardrail #4: Serves archived POS machine slip inline from private storage.
     */
    public function showPosSlip(Request $request, PaymentTransaction $transaction): StreamedResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $transaction->branch_id);

        if (empty($transaction->pos_receipt_path) || ! Storage::disk('local')->exists($transaction->pos_receipt_path)) {
            abort(404, __('POS slip image not found.'));
        }

        $mime = Storage::disk('local')->mimeType($transaction->pos_receipt_path) ?: 'image/jpeg';
        $filename = basename($transaction->pos_receipt_path);

        return Storage::disk('local')->response($transaction->pos_receipt_path, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    public function dailyClosingReport(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $date = is_string($request->query('date')) && $request->query('date') !== ''
            ? (string) $request->query('date')
            : now()->toDateString();
        $branchId = is_numeric($request->query('branch_id')) ? (int) $request->query('branch_id') : null;
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, $branchId);

        return response()->json(self::buildDailyClosingSummary($date, $branchIds, $user->name));
    }

    public function dailyClosingPdf(Request $request, \App\Support\Pdf\ChromiumPdfService $pdfService): \Illuminate\Http\Response
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $date = is_string($request->query('date')) && $request->query('date') !== ''
            ? (string) $request->query('date')
            : now()->toDateString();
        $branchId = is_numeric($request->query('branch_id')) ? (int) $request->query('branch_id') : null;
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, $branchId);

        $summary = self::buildDailyClosingSummary($date, $branchIds, $user->name);
        $locale = app()->getLocale();
        $title = $locale === 'ar' ? 'تقرير الإغلاق اليومي للخزنة والتحصيل' : 'Daily Cashier Closing Report';

        $pdfBytes = $pdfService->renderView('pdf.finance.daily-closing', [
            'locale' => $locale,
            'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
            'title' => $title,
            'summary' => $summary,
        ]);

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="daily-closing-'.$date.'.pdf"',
        ]);
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array<string, mixed>
     */
    public static function buildDailyClosingSummary(string $date, ?array $branchIds, string $preparedBy = 'System'): array
    {
        $query = PaymentTransaction::query()
            ->where('status', \App\Modules\Finance\Enums\PaymentStatus::Succeeded->value)
            ->whereDate('confirmed_at', $date);
        FinanceBranchScope::applyToQuery($query, $branchIds);

        $rows = $query->get(['amount', 'payment_channel', 'gateway_code', 'currency_code']);

        $cashTotal = '0.00';
        $cashCount = 0;
        $posTotal = '0.00';
        $posCount = 0;
        $onlineTotal = '0.00';
        $onlineCount = 0;

        foreach ($rows as $row) {
            $channel = (string) ($row->payment_channel ?: $row->gateway_code);
            if (in_array($channel, ['cash_at_school', 'manual_cash', 'cash'], true)) {
                $cashTotal = MoneyMath::add($cashTotal, (string) $row->amount);
                $cashCount++;
            } elseif ($channel === 'pos_visa_at_school') {
                $posTotal = MoneyMath::add($posTotal, (string) $row->amount);
                $posCount++;
            } else {
                $onlineTotal = MoneyMath::add($onlineTotal, (string) $row->amount);
                $onlineCount++;
            }
        }

        $grandTotal = MoneyMath::add(MoneyMath::add($cashTotal, $posTotal), $onlineTotal);

        return [
            'date' => $date,
            'prepared_by' => $preparedBy,
            'currency_code' => FinanceCurrency::defaultCode(),
            'cash' => ['total' => $cashTotal, 'count' => $cashCount],
            'pos_visa' => ['total' => $posTotal, 'count' => $posCount],
            'online' => ['total' => $onlineTotal, 'count' => $onlineCount],
            'grand_total' => $grandTotal,
            'total_count' => $cashCount + $posCount + $onlineCount,
        ];
    }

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
