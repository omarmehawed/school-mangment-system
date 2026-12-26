<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Enums\FinancialDocumentType;
use App\Modules\Finance\Models\FinancialDocument;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Students\Models\Student;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Http\Response;

final class FinancialDocumentPdfService
{
    public function __construct(
        private readonly ChromiumPdfService $pdfService,
    ) {}

    public function issueReceipt(PaymentTransaction $transaction, ?int $issuedBy = null, ?string $locale = null): FinancialDocument
    {
        $transaction->loadMissing(['financialAccount.student.enrollments.gradeLevel', 'financialAccount.student.enrollments.schoolClass', 'paymentMethod', 'allocations.charge', 'recorder:id,name', 'guardian']);
        $resolvedLocale = $locale ?? app()->getLocale();
        $docNumber = $this->nextDocumentNumber('RCP');
        $account = $transaction->financialAccount;
        $method = $transaction->paymentMethod;
        $student = $account?->student;
        $latestEnr = $student?->enrollments->sortByDesc('id')->first();
        $gradeClass = trim(implode(' / ', array_filter([
            $resolvedLocale === 'ar' ? ($latestEnr?->gradeLevel?->name_ar ?? $latestEnr?->gradeLevel?->name_en) : ($latestEnr?->gradeLevel?->name_en ?? $latestEnr?->gradeLevel?->name_ar),
            $resolvedLocale === 'ar' ? ($latestEnr?->schoolClass?->name_ar ?? $latestEnr?->schoolClass?->name_en) : ($latestEnr?->schoolClass?->name_en ?? $latestEnr?->schoolClass?->name_ar),
        ])));
        $guardian = $transaction->guardian;
        $guardianName = $guardian !== null
            ? trim(implode(' ', array_filter([$guardian->first_name_en ?? $guardian->first_name_ar, $guardian->last_name_en ?? $guardian->last_name_ar])))
            : null;

        $channel = $transaction->payment_channel
            ?? ($method?->code === 'cash_at_school' || $method?->requires_cash_drawer ? 'cash_at_school' : null)
            ?? ($method?->code === 'pos_visa_at_school' ? 'pos_visa_at_school' : null)
            ?? 'online_gateway';

        $snapshot = [
            'document_number' => $docNumber,
            'reference' => $transaction->reference,
            'provider_reference' => $transaction->provider_reference,
            'amount' => (string) $transaction->amount,
            'remaining_balance' => (string) ($account?->balance ?? '0.00'),
            'currency_code' => $transaction->currency_code,
            'status' => $transaction->status->value,
            'gateway_code' => $transaction->gateway_code,
            'payment_channel' => $channel,
            'pos_reference_number' => $transaction->pos_reference_number,
            'has_pos_slip' => ! empty($transaction->pos_receipt_path),
            'cashier_name' => $transaction->recorder?->name,
            'payment_method' => $method !== null ? $method->name_en : $transaction->gateway_code,
            'payment_method_ar' => $method !== null ? $method->name_ar : $transaction->gateway_code,
            'confirmed_at' => $transaction->confirmed_at !== null ? $transaction->confirmed_at->format('Y-m-d H:i') : now()->format('Y-m-d H:i'),
            'student_name' => $this->studentName($student),
            'student_number' => $student?->student_number,
            'grade_class' => $gradeClass !== '' ? $gradeClass : null,
            'guardian_name' => $guardianName !== '' ? $guardianName : null,
            'account_number' => $account !== null ? $account->account_number : '-',
            'allocations' => $transaction->allocations->map(static function ($a): array {
                $charge = $a->charge;

                return [
                    'charge_number' => $charge !== null ? $charge->charge_number : '-',
                    'description_en' => $charge !== null ? $charge->description_en_snapshot : '-',
                    'description_ar' => $charge !== null ? $charge->description_ar_snapshot : '-',
                    'amount' => (string) $a->amount,
                ];
            })->all(),
        ];

        return FinancialDocument::query()->create([
            'document_number' => $docNumber,
            'document_type' => FinancialDocumentType::Receipt,
            'branch_id' => $transaction->branch_id,
            'student_id' => $account?->student_id,
            'student_financial_account_id' => $transaction->student_financial_account_id,
            'guardian_id' => $transaction->guardian_id,
            'payment_transaction_id' => $transaction->id,
            'locale' => $resolvedLocale,
            'snapshot' => $snapshot,
            'sha256_hash' => hash('sha256', (string) json_encode($snapshot)),
            'issued_by' => $issuedBy,
            'issued_at' => now(),
        ]);
    }

