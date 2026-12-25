<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Attendance\Enums\SupervisionReason;
use App\Modules\Attendance\Enums\SupervisionStatus;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\StudentAffairs\Models\BehavioralIncident;
use App\Modules\Timetable\Models\TimetableEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $school_class_id
 * @property Carbon $session_date
 * @property int|null $timetable_entry_id
 * @property int $supervisor_user_id
 * @property SupervisionReason $reason
 * @property string|null $reason_note
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 * @property SupervisionStatus $status
 * @property int|null $handed_over_to_user_id
 * @property string|null $handover_note
 * @property int|null $behavioral_incident_id
 */
class ClassSupervisionSession extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'school_class_id',
        'session_date',
        'timetable_entry_id',
        'supervisor_user_id',
        'reason',
        'reason_note',
        'started_at',
        'ended_at',
        'status',
        'handed_over_to_user_id',
        'handover_note',
        'behavioral_incident_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'reason' => SupervisionReason::class,
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'status' => SupervisionStatus::class,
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

    /** @return BelongsTo<TimetableEntry, $this> */
    public function timetableEntry(): BelongsTo
    {
        return $this->belongsTo(TimetableEntry::class);
    }

    /** @return BelongsTo<User, $this> */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function handedOverTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_over_to_user_id');
    }

    /** @return BelongsTo<BehavioralIncident, $this> */
    public function behavioralIncident(): BelongsTo
    {
        return $this->belongsTo(BehavioralIncident::class);
    }
}
