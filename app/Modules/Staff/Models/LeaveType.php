<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name_en
 * @property string $name_ar
 * @property bool $is_paid
 * @property bool $requires_approval
 * @property bool $requires_attachment
 * @property bool $allow_negative_balance
 * @property int|null $max_days_per_request
 * @property float $annual_allowance_days
 * @property float $carry_over_days
 * @property list<string>|null $applicable_staff_types
 * @property string $status
 */
class LeaveType extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'code',
        'name_en',
        'name_ar',
        'is_paid',
        'requires_approval',
        'requires_attachment',
        'allow_negative_balance',
        'max_days_per_request',
        'annual_allowance_days',
        'carry_over_days',
        'applicable_staff_types',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_paid' => 'boolean',
            'requires_approval' => 'boolean',
            'requires_attachment' => 'boolean',
            'allow_negative_balance' => 'boolean',
            'max_days_per_request' => 'integer',
            'annual_allowance_days' => 'float',
            'carry_over_days' => 'float',
            'applicable_staff_types' => 'array',
        ];
    }

    /** @return HasMany<LeaveBalance, $this> */
    public function balances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    /** @return HasMany<LeaveRequest, $this> */
    public function requests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }
}
