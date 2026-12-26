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
use App\Modules\Finance\Support\FinanceBranchScope;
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
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $transaction->branch_id);

        $doc = $this->documentService->issueReceipt($transaction, $user->id);

        return $this->documentService->downloadDocument($doc);
    }

    public function invoicePdf(Request $request, Invoice $invoice): Response
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $invoice->branch_id);

        $doc = $this->documentService->issueInvoiceDocument($invoice, $user->id);

        return $this->documentService->downloadDocument($doc);
    }

    public function statementPdf(Request $request, StudentFinancialAccount $account): Response
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $account->branch_id);

        $doc = $this->documentService->issueStatement($account, $user->id);

        return $this->documentService->downloadDocument($doc);
    }

    public function refundNotePdf(Request $request, Refund $refund): Response
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $refund->branch_id);

        $doc = $this->documentService->issueRefundNote($refund, $user->id);

        return $this->documentService->downloadDocument($doc);
    }

    public function downloadDocument(Request $request, FinancialDocument $document): Response
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $document->branch_id);

        return $this->documentService->downloadDocument($document);
    }

    public function exportReportXlsx(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        $requestedBranchId = is_numeric($request->query('branch_id')) ? (int) $request->query('branch_id') : null;
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, $requestedBranchId);
        $reportType = is_string($request->query('report_type')) ? $request->query('report_type') : 'collections';

        return $this->reportService->exportXlsx($reportType, [
            ...$request->query(),
            'branch_ids' => $branchIds,
        ]);
    }

    public function exportReportPdf(Request $request): Response
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        $requestedBranchId = is_numeric($request->query('branch_id')) ? (int) $request->query('branch_id') : null;
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, $requestedBranchId);
        $reportType = is_string($request->query('report_type')) ? $request->query('report_type') : 'collections';

        return $this->reportService->exportPdf($reportType, [
            ...$request->query(),
            'branch_ids' => $branchIds,
        ]);
    }
}
