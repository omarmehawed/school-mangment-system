<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Models;

use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Timetable\Enums\TeachingAssignmentRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $timetable_entry_id
 * @property int $teaching_assignment_id
 * @property int $teacher_profile_id
 * @property TeachingAssignmentRole $assignment_role
 */
class TimetableEntryTeacher extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'timetable_entry_id', 'teaching_assignment_id', 'teacher_profile_id', 'assignment_role',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'assignment_role' => TeachingAssignmentRole::class,
        ];
    }

    /** @return BelongsTo<TimetableEntry, $this> */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(TimetableEntry::class, 'timetable_entry_id');
    }

    /** @return BelongsTo<TeachingAssignment, $this> */
    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    /** @return BelongsTo<TeacherProfile, $this> */
    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class);
    }
}
