<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Models\User;
use App\Modules\Attendance\Enums\ExcuseStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $attendance_record_id
 * @property int $student_id
 * @property int $submitted_by
 * @property string $reason
 * @property string|null $attachment_path
 * @property string|null $attachment_mime
 * @property ExcuseStatus $status
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $review_note
 */
class AttendanceExcuse extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'attendance_record_id',
        'student_id',
        'submitted_by',
        'reason',
        'attachment_path',
        'attachment_mime',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ExcuseStatus::class,
            'reviewed_at' => 'datetime',
        ];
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
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