    public function issueInvoiceDocument(Invoice $invoice, ?int $issuedBy = null, ?string $locale = null): FinancialDocument
    {
        $invoice->loadMissing(['student', 'items']);
        $resolvedLocale = $locale ?? app()->getLocale();
        $docNumber = $this->nextDocumentNumber('INV');

        $snapshot = [
            'document_number' => $docNumber,
            'invoice_number' => $invoice->invoice_number,
            'issue_date' => $invoice->issue_date->toDateString(),
            'due_date' => $invoice->due_date?->toDateString() ?? '-',
            'subtotal' => (string) $invoice->subtotal,
            'discount_total' => (string) $invoice->discount_total,
            'tax_total' => (string) $invoice->tax_total,
            'total_amount' => (string) $invoice->total_amount,
            'paid_amount' => (string) $invoice->paid_amount,
            'outstanding_amount' => (string) $invoice->outstanding_amount,
            'currency_code' => $invoice->currency_code,
            'status' => $invoice->status->value,
            'student_name' => $this->studentName($invoice->student),
            'notes' => $invoice->notes,
            'items' => $invoice->items->map(static fn ($item): array => [
                'description' => $item->description,
                'description_ar' => $item->description_ar ?? $item->description,
                'quantity' => $item->quantity,
                'unit_price' => (string) $item->unit_price,
                'discount_amount' => (string) $item->discount_amount,
                'line_total' => (string) $item->line_total,
            ])->all(),
        ];

        return FinancialDocument::query()->create([
            'document_number' => $docNumber,
            'document_type' => FinancialDocumentType::Invoice,
            'branch_id' => $invoice->branch_id,
            'student_id' => $invoice->student_id,
            'student_financial_account_id' => $invoice->student_financial_account_id,
            'guardian_id' => $invoice->guardian_id,
            'invoice_id' => $invoice->id,
            'locale' => $resolvedLocale,
            'snapshot' => $snapshot,
            'sha256_hash' => hash('sha256', (string) json_encode($snapshot)),
            'issued_by' => $issuedBy,
            'issued_at' => now(),
        ]);
    }

    public function issueStatement(StudentFinancialAccount $account, ?int $issuedBy = null, ?string $locale = null): FinancialDocument
    {
        $account->loadMissing(['student', 'charges', 'paymentTransactions']);
        $resolvedLocale = $locale ?? app()->getLocale();
        $docNumber = $this->nextDocumentNumber('STM');

        $snapshot = [
            'document_number' => $docNumber,
            'account_number' => $account->account_number,
            'student_name' => $this->studentName($account->student),
            'currency_code' => $account->currency_code,
            'total_charged' => (string) $account->total_charged,
            'total_discounted' => (string) $account->total_discounted,
            'total_paid' => (string) $account->total_paid,
            'total_refunded' => (string) $account->total_refunded,
            'balance' => (string) $account->balance,
            'charges' => $account->charges->map(static fn ($c): array => [
                'charge_number' => $c->charge_number,
                'description_en' => $c->description_en_snapshot,
                'description_ar' => $c->description_ar_snapshot,
                'final_amount' => (string) $c->final_amount,
                'paid_amount' => (string) $c->paid_amount,
                'remaining_amount' => (string) $c->remaining_amount,
                'status' => $c->status->value,
            ])->all(),
        ];

        return FinancialDocument::query()->create([
            'document_number' => $docNumber,
            'document_type' => FinancialDocumentType::Statement,
            'branch_id' => $account->branch_id,
            'student_id' => $account->student_id,
            'student_financial_account_id' => $account->id,
            'guardian_id' => $account->primary_payer_guardian_id,
            'locale' => $resolvedLocale,
            'snapshot' => $snapshot,
            'sha256_hash' => hash('sha256', (string) json_encode($snapshot)),
            'issued_by' => $issuedBy,
            'issued_at' => now(),
        ]);
    }

