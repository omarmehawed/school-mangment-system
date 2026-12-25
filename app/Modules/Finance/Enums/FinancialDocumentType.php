<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

enum FinancialDocumentType: string
{
    case Receipt = 'receipt';
    case Invoice = 'invoice';
    case Statement = 'statement';
    case RefundNote = 'refund_note';
}
