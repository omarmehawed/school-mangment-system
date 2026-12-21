<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $staff_profile_id
 * @property int $leave_type_id
 * @property int $year
 * @property float $allocated_days
 * @property float $carried_over_days
 * @property float $used_days
 */
class LeaveBalance extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'staff_profile_id',
        'leave_type_id',
        'year',
        'allocated_days',
        'carried_over_days',
        'used_days',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'allocated_days' => 'float',
            'carried_over_days' => 'float',
            'used_days' => 'float',
        ];
    }

    public function remainingDays(): float
    {
        return round(($this->allocated_days + $this->carried_over_days) - $this->used_days, 1);
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }

    /** @return BelongsTo<LeaveType, $this> */
    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }
}
