<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Models\User;
use App\Modules\Attendance\Enums\CorrectionStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only correction request & decision history for locked attendance sessions.
 *
 * @property int $id
 * @property int $attendance_session_id
 * @property int|null $attendance_record_id
 * @property int $student_id
 * @property array<string, mixed>|null $original_value
 * @property array<string, mixed> $requested_value
 * @property string $reason
 * @property int $requested_by
 * @property CorrectionStatus $status
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $review_note
 */
class AttendanceCorrection extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'attendance_session_id',
        'attendance_record_id',
        'student_id',
        'original_value',
        'requested_value',
        'reason',
        'requested_by',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'original_value' => 'array',
            'requested_value' => 'array',
            'status' => CorrectionStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AttendanceSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    /** @return BelongsTo<AttendanceRecord, $this> */
    public function record(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class, 'attendance_record_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
