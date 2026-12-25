<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Learning\Enums\LearningSpaceStatus;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Delivery container for (school_class, subject, academic_year).
 * Teachers are NEVER stored here — always read from Phase 07 teaching_assignments.
 *
 * @property int $id
 * @property int $branch_id
 * @property int $academic_year_id
 * @property int|null $academic_term_id
 * @property int $school_class_id
 * @property int $subject_id
 * @property int $learning_content_set_id
 * @property LearningSpaceStatus $status
 * @property string|null $description
 * @property array<string, mixed>|null $settings
 */
class LearningSpace extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'academic_year_id',
        'academic_term_id',
        'school_class_id',
        'subject_id',
        'learning_content_set_id',
        'status',
        'description',
        'settings',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => LearningSpaceStatus::class,
            'settings' => 'array',
        ];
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

    /** @return BelongsTo<AcademicTerm, $this> */
    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<LearningContentSet, $this> */
    public function contentSet(): BelongsTo
    {
        return $this->belongsTo(LearningContentSet::class, 'learning_content_set_id');
    }

    /** @return HasMany<LessonPublication, $this> */
    public function lessonPublications(): HasMany
    {
        return $this->hasMany(LessonPublication::class);
    }

    /** @return HasMany<Homework, $this> */
    public function homework(): HasMany
    {
        return $this->hasMany(Homework::class);
    }
}
