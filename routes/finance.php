<?php

declare(strict_types=1);

use App\Modules\Finance\Http\Controllers\FinanceBillingController;
use App\Modules\Finance\Http\Controllers\FinanceCatalogController;
use App\Modules\Finance\Http\Controllers\FinanceDocumentController;
use App\Modules\Finance\Http\Controllers\FinanceHubController;
use App\Modules\Finance\Http\Controllers\FinancePaymentController;
use App\Modules\Finance\Http\Controllers\PaymentGatewayAdminController;
use App\Modules\Finance\Http\Controllers\PaymentWebhookController;
use App\Modules\Finance\Http\Controllers\PayrollController;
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
    // Unified Finance Hub (Inertia 'finance/index')
    Route::get('/', [FinanceHubController::class, 'index'])
        ->middleware('permission:finance.view')
        ->name('index');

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

    // Branch-scoped paginated student search
    Route::get('/students/search', [FinanceHubController::class, 'searchStudents'])
        ->middleware('permission:finance.view')
        ->name('students.search');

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

    // 3-Pillar Finance Endpoints (Tuition, Flexible Installments, Dynamic Other Fees, Quick Discount)
    Route::post('/pillars/tuition', [\App\Modules\Finance\Http\Controllers\ThreePillarFinanceController::class, 'setTuitionFees'])
        ->middleware('permission:finance.catalog.manage|finance.charges.manage|finance.invoices.manage')
        ->name('pillars.tuition.store');
    Route::post('/pillars/installments', [\App\Modules\Finance\Http\Controllers\ThreePillarFinanceController::class, 'createInstallments'])
        ->middleware('permission:finance.installments.manage|finance.invoices.manage')
        ->name('pillars.installments.store');
    Route::post('/pillars/other-fees', [\App\Modules\Finance\Http\Controllers\ThreePillarFinanceController::class, 'storeOtherFee'])
        ->middleware('permission:finance.catalog.manage|finance.charges.manage')
        ->name('pillars.other-fees.store');
    Route::put('/pillars/other-fees/{otherFee}', [\App\Modules\Finance\Http\Controllers\ThreePillarFinanceController::class, 'updateOtherFee'])
        ->middleware('permission:finance.catalog.manage|finance.charges.manage')
        ->name('pillars.other-fees.update');
    Route::delete('/pillars/other-fees/{otherFee}', [\App\Modules\Finance\Http\Controllers\ThreePillarFinanceController::class, 'destroyOtherFee'])
        ->middleware('permission:finance.catalog.manage|finance.charges.manage')
        ->name('pillars.other-fees.destroy');
    Route::post('/students/{student}/quick-discount', [\App\Modules\Finance\Http\Controllers\ThreePillarFinanceController::class, 'applyQuickDiscount'])
        ->middleware('permission:finance.charges.manage|finance.discounts.approve')
        ->name('students.quick-discount');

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
        ->middleware('permission:finance.reconciliation.view|finance.reconciliation.manage')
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
});
