<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only audit log of seat allocation, reallocation, and removal events.
 *
 * @property int $id
 * @property int|null $exam_seat_allocation_id
 * @property int $exam_id
 * @property int $student_id
 * @property string $event_type
 * @property int|null $from_committee_id
 * @property int|null $to_committee_id
 * @property int|null $from_classroom_id
 * @property int|null $to_classroom_id
 * @property string|null $from_seat_number
 * @property string|null $to_seat_number
 * @property string|null $reason
 * @property int|null $actor_id
 * @property Carbon|null $created_at
 */
class ExamSeatAllocationEvent extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'exam_seat_allocation_id',
        'exam_id',
        'student_id',
        'event_type',
        'from_committee_id',
        'to_committee_id',
        'from_classroom_id',
        'to_classroom_id',
        'from_seat_number',
        'to_seat_number',
        'reason',
        'actor_id',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ExamSeatAllocation, $this> */
    public function seatAllocation(): BelongsTo
    {
        return $this->belongsTo(ExamSeatAllocation::class, 'exam_seat_allocation_id');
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

    /** @return BelongsTo<ExamCommittee, $this> */
    public function fromCommittee(): BelongsTo
    {
        return $this->belongsTo(ExamCommittee::class, 'from_committee_id');
    }

    /** @return BelongsTo<ExamCommittee, $this> */
    public function toCommittee(): BelongsTo
    {
        return $this->belongsTo(ExamCommittee::class, 'to_committee_id');
    }

    /** @return BelongsTo<Classroom, $this> */
    public function fromClassroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'from_classroom_id');
    }

    /** @return BelongsTo<Classroom, $this> */
    public function toClassroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'to_classroom_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
