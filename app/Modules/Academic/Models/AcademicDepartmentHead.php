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
 * @property int $teacher_profile_id
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 * @property bool $is_active
 * @property int|null $assigned_by
 * @property string|null $notes
 */
class AcademicDepartmentHead extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'academic_department_id',
        'teacher_profile_id',
        'started_at',
        'ended_at',
        'is_active',
        'assigned_by',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'started_at' => 'date',
            'ended_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<AcademicDepartment, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(AcademicDepartment::class, 'academic_department_id');
    }

    /** @return BelongsTo<TeacherProfile, $this> */
    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'teacher_profile_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
