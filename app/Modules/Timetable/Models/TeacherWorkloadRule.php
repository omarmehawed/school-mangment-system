<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Models;

use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Staff\Models\TeacherProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $teacher_profile_id
 * @property int|null $academic_year_id
 * @property int $max_periods_per_day
 * @property int $max_periods_per_week
 * @property int $max_consecutive_periods
 * @property int|null $max_daily_teaching_minutes
 * @property int $min_break_minutes
 * @property int $min_branch_travel_minutes
 * @property string|null $notes
 */
class TeacherWorkloadRule extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'teacher_profile_id',
        'academic_year_id',
        'max_periods_per_day',
        'max_periods_per_week',
        'max_consecutive_periods',
        'max_daily_teaching_minutes',
        'min_break_minutes',
        'min_branch_travel_minutes',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'max_periods_per_day' => 'integer',
            'max_periods_per_week' => 'integer',
            'max_consecutive_periods' => 'integer',
            'max_daily_teaching_minutes' => 'integer',
            'min_break_minutes' => 'integer',
            'min_branch_travel_minutes' => 'integer',
        ];
    }

    /** @return BelongsTo<TeacherProfile, $this> */
    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
