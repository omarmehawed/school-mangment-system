<?php

declare(strict_types=1);

namespace App\Modules\Academic\Models;

use App\Modules\Academic\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name_ar
 * @property string $name_en
 * @property string $code
 * @property string|null $description
 * @property int $educational_stage_id
 * @property int $grade_level_id
 * @property int $subject_id
 * @property string|null $education_system_reference
 * @property RecordStatus $status
 */
class Curriculum extends Model
{
    protected $table = 'curricula';

    /** @var list<string> */
    protected $fillable = [
        'name_ar', 'name_en', 'code', 'description',
        'educational_stage_id', 'grade_level_id', 'subject_id',
        'education_system_reference', 'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => RecordStatus::class];
    }

    /** @return BelongsTo<EducationalStage, $this> */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(EducationalStage::class, 'educational_stage_id');
    }

    /** @return BelongsTo<GradeLevel, $this> */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return HasMany<CurriculumVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(CurriculumVersion::class)->latest('effective_from');
    }
}
