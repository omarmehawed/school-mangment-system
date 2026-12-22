<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $parent_day_id
 * @property int $teacher_profile_id
 * @property int|null $student_id
 * @property int|null $guardian_id
 * @property string $start_time
 * @property string $end_time
 * @property string $status
 * @property string|null $notes
 */
class ParentDaySlot extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'parent_day_id',
        'teacher_profile_id',
        'student_id',
        'guardian_id',
        'start_time',
        'end_time',
        'status',
        'notes',
    ];

    /** @return BelongsTo<ParentDay, $this> */
    public function parentDay(): BelongsTo
    {
        return $this->belongsTo(ParentDay::class);
    }

    /** @return BelongsTo<TeacherProfile, $this> */
    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Guardian, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }
}
