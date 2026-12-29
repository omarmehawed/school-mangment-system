<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Modules\SchoolSetup\Models\Branch;
use App\Shared\Traits\TracksActorAttribution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * School Operating Expense template / record (One-Time, Monthly, or Annual).
 *
 * @property int $id
 * @property int $branch_id
 * @property string $title
 * @property string $category
 * @property string $frequency
 * @property string $default_amount
 * @property int|null $due_day_of_month
 * @property int|null $due_month
 * @property bool $is_active
 * @property string|null $notes
 */
class SchoolExpense extends Model
{
    use SoftDeletes;
    use TracksActorAttribution;

    public const FREQ_ONE_TIME = 'one_time';

    public const FREQ_MONTHLY = 'monthly';

    public const FREQ_ANNUAL = 'annual';

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'title',
        'category',
        'frequency',
        'default_amount',
        'due_day_of_month',
        'due_month',
        'is_active',
        'notes',
        'created_by',
        'updated_by',
        'deleted_by',
        'voided_at',
        'voided_by',
        'void_reason',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'default_amount' => 'decimal:2',
            'due_day_of_month' => 'integer',
            'due_month' => 'integer',
            'is_active' => 'boolean',
            'voided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return HasMany<SchoolExpensePayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(SchoolExpensePayment::class, 'school_expense_id');
    }
}