    public function issueRefundNote(Refund $refund, ?int $issuedBy = null, ?string $locale = null): FinancialDocument
    {
        $refund->loadMissing(['transaction', 'financialAccount.student']);
        $resolvedLocale = $locale ?? app()->getLocale();
        $docNumber = $this->nextDocumentNumber('RFN');
        $tx = $refund->transaction;
        $account = $refund->financialAccount;

        $snapshot = [
            'document_number' => $docNumber,
            'refund_number' => $refund->refund_number,
            'payment_reference' => $tx !== null ? $tx->reference : '-',
            'student_name' => $this->studentName($account?->student),
            'amount' => (string) $refund->amount,
            'currency_code' => $refund->currency_code,
            'refund_type' => $refund->refund_type,
            'refund_method' => $refund->refund_method,
            'reason' => $refund->reason,
            'status' => $refund->status->value,
            'completed_at' => $refund->completed_at !== null ? $refund->completed_at->format('Y-m-d H:i') : now()->format('Y-m-d H:i'),
        ];

        return FinancialDocument::query()->create([
            'document_number' => $docNumber,
            'document_type' => FinancialDocumentType::RefundNote,
            'branch_id' => $refund->branch_id,
            'student_id' => $account?->student_id,
            'student_financial_account_id' => $refund->student_financial_account_id,
            'payment_transaction_id' => $refund->payment_transaction_id,
            'refund_id' => $refund->id,
            'locale' => $resolvedLocale,
            'snapshot' => $snapshot,
            'sha256_hash' => hash('sha256', (string) json_encode($snapshot)),
            'issued_by' => $issuedBy,
            'issued_at' => now(),
        ]);
    }

    public function downloadDocument(FinancialDocument $document, bool $inline = true): Response
    {
        $view = match ($document->document_type) {
            FinancialDocumentType::Receipt => 'pdf.finance.receipt',
            FinancialDocumentType::Invoice => 'pdf.finance.invoice',
            FinancialDocumentType::Statement => 'pdf.finance.statement',
            FinancialDocumentType::RefundNote => 'pdf.finance.refund-note',
        };

        $locale = $document->locale !== '' ? $document->locale : app()->getLocale();
        $isAr = $locale === 'ar';

        $title = match ($document->document_type) {
            FinancialDocumentType::Receipt => $isAr ? 'إيصال استلام مالي' : 'Official Payment Receipt',
            FinancialDocumentType::Invoice => $isAr ? 'فاتورة رسوم دراسية' : 'Tuition & Fees Invoice',
            FinancialDocumentType::Statement => $isAr ? 'كشف حساب مالي للطالب' : 'Student Financial Statement',
            FinancialDocumentType::RefundNote => $isAr ? 'إشعار استرداد مالي' : 'Official Refund Note',
        };

        return $this->pdfService->downloadView(
            $view,
            [
                'locale' => $locale,
                'dir' => $isAr ? 'rtl' : 'ltr',
                'title' => $title,
                'document' => $document,
                'snapshot' => $document->snapshot ?? [],
            ],
            $document->document_number.'.pdf',
            $inline
        );
    }

    private function studentName(?Student $student): string
    {
        if ($student === null) {
            return '-';
        }

        $name = trim(($student->first_name_en ?? $student->first_name ?? '').' '.($student->last_name_en ?? $student->last_name ?? ''));

        return $name !== '' ? $name : '-';
    }

    private function nextDocumentNumber(string $typePrefix): string
    {
        $next = (int) FinancialDocument::query()->max('id') + 1;

        return sprintf('DOC-%s-%s-%06d', $typePrefix, now()->format('Y'), $next);
    }
}
