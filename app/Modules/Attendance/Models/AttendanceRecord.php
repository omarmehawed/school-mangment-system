<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Models\User;
use App\Modules\Attendance\Enums\ExcuseStatus;
use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $attendance_session_id
 * @property int $student_id
 * @property int $student_enrollment_id
 * @property RecordedStatus $recorded_status
 * @property string|null $arrival_time
 * @property int|null $delay_minutes
 * @property bool $absent_from_period_flag
 * @property bool $daily_absent_conflict_flag
 * @property string|null $note
 * @property int|null $recorded_by
 * @property Carbon|null $recorded_at
 */
class AttendanceRecord extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'attendance_session_id',
        'student_id',
        'student_enrollment_id',
        'recorded_status',
        'arrival_time',
        'delay_minutes',
        'absent_from_period_flag',
        'daily_absent_conflict_flag',
        'note',
        'recorded_by',
        'recorded_at',
    ];

    /** @var list<string> */
    protected $appends = ['effective_status'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'recorded_status' => RecordedStatus::class,
            'delay_minutes' => 'integer',
            'absent_from_period_flag' => 'boolean',
            'daily_absent_conflict_flag' => 'boolean',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * Effective status is derived: an approved excuse yields "excused" WITHOUT mutating recorded_status.
     */
    public function getEffectiveStatusAttribute(): string
    {
        if ($this->relationLoaded('approvedExcuse')) {
            return $this->approvedExcuse !== null ? 'excused' : $this->recorded_status->value;
        }

        if ($this->relationLoaded('excuses')) {
            $hasApproved = $this->excuses->contains(
                static fn (AttendanceExcuse $excuse): bool => $excuse->status === ExcuseStatus::Approved
            );

            return $hasApproved ? 'excused' : $this->recorded_status->value;
        }

        $hasApproved = $this->excuses()->where('status', ExcuseStatus::Approved->value)->exists();

        return $hasApproved ? 'excused' : $this->recorded_status->value;
    }

    /** @return BelongsTo<AttendanceSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<StudentEnrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return HasMany<AttendanceExcuse, $this> */
    public function excuses(): HasMany
    {
        return $this->hasMany(AttendanceExcuse::class)->orderByDesc('id');
    }

    /** @return HasOne<AttendanceExcuse, $this> */
    public function approvedExcuse(): HasOne
    {
        return $this->hasOne(AttendanceExcuse::class)->where('status', ExcuseStatus::Approved->value);
    }
}
