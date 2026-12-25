<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_id
 * @property int $exam_committee_id
 * @property int $classroom_id
 * @property int $student_id
 * @property string $seat_number
 * @property int|null $allocated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExamSeatAllocation extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'exam_id',
        'exam_committee_id',
        'classroom_id',
        'student_id',
        'seat_number',
        'allocated_by',
    ];

    /** @return BelongsTo<Exam, $this> */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /** @return BelongsTo<ExamCommittee, $this> */
    public function committee(): BelongsTo
    {
        return $this->belongsTo(ExamCommittee::class, 'exam_committee_id');
    }

    /** @return BelongsTo<Classroom, $this> */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function allocator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_by');
    }

    /** @return HasMany<ExamSeatAllocationEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(ExamSeatAllocationEvent::class);
    }
}
