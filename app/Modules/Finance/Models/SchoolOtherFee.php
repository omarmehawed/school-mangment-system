<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Shared\Traits\TracksActorAttribution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Pillar 3: Dynamic Other Fee (Mandatory or Optional with Expiry Date).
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
 * @property string|null $notes
 */
class SchoolOtherFee extends Model
{
    use SoftDeletes;
    use TracksActorAttribution;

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
        'notes',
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

    /** @return BelongsTo<PaymentGateway, $this> */
    public function gateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class, 'payment_gateway_id');
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'school_other_fee_id');
    }
}
