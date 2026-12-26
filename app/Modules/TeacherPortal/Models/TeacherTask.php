<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Models;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\TeacherPortal\Enums\TeacherTaskPriority;
use App\Modules\TeacherPortal\Enums\TeacherTaskStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Personal task belonging to a teacher in the Teacher Portal calendar & dashboard.
 *
 * @property int $id
 * @property int $teacher_user_id
 * @property int|null $employee_id
 * @property int|null $branch_id
 * @property int|null $academic_year_id
 * @property string $title
 * @property string|null $description
 * @property Carbon|null $due_date
 * @property TeacherTaskPriority $priority
 * @property TeacherTaskStatus $status
 * @property int|null $related_class_id
 * @property int|null $related_subject_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class TeacherTask extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'teacher_user_id',
        'employee_id',
        'branch_id',
        'academic_year_id',
        'title',
        'description',
        'due_date',
        'priority',
        'status',
        'related_class_id',
        'related_subject_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'priority' => TeacherTaskPriority::class,
            'status' => TeacherTaskStatus::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function teacherUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_user_id');
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'employee_id');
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
    public function relatedClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'related_class_id');
    }

    /** @return BelongsTo<Subject, $this> */
    public function relatedSubject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'related_subject_id');
    }
}
