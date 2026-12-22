<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use App\Modules\Academic\Models\GradeLevel;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\EducationalSystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $academic_year_id
 * @property int $grade_level_id
 * @property int|null $educational_system_id
 * @property bool $is_open_for_admission
 * @property int|null $capacity
 */
class AcademicYearOpenGrade extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'academic_year_id',
        'grade_level_id',
        'educational_system_id',
        'is_open_for_admission',
        'capacity',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_open_for_admission' => 'boolean',
            'capacity' => 'integer',
        ];
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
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
}
