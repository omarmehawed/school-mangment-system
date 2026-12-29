<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Concerns\TracksActorAttribution;
use App\Models\User;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $student_financial_account_id
 * @property int|null $student_id
 * @property int|null $guardian_id
 * @property int|null $student_enrollment_id
 * @property int $academic_year_id
 * @property int $branch_id
 * @property int $billable_item_id
 * @property int|null $price_list_item_id
 * @property string $charge_number
 * @property string $source_type
 * @property string $source_id
 * @property string $description_en_snapshot
 * @property string $description_ar_snapshot
 * @property array<string, mixed>|null $price_snapshot
 * @property int $quantity
 * @property string $unit_amount
 * @property string $original_amount
 * @property string $discount_amount
 * @property string $waived_amount
 * @property string $tax_amount
 * @property string $final_amount
 * @property string $paid_amount
 * @property string $remaining_amount
 * @property string $currency_code
 * @property Carbon|null $due_date
 * @property ChargeStatus $status
 * @property array<string, mixed>|null $tax_metadata
 * @property int|null $created_by
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Charge extends Model
{
    use TracksActorAttribution;

    /** @var list<string> */
    protected $fillable = [
        'student_financial_account_id',
        'student_id',
        'guardian_id',
        'student_enrollment_id',
        'academic_year_id',
        'branch_id',
        'billable_item_id',
        'price_list_item_id',
        'charge_number',
        'source_type',
        'source_id',
        'description_en_snapshot',
        'description_ar_snapshot',
        'price_snapshot',
        'quantity',
        'unit_amount',
        'original_amount',
        'discount_amount',
        'waived_amount',
        'tax_amount',
        'final_amount',
        'paid_amount',
        'remaining_amount',
        'currency_code',
        'due_date',
        'status',
        'tax_metadata',
        'created_by',
        'confirmed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price_snapshot' => 'array',
            'quantity' => 'integer',
            'unit_amount' => 'decimal:2',
            'original_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'waived_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'final_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'due_date' => 'date',
            'status' => ChargeStatus::class,
            'tax_metadata' => 'array',
            'confirmed_at' => 'datetime',
        ];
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

    /** @return BelongsTo<StudentEnrollment, $this> */
    public function studentEnrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<BillableItem, $this> */
    public function billableItem(): BelongsTo
    {
        return $this->belongsTo(BillableItem::class);
    }

    /** @return BelongsTo<PriceListItem, $this> */
    public function priceListItem(): BelongsTo
    {
        return $this->belongsTo(PriceListItem::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<ChargeDiscount, $this> */
    public function discounts(): HasMany
    {
        return $this->hasMany(ChargeDiscount::class, 'charge_id');
    }

    /** @return HasMany<PaymentAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'charge_id');
    }

    /** @return HasMany<InvoiceItem, $this> */
    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'charge_id');
    }
}
