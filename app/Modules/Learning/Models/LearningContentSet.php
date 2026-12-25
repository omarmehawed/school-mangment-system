<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Models\User;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\Subject;
use App\Modules\Learning\Enums\LearningSpaceStatus;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\EducationalSystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Shared authoring container for (subject, grade_level, optional educational_system, academic_year).
 *
 * @property int $id
 * @property int $subject_id
 * @property int $grade_level_id
 * @property int|null $educational_system_id
 * @property int $academic_year_id
 * @property int|null $curriculum_id
 * @property string $title
 * @property LearningSpaceStatus $status
 * @property int|null $created_by
 * @property int|null $updated_by
 */
class LearningContentSet extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'subject_id',
        'grade_level_id',
        'educational_system_id',
        'academic_year_id',
        'curriculum_id',
        'title',
        'status',
        'created_by',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => LearningSpaceStatus::class,
        ];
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

    /** @return BelongsTo<EducationalSystem, $this> */
    public function educationalSystem(): BelongsTo
    {
        return $this->belongsTo(EducationalSystem::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<Curriculum, $this> */
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class);
    }

    /** @return HasMany<LearningSpace, $this> */
    public function spaces(): HasMany
    {
        return $this->hasMany(LearningSpace::class);
    }

    /** @return HasMany<LearningUnit, $this> */
    public function units(): HasMany
    {
        return $this->hasMany(LearningUnit::class)->orderBy('display_order');
    }

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('display_order');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
