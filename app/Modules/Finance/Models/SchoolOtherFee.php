<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Models\User;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Dynamic "Other Fee" (Pillar 3) — supports both Mandatory and Optional (with expiry date)
 * fees with zero hardcoded fee names.
 *
 * @property int $id
 * @property int|null $branch_id
 * @property int $academic_year_id
 * @property int|null $billable_item_id
 * @property string $name_en
 * @property string $name_ar
 * @property string $amount
 * @property string $currency_code
 * @property string $obligation_type
 * @property Carbon|null $expires_at
 * @property string $target_scope
 * @property array<int, int>|null $target_ids
 * @property int|null $payment_gateway_id
 * @property string $allowed_online_methods
 * @property string $status
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $deleted_by
 */
class SchoolOtherFee extends Model
{
    use SoftDeletes;

    public const OBLIGATION_MANDATORY = 'mandatory';

    public const OBLIGATION_OPTIONAL = 'optional';

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'academic_year_id',
        'billable_item_id',
        'name_en',
        'name_ar',
        'amount',
        'currency_code',
        'obligation_type',
        'expires_at',
        'target_scope',
        'target_ids',
        'payment_gateway_id',
        'allowed_online_methods',
        'status',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'target_ids' => 'array',
        ];
    }

    public function isExpired(): bool
    {
        return $this->obligation_type === self::OBLIGATION_OPTIONAL
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }

    public function appliesToStudent(int $studentId, ?int $gradeLevelId): bool
    {
        if ($this->target_scope === 'all_grades') {
            return true;
        }
        $ids = array_map(static fn ($v): int => (int) $v, is_array($this->target_ids) ? $this->target_ids : []);
        if ($this->target_scope === 'specific_grades') {
            return $gradeLevelId !== null && in_array($gradeLevelId, $ids, true);
        }
        if ($this->target_scope === 'specific_students') {
            return in_array($studentId, $ids, true);
        }

        return false;
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<BillableItem, $this> */
    public function billableItem(): BelongsTo
    {
        return $this->belongsTo(BillableItem::class);
    }

    /** @return BelongsTo<PaymentGateway, $this> */
    public function paymentGateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class, 'payment_gateway_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return BelongsTo<User, $this> */
    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
