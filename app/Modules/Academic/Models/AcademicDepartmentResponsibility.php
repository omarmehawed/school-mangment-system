<?php

declare(strict_types=1);

namespace App\Modules\Academic\Models;

use App\Models\User;
use App\Modules\Staff\Models\TeacherProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $academic_department_id
 * @property string $title
 * @property string|null $description
 * @property int|null $assigned_teacher_id
 * @property int|null $assigned_user_id
 * @property int|null $created_by
 * @property Carbon|null $due_date
 * @property string $priority
 * @property string $status
 * @property Carbon|null $completed_at
 * @property string|null $notes
 */
class AcademicDepartmentResponsibility extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'academic_department_id',
        'title',
        'description',
        'assigned_teacher_id',
        'assigned_user_id',
        'created_by',
        'due_date',
        'priority',
        'status',
        'completed_at',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AcademicDepartment, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(AcademicDepartment::class, 'academic_department_id');
    }

    /** @return BelongsTo<TeacherProfile, $this> */
    public function assignedTeacher(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'assigned_teacher_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
