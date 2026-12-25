<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Materialized per-class daily attendance summary (Addendum v2 §1.6) for fast dashboards & day-closing.
 *
 * @property int $id
 * @property int $branch_id
 * @property int $school_class_id
 * @property Carbon $summary_date
 * @property int $expected
 * @property int $present
 * @property int $absent
 * @property int $late
 * @property int $excused
 * @property int $not_recorded
 * @property int $left_early
 * @property bool $is_day_closed
 * @property int|null $closed_by
 * @property Carbon|null $closed_at
 */
class AttendanceDailySummary extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'school_class_id',
        'summary_date',
        'expected',
        'present',
        'absent',
        'late',
        'excused',
        'not_recorded',
        'left_early',
        'is_day_closed',
        'closed_by',
        'closed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'summary_date' => 'date',
            'expected' => 'integer',
            'present' => 'integer',
            'absent' => 'integer',
            'late' => 'integer',
            'excused' => 'integer',
            'not_recorded' => 'integer',
            'left_early' => 'integer',
            'is_day_closed' => 'boolean',
            'closed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<User, $this> */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
