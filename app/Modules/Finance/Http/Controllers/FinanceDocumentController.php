<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Models\FinancialDocument;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\FinanceReportService;
use App\Modules\Finance\Services\FinancialDocumentPdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class FinanceDocumentController extends Controller
{
    public function __construct(
        private readonly FinancialDocumentPdfService $documentService,
        private readonly FinanceReportService $reportService,
    ) {}

    public function receiptPdf(Request $request, PaymentTransaction $transaction): Response
    {
        $doc = $this->documentService->issueReceipt($transaction, $request->user()?->id);

        return $this->documentService->downloadDocument($doc);
    }

    public function invoicePdf(Request $request, Invoice $invoice): Response
    {
        $doc = $this->documentService->issueInvoiceDocument($invoice, $request->user()?->id);

        return $this->documentService->downloadDocument($doc);
    }

    public function statementPdf(Request $request, StudentFinancialAccount $account): Response
    {
        $doc = $this->documentService->issueStatement($account, $request->user()?->id);

        return $this->documentService->downloadDocument($doc);
    }

    public function refundNotePdf(Request $request, Refund $refund): Response
    {
        $doc = $this->documentService->issueRefundNote($refund, $request->user()?->id);

        return $this->documentService->downloadDocument($doc);
    }

    public function downloadDocument(FinancialDocument $document): Response
    {
        return $this->documentService->downloadDocument($document);
    }

    public function exportReportXlsx(Request $request): BinaryFileResponse
    {
        $reportType = is_string($request->query('report_type')) ? $request->query('report_type') : 'collections';

        return $this->reportService->exportXlsx($reportType, $request->query());
    }

    public function exportReportPdf(Request $request): Response
    {
        $reportType = is_string($request->query('report_type')) ? $request->query('report_type') : 'collections';

        return $this->reportService->exportPdf($reportType, $request->query());
    }
}
