<?php

declare(strict_types=1);

use App\Modules\Finance\Http\Controllers\FinanceBillingController;
use App\Modules\Finance\Http\Controllers\FinanceCatalogController;
use App\Modules\Finance\Http\Controllers\FinanceDocumentController;
use App\Modules\Finance\Http\Controllers\FinanceHubController;
use App\Modules\Finance\Http\Controllers\FinancePaymentController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

// Signed webhook & redirect endpoints for FakeSandboxGatewayAdapter
Route::post('/finance/sandbox/webhook', [FinancePaymentController::class, 'sandboxWebhook'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('finance.sandbox.webhook');

Route::get('/finance/sandbox/redirect', [FinancePaymentController::class, 'sandboxRedirect'])
    ->name('finance.sandbox.redirect');

Route::middleware(['auth'])->prefix('finance')->name('finance.')->group(static function (): void {
    // Unified Finance Hub (Inertia 'finance/index')
    Route::get('/', [FinanceHubController::class, 'index'])
        ->middleware('permission:finance.view')
        ->name('index');

    // Catalog & Pricing
    Route::post('/categories', [FinanceCatalogController::class, 'storeCategory'])
        ->middleware('permission:finance.create_payment')
        ->name('categories.store');
    Route::post('/items', [FinanceCatalogController::class, 'storeItem'])
        ->middleware('permission:finance.create_payment')
        ->name('items.store');
    Route::post('/price-lists', [FinanceCatalogController::class, 'storePriceList'])
        ->middleware('permission:finance.create_payment')
        ->name('price-lists.store');
    Route::post('/price-lists/{priceList}/publish', [FinanceCatalogController::class, 'publishPriceList'])
        ->middleware('permission:finance.create_payment')
        ->name('price-lists.publish');
    Route::post('/price-lists/{priceList}/items', [FinanceCatalogController::class, 'storePriceListItem'])
        ->middleware('permission:finance.create_payment')
        ->name('price-lists.items.store');
    Route::get('/price-resolution/preview', [FinanceCatalogController::class, 'resolvePricePreview'])
        ->middleware('permission:finance.view')
        ->name('price-resolution.preview');

    // Billing: Charges, Invoices, Installments, Discounts
    Route::post('/charges', [FinanceBillingController::class, 'storeCharge'])
        ->middleware('permission:finance.create_payment')
        ->name('charges.store');
    Route::post('/charges/{charge}/cancel', [FinanceBillingController::class, 'cancelCharge'])
        ->middleware('permission:finance.create_payment')
        ->name('charges.cancel');
    Route::post('/invoices', [FinanceBillingController::class, 'storeInvoice'])
        ->middleware('permission:finance.create_payment')
        ->name('invoices.store');
    Route::post('/invoices/{invoice}/void', [FinanceBillingController::class, 'voidInvoice'])
        ->middleware('permission:finance.create_payment')
        ->name('invoices.void');
    Route::post('/installment-plans', [FinanceBillingController::class, 'storeInstallmentPlan'])
        ->middleware('permission:finance.create_payment')
        ->name('installment-plans.store');
    Route::post('/discounts', [FinanceBillingController::class, 'storeDiscount'])
        ->middleware('permission:finance.create_payment')
        ->name('discounts.store');
    Route::post('/charges/{charge}/discounts', [FinanceBillingController::class, 'applyDiscount'])
        ->middleware('permission:finance.create_payment')
        ->name('charges.discounts.apply');
    Route::post('/charge-discounts/{chargeDiscount}/approve', [FinanceBillingController::class, 'approveDiscount'])
        ->middleware('permission:finance.refund')
        ->name('charge-discounts.approve');
    Route::post('/charge-discounts/{chargeDiscount}/reject', [FinanceBillingController::class, 'rejectDiscount'])
        ->middleware('permission:finance.refund')
        ->name('charge-discounts.reject');

    // Payments, Allocations, Cash Drawer, Refunds & Fake Sandbox
    Route::post('/payments/manual', [FinancePaymentController::class, 'recordManual'])
        ->middleware('permission:finance.create_payment')
        ->name('payments.manual.store');
    Route::post('/payments/{transaction}/verify', [FinancePaymentController::class, 'verifyManual'])
        ->middleware('permission:finance.refund')
        ->name('payments.verify');
    Route::post('/payments/{transaction}/allocate', [FinancePaymentController::class, 'allocate'])
        ->middleware('permission:finance.create_payment')
        ->name('payments.allocate');
    Route::post('/payments/{transaction}/reconcile', [FinancePaymentController::class, 'reconcile'])
        ->middleware('permission:finance.create_payment')
        ->name('payments.reconcile');
    Route::post('/payments/{transaction}/refunds', [FinancePaymentController::class, 'requestRefund'])
        ->middleware('permission:finance.refund')
        ->name('payments.refunds.request');
    Route::post('/refunds/{refund}/approve', [FinancePaymentController::class, 'approveRefund'])
        ->middleware('permission:finance.refund')
        ->name('refunds.approve');

    Route::post('/cash-drawers/open', [FinancePaymentController::class, 'openCashDrawer'])
        ->middleware('permission:finance.create_payment')
        ->name('cash-drawers.open');
    Route::post('/cash-drawers/{session}/close', [FinancePaymentController::class, 'closeCashDrawer'])
        ->middleware('permission:finance.create_payment')
        ->name('cash-drawers.close');

    Route::post('/sandbox/initiate', [FinancePaymentController::class, 'initiateSandbox'])
        ->middleware('permission:finance.create_payment')
        ->name('sandbox.initiate');
    Route::post('/sandbox/{transaction}/simulate-webhook', [FinancePaymentController::class, 'simulateSandboxWebhook'])
        ->middleware('permission:finance.create_payment')
        ->name('sandbox.simulate-webhook');

    // Financial PDF Documents & Operational Report Exports
    Route::get('/documents/{document}/download', [FinanceDocumentController::class, 'downloadDocument'])
        ->middleware('permission:finance.view')
        ->name('documents.download');
    Route::get('/payments/{transaction}/receipt.pdf', [FinanceDocumentController::class, 'receiptPdf'])
        ->middleware('permission:finance.view')
        ->name('payments.receipt.pdf');
    Route::get('/invoices/{invoice}/invoice.pdf', [FinanceDocumentController::class, 'invoicePdf'])
        ->middleware('permission:finance.view')
        ->name('invoices.pdf');
    Route::get('/accounts/{account}/statement.pdf', [FinanceDocumentController::class, 'statementPdf'])
        ->middleware('permission:finance.view')
        ->name('accounts.statement.pdf');
    Route::get('/refunds/{refund}/refund-note.pdf', [FinanceDocumentController::class, 'refundNotePdf'])
        ->middleware('permission:finance.view')
        ->name('refunds.note.pdf');

    Route::get('/reports/export.xlsx', [FinanceDocumentController::class, 'exportReportXlsx'])
        ->middleware('permission:finance.export')
        ->name('reports.export.xlsx');
    Route::get('/reports/export.pdf', [FinanceDocumentController::class, 'exportReportPdf'])
        ->middleware('permission:finance.export')
        ->name('reports.export.pdf');
});
