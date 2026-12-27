<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;


use App\Concerns\TracksActorAttribution;
use App\Models\User;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $invoice_number
 * @property int $branch_id
 * @property int|null $student_financial_account_id
 * @property int|null $student_id
 * @property int|null $guardian_id
 * @property int $academic_year_id
 * @property string $billing_scope
 * @property Carbon $issue_date
 * @property Carbon|null $due_date
 * @property string $subtotal
 * @property string $discount_total
 * @property string $tax_total
 * @property string $total_amount
 * @property string $paid_amount
 * @property string $outstanding_amount
 * @property string $currency_code
 * @property InvoiceStatus $status
 * @property array<string, mixed>|null $snapshot
 * @property string|null $notes
 * @property int|null $issued_by
 * @property Carbon|null $issued_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Invoice extends Model
{
    use TracksActorAttribution;

    /** @var list<string> */
    protected $fillable = [
        'invoice_number',
        'branch_id',
        'student_financial_account_id',
        'student_id',
        'guardian_id',
        'academic_year_id',
        'billing_scope',
        'fee_pillar',
        'school_other_fee_id',
        'issue_date',
        'due_date',
        'subtotal',
        'discount_total',
        'tax_total',
        'total_amount',
        'paid_amount',
        'outstanding_amount',
        'currency_code',
        'payment_gateway_id',
        'allowed_online_methods',
        'status',
        'snapshot',
        'notes',
        'issued_by',
        'issued_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'outstanding_amount' => 'decimal:2',
            'status' => InvoiceStatus::class,
            'snapshot' => 'array',
            'issued_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<PaymentGateway, $this> */
    public function paymentGateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class, 'payment_gateway_id');
    }

    /** @return BelongsTo<SchoolOtherFee, $this> */
    public function schoolOtherFee(): BelongsTo
    {
        return $this->belongsTo(SchoolOtherFee::class, 'school_other_fee_id');
    }

    /** @return BelongsTo<StudentFinancialAccount, $this> */
    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(StudentFinancialAccount::class, 'student_financial_account_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Guardian, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /** @return HasMany<InvoiceItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id');
    }

    /** @return HasMany<InstallmentPlan, $this> */
    public function installmentPlans(): HasMany
    {
        return $this->hasMany(InstallmentPlan::class, 'invoice_id');
    }
}
