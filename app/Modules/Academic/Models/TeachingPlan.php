<?php

declare(strict_types=1);

namespace App\Modules\Academic\Models;

use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $academic_year_id
 * @property int $branch_id
 * @property int $grade_level_id
 * @property int $subject_offering_id
 * @property int $curriculum_version_id
 * @property string $title
 * @property string|null $description
 * @property string $status
 */
class TeachingPlan extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'academic_year_id', 'branch_id', 'grade_level_id',
        'subject_offering_id', 'curriculum_version_id',
        'title', 'description', 'status',
    ];

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<GradeLevel, $this> */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /** @return BelongsTo<SubjectOffering, $this> */
    public function subjectOffering(): BelongsTo
    {
        return $this->belongsTo(SubjectOffering::class);
    }

    /** @return BelongsTo<CurriculumVersion, $this> */
    public function curriculumVersion(): BelongsTo
    {
        return $this->belongsTo(CurriculumVersion::class);
    }

    /** @return HasMany<TeachingPlanItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(TeachingPlanItem::class)->orderBy('sequence_number');
    }
}
