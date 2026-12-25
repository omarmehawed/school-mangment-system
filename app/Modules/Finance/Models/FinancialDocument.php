<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Models\User;
use App\Modules\Finance\Enums\FinancialDocumentType;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only sequential financial document (D12).
 *
 * @property int $id
 * @property string $document_number
 * @property FinancialDocumentType $document_type
 * @property int|null $branch_id
 * @property int|null $student_id
 * @property int|null $student_financial_account_id
 * @property int|null $guardian_id
 * @property int|null $payment_transaction_id
 * @property int|null $invoice_id
 * @property int|null $refund_id
 * @property string $locale
 * @property array<string, mixed>|null $snapshot
 * @property string|null $pdf_path
 * @property string|null $sha256_hash
 * @property int|null $issued_by
 * @property Carbon $issued_at
 * @property Carbon|null $created_at
 */
class FinancialDocument extends Model
{
    public const null UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'document_number',
        'document_type',
        'branch_id',
        'student_id',
        'student_financial_account_id',
        'guardian_id',
        'payment_transaction_id',
        'invoice_id',
        'refund_id',
        'locale',
        'snapshot',
        'pdf_path',
        'sha256_hash',
        'issued_by',
        'issued_at',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'document_type' => FinancialDocumentType::class,
            'snapshot' => 'array',
            'issued_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<StudentFinancialAccount, $this> */
    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(StudentFinancialAccount::class, 'student_financial_account_id');
    }

    /** @return BelongsTo<Guardian, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /** @return BelongsTo<PaymentTransaction, $this> */
    public function paymentTransaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return BelongsTo<Refund, $this> */
    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class);
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
