<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\Subject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Professional academic specialization for a teacher (NOT a teaching assignment).
 *
 * @property int $id
 * @property int $teacher_profile_id
 * @property int $subject_id
 * @property int|null $grade_level_id
 * @property int|null $educational_stage_id
 * @property int|null $experience_years
 * @property string|null $proficiency_level
 * @property bool $is_primary
 * @property string|null $notes
 */
class TeacherSubjectSpecialization extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'teacher_profile_id',
        'subject_id',
        'grade_level_id',
        'educational_stage_id',
        'experience_years',
        'proficiency_level',
        'is_primary',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'experience_years' => 'integer',
            'is_primary' => 'boolean',
        ];
    }

    /** @return BelongsTo<TeacherProfile, $this> */
    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class);
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<GradeLevel, $this> */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /** @return BelongsTo<EducationalStage, $this> */
    public function educationalStage(): BelongsTo
    {
        return $this->belongsTo(EducationalStage::class);
    }
}
