<?php

declare(strict_types=1);

use App\Modules\Finance\Http\Controllers\FinanceAccountingDashboardController;
use App\Modules\Finance\Http\Controllers\FinanceBillingController;
use App\Modules\Finance\Http\Controllers\FinanceCatalogController;
use App\Modules\Finance\Http\Controllers\FinanceDocumentController;
use App\Modules\Finance\Http\Controllers\FinanceHubController;
use App\Modules\Finance\Http\Controllers\FinancePaymentController;
use App\Modules\Finance\Http\Controllers\FinanceWorkflowController;
use App\Modules\Finance\Http\Controllers\PaymentGatewayAdminController;
use App\Modules\Finance\Http\Controllers\PaymentWebhookController;
use App\Modules\Finance\Http\Controllers\PayrollController;
use App\Modules\Finance\Http\Controllers\SchoolExpenseController;
use App\Modules\Finance\Http\Controllers\StudentFinanceController;
use App\Modules\Finance\Http\Middleware\EnsureFinanceModuleEnabled;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

// Real Production Webhook Endpoint (CSRF-exempt in bootstrap/app.php, fail-closed HMAC signature verified)
Route::post('/webhooks/payments/{gateway}', [PaymentWebhookController::class, 'handle'])
    ->middleware([EnsureFinanceModuleEnabled::class])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('webhooks.payments.handle');

// Signed webhook & redirect endpoints for FakeSandboxGatewayAdapter
Route::post('/finance/sandbox/webhook', [FinancePaymentController::class, 'sandboxWebhook'])
    ->middleware([EnsureFinanceModuleEnabled::class])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('finance.sandbox.webhook');

Route::get('/finance/sandbox/redirect', [FinancePaymentController::class, 'sandboxRedirect'])
    ->middleware([EnsureFinanceModuleEnabled::class])
    ->name('finance.sandbox.redirect');

