<?php

declare(strict_types=1);

namespace App\Modules\Core\Enums;

enum FileCategory: string
{
    case TransferAttachment = 'transfer_attachments';
    case AdmissionDocument = 'admission_documents';
    case StudentDocument = 'student_documents';
    case FinancialDocument = 'financial_documents';
    case ExpenseReceipt = 'expense_receipts';
    case PosSlip = 'pos_slips';
    case LearningResource = 'learning_resources';
    case ConsentSignature = 'consent_signatures';
    case ExamEvidence = 'exam_evidence';

    /**
     * Allowed real (sniffed) MIME types per category.
     *
     * @return list<string>
     */
    public function allowedMimeTypes(): array
    {
        return match ($this) {
            self::ExpenseReceipt, self::PosSlip, self::ConsentSignature => [
                'image/jpeg',
                'image/png',
                'image/webp',
                'application/pdf',
            ],
            self::LearningResource => [
                'application/pdf',
                'image/jpeg',
                'image/png',
                'image/webp',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-powerpoint',
                'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'text/plain',
            ],
            default => [
                'application/pdf',
                'image/jpeg',
                'image/png',
                'image/webp',
            ],
        };
    }

    /**
     * Maximum file size in bytes.
     */
    public function maxBytes(): int
    {
        return match ($this) {
            self::LearningResource => 25 * 1024 * 1024,
            self::ExpenseReceipt, self::PosSlip, self::TransferAttachment => 5 * 1024 * 1024,
            default => 10 * 1024 * 1024,
        };
    }
}
