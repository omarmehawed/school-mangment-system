<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Models;

use App\Models\User;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Timetable\Enums\ChangeRequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Inter-department schedule change request when a Department Head needs a period owned by another department.
 *
 * @property int $id
 * @property int $timetable_version_id
 * @property int $timetable_entry_id
 * @property int $requested_by
 * @property int|null $requesting_department_id
 * @property int|null $target_department_id
 * @property string $reason
 * @property int|null $suggested_day_of_week
 * @property int|null $suggested_period_id
 * @property ChangeRequestStatus $status
 * @property int|null $resolved_by
 * @property string|null $resolution_note
 * @property Carbon|null $resolved_at
 */
class TimetableChangeRequest extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'timetable_version_id',
        'timetable_entry_id',
        'requested_by',
        'requesting_department_id',
        'target_department_id',
        'reason',
        'suggested_day_of_week',
        'suggested_period_id',
        'status',
        'resolved_by',
        'resolution_note',
        'resolved_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'suggested_day_of_week' => 'integer',
            'status' => ChangeRequestStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<TimetableVersion, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(TimetableVersion::class, 'timetable_version_id');
    }

    /** @return BelongsTo<TimetableEntry, $this> */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(TimetableEntry::class, 'timetable_entry_id');
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /** @return BelongsTo<AcademicDepartment, $this> */
    public function requestingDepartment(): BelongsTo
    {
        return $this->belongsTo(AcademicDepartment::class, 'requesting_department_id');
    }

    /** @return BelongsTo<AcademicDepartment, $this> */
    public function targetDepartment(): BelongsTo
    {
        return $this->belongsTo(AcademicDepartment::class, 'target_department_id');
    }

    /** @return BelongsTo<TimetableTemplatePeriod, $this> */
    public function suggestedPeriod(): BelongsTo
    {
        return $this->belongsTo(TimetableTemplatePeriod::class, 'suggested_period_id');
    }
}
