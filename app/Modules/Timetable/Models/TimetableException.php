<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Models;

use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Timetable\Enums\ExceptionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $timetable_version_id
 * @property int $timetable_entry_id
 * @property Carbon $exception_date
 * @property ExceptionType $exception_type
 * @property int|null $replacement_classroom_id
 * @property int|null $replacement_period_id
 * @property string $reason
 * @property string $status
 * @property int|null $created_by
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 */
class TimetableException extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'timetable_version_id',
        'timetable_entry_id',
        'exception_date',
        'exception_type',
        'replacement_classroom_id',
        'replacement_period_id',
        'reason',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'exception_date' => 'date',
            'exception_type' => ExceptionType::class,
            'approved_at' => 'datetime',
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

    /** @return BelongsTo<Classroom, $this> */
    public function replacementClassroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'replacement_classroom_id');
    }

    /** @return BelongsTo<TimetableTemplatePeriod, $this> */
    public function replacementPeriod(): BelongsTo
    {
        return $this->belongsTo(TimetableTemplatePeriod::class, 'replacement_period_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
