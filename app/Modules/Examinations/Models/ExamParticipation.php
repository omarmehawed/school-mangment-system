<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceExcuse;
use App\Modules\Examinations\Enums\ExamParticipationStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_id
 * @property int $student_id
 * @property int|null $student_enrollment_id
 * @property ExamParticipationStatus $status
 * @property string|null $reason
 * @property int|null $attendance_excuse_id
 * @property int|null $recorded_by
 * @property Carbon|null $recorded_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExamParticipation extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'exam_id',
        'student_id',
        'student_enrollment_id',
        'status',
        'reason',
        'attendance_excuse_id',
        'recorded_by',
        'recorded_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ExamParticipationStatus::class,
            'recorded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Exam, $this> */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<StudentEnrollment, $this> */
    public function studentEnrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class);
    }

    /** @return BelongsTo<AttendanceExcuse, $this> */
    public function attendanceExcuse(): BelongsTo
    {
        return $this->belongsTo(AttendanceExcuse::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