Route::middleware(['auth', EnsureFinanceModuleEnabled::class])->prefix('finance')->name('finance.')->group(static function (): void {
    // 1. Executive Accounting Dashboard (Real-Time, Never Cached)
    Route::get('/', [FinanceAccountingDashboardController::class, 'index'])
        ->middleware('permission:finance.view')
        ->name('index');

    // Legacy unified hub route (kept for backwards compatibility)
    Route::get('/hub', [FinanceHubController::class, 'index'])
        ->middleware('permission:finance.view')
        ->name('hub');

    // 2. Student Finance & Collections + Dedicated Student Finance-Only Profile + 3-Pillar Actions
    Route::get('/students', [StudentFinanceController::class, 'index'])
        ->middleware('permission:finance.view')
        ->name('students.index');
    Route::get('/students/search', [FinanceHubController::class, 'searchStudents'])
        ->middleware('permission:finance.view')
        ->name('students.search');
    Route::get('/students/{student}', [StudentFinanceController::class, 'show'])
        ->middleware('permission:finance.view')
        ->name('students.show');
    Route::post('/students/{student}/quick-discount', [StudentFinanceController::class, 'quickDiscount'])
        ->middleware('permission:finance.charges.manage|finance.discounts.approve')
        ->name('students.quick-discount');
    Route::post('/tuition/assign', [StudentFinanceController::class, 'assignTuition'])
        ->middleware('permission:finance.charges.manage|finance.invoices.manage')
        ->name('tuition.assign');
    Route::post('/installments/custom', [StudentFinanceController::class, 'createInstallments'])
        ->middleware('permission:finance.installments.manage|finance.invoices.manage')
        ->name('installments.custom');
    Route::get('/other-fees', [StudentFinanceController::class, 'otherFeesIndex'])
        ->middleware('permission:finance.view')
        ->name('other-fees.index');
    Route::get('/other-fees/{otherFee}', [StudentFinanceController::class, 'otherFeeShow'])
        ->middleware('permission:finance.view')
        ->name('other-fees.show');
    Route::post('/other-fees', [StudentFinanceController::class, 'storeOtherFee'])
        ->middleware('permission:finance.charges.manage|finance.invoices.manage')
        ->name('other-fees.store');
    Route::patch('/other-fees/{otherFee}', [StudentFinanceController::class, 'updateOtherFee'])
        ->middleware('permission:finance.charges.manage|finance.invoices.manage')
        ->name('other-fees.update');
    Route::delete('/other-fees/{otherFee}', [StudentFinanceController::class, 'destroyOtherFee'])
        ->middleware('permission:finance.charges.manage|finance.invoices.manage')
        ->name('other-fees.destroy');

    // 3. School Operating Expenses (One-Time, Monthly Recurring, Annual Recurring)
    Route::get('/expenses', [SchoolExpenseController::class, 'index'])
        ->middleware('permission:finance.expenses.view|finance.view')
        ->name('expenses.index');
    Route::post('/expenses/one-time', [SchoolExpenseController::class, 'storeOneTime'])
        ->middleware('permission:finance.expenses.pay|finance.expenses.manage')
        ->name('expenses.one-time.store');
    Route::post('/expenses/recurring', [SchoolExpenseController::class, 'storeRecurring'])
        ->middleware('permission:finance.expenses.manage')
        ->name('expenses.recurring.store');
    Route::patch('/expenses/{expense}', [SchoolExpenseController::class, 'update'])
        ->middleware('permission:finance.expenses.manage')
        ->name('expenses.update');
    Route::delete('/expenses/{expense}', [SchoolExpenseController::class, 'destroy'])
        ->middleware('permission:finance.expenses.manage')
        ->name('expenses.destroy');
    Route::post('/expenses/{expense}/mark-paid', [SchoolExpenseController::class, 'markPaid'])
        ->middleware('permission:finance.expenses.pay')
        ->name('expenses.mark-paid');
    Route::post('/expense-payments/{payment}/void', [SchoolExpenseController::class, 'voidPayment'])
        ->middleware('permission:finance.expenses.void')
        ->name('expense-payments.void');
    Route::delete('/expense-payments/{payment}', [SchoolExpenseController::class, 'destroyPayment'])
        ->middleware('permission:finance.expenses.void')
        ->name('expense-payments.destroy');
    Route::get('/expense-payments/{payment}/receipt', [SchoolExpenseController::class, 'showReceipt'])
        ->middleware('permission:finance.expenses.view|finance.view')
        ->name('expense-payments.receipt');

    // 4, 5, 6. Dedicated Payroll, Gateways & Reports Pages
    Route::get('/payroll', [FinanceHubController::class, 'payrollPage'])
        ->middleware('permission:finance.payroll.view|finance.view')
        ->name('payroll.index');
    Route::get('/gateways', [FinanceHubController::class, 'gatewaysPage'])
        ->middleware('permission:finance.view')
        ->name('gateways.index');
    Route::get('/gateways/attempts', [PaymentGatewayAdminController::class, 'attempts'])
        ->middleware('permission:finance.view')
        ->name('gateways.attempts');
    Route::post('/gateways/default-routing', [PaymentGatewayAdminController::class, 'saveDefaultRouting'])
        ->middleware('permission:finance.settings.manage')
        ->name('gateways.default-routing.save');
    Route::get('/reports', [FinanceHubController::class, 'reportsPage'])
        ->middleware('permission:finance.reports.view|finance.view')
        ->name('reports.index');

    // Multi-Gateway Configuration, Category Routing & Attempt Monitor (Phase 5)
    Route::patch('/gateways/{gateway}', [PaymentGatewayAdminController::class, 'updateGateway'])
        ->middleware('permission:finance.settings.manage')
        ->name('gateways.update');
    Route::post('/gateways/category-routes', [PaymentGatewayAdminController::class, 'saveCategoryRoute'])
        ->middleware('permission:finance.settings.manage')
        ->name('gateways.category-routes.save');
    Route::post('/attempts/{attempt}/reverify', [PaymentGatewayAdminController::class, 'reverifyAttempt'])
        ->middleware('permission:finance.payments.verify|finance.reconciliation.manage')
        ->name('attempts.reverify');

    // Catalog & Pricing
    Route::post('/categories', [FinanceCatalogController::class, 'storeCategory'])
        ->middleware('permission:finance.catalog.manage|finance.pricing.manage')
        ->name('categories.store');
    Route::post('/items', [FinanceCatalogController::class, 'storeItem'])
        ->middleware('permission:finance.catalog.manage|finance.pricing.manage')
        ->name('items.store');
    Route::post('/price-lists', [FinanceCatalogController::class, 'storePriceList'])
        ->middleware('permission:finance.catalog.manage|finance.pricing.manage')
        ->name('price-lists.store');
    Route::post('/price-lists/{priceList}/publish', [FinanceCatalogController::class, 'publishPriceList'])
        ->middleware('permission:finance.catalog.manage|finance.pricing.manage')
        ->name('price-lists.publish');
    Route::post('/price-lists/{priceList}/items', [FinanceCatalogController::class, 'storePriceListItem'])
        ->middleware('permission:finance.catalog.manage|finance.pricing.manage')
        ->name('price-lists.items.store');
    Route::get('/price-resolution/preview', [FinanceCatalogController::class, 'resolvePricePreview'])
        ->middleware('permission:finance.view')
        ->name('price-resolution.preview');
    Route::post('/grade-fee-matrix', [FinanceCatalogController::class, 'saveGradeFeeMatrix'])
        ->middleware('permission:finance.catalog.manage|finance.pricing.manage')
        ->name('grade-fee-matrix.save');

    // Billing: Unified Assignment, Charges, Invoices, Installments, Discounts
    Route::post('/assign-fees', [FinanceBillingController::class, 'assignFees'])
        ->middleware('permission:finance.charges.manage|finance.invoices.manage')
        ->name('assign-fees.store');
    Route::post('/charges', [FinanceBillingController::class, 'storeCharge'])
        ->middleware('permission:finance.charges.manage|finance.invoices.manage')
        ->name('charges.store');
    Route::post('/charges/{charge}/cancel', [FinanceBillingController::class, 'cancelCharge'])
        ->middleware('permission:finance.charges.manage|finance.invoices.manage')
        ->name('charges.cancel');
    Route::post('/invoices', [FinanceBillingController::class, 'storeInvoice'])
        ->middleware('permission:finance.invoices.manage')
        ->name('invoices.store');
    Route::post('/invoices/{invoice}/void', [FinanceBillingController::class, 'voidInvoice'])
        ->middleware('permission:finance.invoices.manage')
        ->name('invoices.void');
    Route::post('/installment-plans', [FinanceBillingController::class, 'storeInstallmentPlan'])
        ->middleware('permission:finance.installments.manage|finance.invoices.manage')
        ->name('installment-plans.store');
    Route::post('/discounts', [FinanceBillingController::class, 'storeDiscount'])
        ->middleware('permission:finance.charges.manage|finance.discounts.approve')
        ->name('discounts.store');
    Route::post('/charges/{charge}/discounts', [FinanceBillingController::class, 'applyDiscount'])
        ->middleware('permission:finance.charges.manage|finance.discounts.approve')
        ->name('charges.discounts.apply');
    Route::post('/charge-discounts/{chargeDiscount}/approve', [FinanceBillingController::class, 'approveDiscount'])
        ->middleware('permission:finance.discounts.approve')
        ->name('charge-discounts.approve');
    Route::post('/charge-discounts/{chargeDiscount}/reject', [FinanceBillingController::class, 'rejectDiscount'])
        ->middleware('permission:finance.discounts.approve')
        ->name('charge-discounts.reject');

    // Payments, Allocations, Cash Drawer, Refunds & POS Slip Preview
    Route::post('/payments/desk', [FinancePaymentController::class, 'collectDeskPayment'])
        ->middleware('permission:finance.payments.record')
        ->name('payments.desk.store');
    Route::get('/payments/{transaction}/pos-slip', [FinancePaymentController::class, 'showPosSlip'])
        ->middleware('permission:finance.payments.view|finance.view')
        ->name('payments.pos-slip');
    Route::get('/reports/daily-closing', [FinancePaymentController::class, 'dailyClosingReport'])
        ->middleware('permission:finance.reports.view|finance.view')
        ->name('reports.daily-closing');
    Route::get('/reports/daily-closing.pdf', [FinancePaymentController::class, 'dailyClosingPdf'])
        ->middleware('permission:finance.reports.view|finance.view')
        ->name('reports.daily-closing.pdf');

    // Staff & Teacher Payroll Module (Deliverable 2)
    Route::prefix('payroll')->name('payroll.')->group(static function (): void {
        Route::post('/profiles/{staffProfile}', [PayrollController::class, 'upsertProfile'])
            ->middleware('permission:finance.payroll.manage|finance.settings.manage')
            ->name('profiles.upsert');
        Route::post('/runs/generate', [PayrollController::class, 'generateRun'])
            ->middleware('permission:finance.payroll.manage')
            ->name('runs.generate');
        Route::patch('/items/{item}/adjust', [PayrollController::class, 'adjustItem'])
            ->middleware('permission:finance.payroll.manage')
            ->name('items.adjust');
        Route::post('/runs/{run}/approve', [PayrollController::class, 'approveRun'])
            ->middleware('permission:finance.payroll.approve')
            ->name('runs.approve');
        Route::post('/items/{item}/pay', [PayrollController::class, 'payItem'])
            ->middleware('permission:finance.payroll.pay')
            ->name('items.pay');
        Route::post('/runs/{run}/pay-all', [PayrollController::class, 'payAll'])
            ->middleware('permission:finance.payroll.pay')
            ->name('runs.pay-all');
        Route::get('/items/{item}/payslip.pdf', [PayrollController::class, 'payslipPdf'])
            ->middleware('permission:finance.payroll.view|finance.view')
            ->name('items.payslip.pdf');
        Route::get('/runs/{run}/summary.pdf', [PayrollController::class, 'runSummaryPdf'])
            ->middleware('permission:finance.payroll.view|finance.view')
            ->name('runs.summary.pdf');
    });
    Route::post('/payments/manual', [FinancePaymentController::class, 'recordManual'])
        ->middleware('permission:finance.payments.record')
        ->name('payments.manual.store');
    Route::post('/payments/{transaction}/verify', [FinancePaymentController::class, 'verifyManual'])
        ->middleware('permission:finance.payments.verify')
        ->name('payments.verify');
    Route::post('/payments/{transaction}/allocate', [FinancePaymentController::class, 'allocate'])
        ->middleware('permission:finance.payments.record')
        ->name('payments.allocate');
    Route::post('/payments/{transaction}/reconcile', [FinancePaymentController::class, 'reconcile'])
        ->middleware('permission:finance.payments.reconcile|finance.reconciliation.manage')
        ->name('payments.reconcile');
    Route::post('/payments/{transaction}/refunds', [FinancePaymentController::class, 'requestRefund'])
        ->middleware('permission:finance.refunds.request|finance.refunds.create')
        ->name('payments.refunds.request');
    Route::post('/refunds/{refund}/approve', [FinancePaymentController::class, 'approveRefund'])
        ->middleware('permission:finance.refunds.approve')
        ->name('refunds.approve');

    Route::post('/cash-drawers/open', [FinancePaymentController::class, 'openCashDrawer'])
        ->middleware('permission:finance.payments.record')
        ->name('cash-drawers.open');
    Route::post('/cash-drawers/{session}/close', [FinancePaymentController::class, 'closeCashDrawer'])
        ->middleware('permission:finance.payments.record')
        ->name('cash-drawers.close');

    Route::post('/sandbox/initiate', [FinancePaymentController::class, 'initiateSandbox'])
        ->middleware('permission:finance.payments.record')
        ->name('sandbox.initiate');
    Route::post('/sandbox/{transaction}/simulate-webhook', [FinancePaymentController::class, 'simulateSandboxWebhook'])
        ->middleware('permission:finance.payments.record')
        ->name('sandbox.simulate-webhook');

    // Financial PDF Documents & Operational Report Exports
    Route::get('/documents/{document}/download', [FinanceDocumentController::class, 'downloadDocument'])
        ->middleware('permission:finance.view|finance.invoices.view')
        ->name('documents.download');
    Route::get('/payments/{transaction}/receipt.pdf', [FinanceDocumentController::class, 'receiptPdf'])
        ->middleware('permission:finance.view|finance.invoices.view')
        ->name('payments.receipt.pdf');
    Route::get('/invoices/{invoice}/invoice.pdf', [FinanceDocumentController::class, 'invoicePdf'])
        ->middleware('permission:finance.view|finance.invoices.view')
        ->name('invoices.pdf');
    Route::get('/accounts/{account}/statement.pdf', [FinanceDocumentController::class, 'statementPdf'])
        ->middleware('permission:finance.view|finance.invoices.view')
        ->name('accounts.statement.pdf');
    Route::get('/refunds/{refund}/refund-note.pdf', [FinanceDocumentController::class, 'refundNotePdf'])
        ->middleware('permission:finance.view|finance.invoices.view')
        ->name('refunds.note.pdf');

    Route::get('/reports/export.xlsx', [FinanceDocumentController::class, 'exportReportXlsx'])
        ->middleware('permission:finance.reports.export')
        ->name('reports.export.xlsx');
    Route::get('/reports/export.pdf', [FinanceDocumentController::class, 'exportReportPdf'])
        ->middleware('permission:finance.reports.export')
        ->name('reports.export.pdf');

    // Phase 4 (FU-1..FU-5): Guided Finance Workflows
    Route::prefix('workflows')->name('workflows.')->group(static function (): void {
        Route::get('/students/search', [FinanceWorkflowController::class, 'searchStudents'])
            ->middleware('permission:finance.view|finance.payments.record|finance.installments.manage')
            ->name('students.search');

        // FU-1: Installment Plan Wizard
        Route::get('/installments', [FinanceWorkflowController::class, 'installmentWizard'])
            ->middleware('permission:finance.installments.manage|finance.view')
            ->name('installments.index');
        Route::post('/installments', [FinanceWorkflowController::class, 'storeInstallmentPlan'])
            ->middleware('permission:finance.installments.manage')
            ->name('installments.store');

        // FU-2: Record Payment Workflow
        Route::get('/record-payment', [FinanceWorkflowController::class, 'recordPaymentPage'])
            ->middleware('permission:finance.payments.record|finance.create_payment|finance.view')
            ->name('record-payment.index');
        Route::post('/record-payment', [FinanceWorkflowController::class, 'storeRecordedPayment'])
            ->middleware('permission:finance.payments.record|finance.create_payment')
            ->name('record-payment.store');

        // FU-3: Payment Allocation Desk
        Route::get('/allocations', [FinanceWorkflowController::class, 'allocationDesk'])
            ->middleware('permission:finance.payments.record|finance.view')
            ->name('allocations.index');
        Route::post('/allocations/{transaction}', [FinanceWorkflowController::class, 'allocateFromDesk'])
            ->middleware('permission:finance.payments.record')
            ->name('allocations.store');

        // FU-4: Manual Refund Recording Only (NO Gateway Refund Option)
        Route::get('/refunds', [FinanceWorkflowController::class, 'manualRefundsPage'])
            ->middleware('permission:finance.refunds.request|finance.refunds.approve|finance.view')
            ->name('refunds.index');
        Route::get('/refunds/lookup', [FinanceWorkflowController::class, 'lookupPaymentForRefund'])
            ->middleware('permission:finance.refunds.request|finance.refunds.approve')
            ->name('refunds.lookup');
        Route::post('/refunds', [FinanceWorkflowController::class, 'storeManualRefund'])
            ->middleware('permission:finance.refunds.request|finance.refunds.approve')
            ->name('refunds.store');
        Route::post('/refunds/{refund}/approve', [FinanceWorkflowController::class, 'approveManualRefund'])
            ->middleware('permission:finance.refunds.approve')
            ->name('refunds.approve');
        Route::post('/refunds/{refund}/reject', [FinanceWorkflowController::class, 'rejectManualRefund'])
            ->middleware('permission:finance.refunds.approve')
            ->name('refunds.reject');

        // FU-5: Payment Reconciliation Desk
        Route::get('/reconciliation', [FinanceWorkflowController::class, 'reconciliationDesk'])
            ->middleware('permission:finance.payments.reconcile|finance.reconciliation.view|finance.view')
            ->name('reconciliation.index');
        Route::post('/reconciliation/{attempt}', [FinanceWorkflowController::class, 'submitReconciliation'])
            ->middleware('permission:finance.payments.reconcile')
            ->name('reconciliation.store');
        Route::post('/reconciliation/{reconciliationId}/approve', [FinanceWorkflowController::class, 'approveReconciliation'])
            ->middleware('permission:finance.payments.reconcile')
            ->name('reconciliation.approve');
    });
});
