<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Attendance\Enums\SessionStatus;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Timetable\Models\TimetableEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $academic_year_id
 * @property int $school_class_id
 * @property Carbon $session_date
 * @property SessionType $session_type
 * @property int|null $timetable_entry_id
 * @property int|null $subject_id
 * @property int|null $recorded_by
 * @property SessionStatus $status
 * @property Carbon|null $submitted_at
 * @property int|null $submitted_by
 * @property Carbon|null $approved_at
 * @property int|null $approved_by
 * @property Carbon|null $locked_at
 * @property int|null $locked_by
 * @property string|null $calendar_override_reason
 * @property int $reopen_count
 * @property string|null $notes
 */
class AttendanceSession extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'academic_year_id',
        'school_class_id',
        'session_date',
        'session_type',
        'timetable_entry_id',
        'subject_id',
        'recorded_by',
        'status',
        'submitted_at',
        'submitted_by',
        'approved_at',
        'approved_by',
        'locked_at',
        'locked_by',
        'calendar_override_reason',
        'reopen_count',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'session_type' => SessionType::class,
            'status' => SessionStatus::class,
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'locked_at' => 'datetime',
            'reopen_count' => 'integer',
        ];
    }

    public function isEditableDirectly(): bool
    {
        return in_array($this->status, [SessionStatus::Open, SessionStatus::Submitted], true);
    }

    public function isLocked(): bool
    {
        return $this->status === SessionStatus::Locked;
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

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return BelongsTo<User, $this> */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return BelongsTo<User, $this> */
    public function locker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    /** @return HasMany<AttendanceRecord, $this> */
    public function records(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    /** @return HasMany<AttendanceSessionReopen, $this> */
    public function reopens(): HasMany
    {
        return $this->hasMany(AttendanceSessionReopen::class)->orderByDesc('id');
    }

    /** @return HasMany<AttendanceHandover, $this> */
    public function handovers(): HasMany
    {
        return $this->hasMany(AttendanceHandover::class)->orderByDesc('id');
    }

    /** @return HasMany<AttendanceCorrection, $this> */
    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class)->orderByDesc('id');
    }
}
