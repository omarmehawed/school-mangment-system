<?php

declare(strict_types=1);

namespace App\Modules\Academic\Models;


use App\Concerns\TracksActorAttribution;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\EducationalSystem;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Academic Class / Section (student group — NOT a physical classroom).
 *
 * @property int $id
 * @property int $academic_year_id
 * @property int $branch_id
 * @property int $grade_level_id
 * @property string $name_ar
 * @property string $name_en
 * @property string $code
 * @property string $section_name
 * @property int $capacity
 * @property string|null $notes
 * @property RecordStatus $status
 */
class SchoolClass extends Model
{
    use TracksActorAttribution;

    /** @var list<string> */
    protected $fillable = [
        'academic_year_id', 'branch_id', 'grade_level_id', 'educational_system_id', 'classroom_id',
        'name_ar', 'name_en', 'code', 'section_name',
        'capacity', 'notes', 'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'status' => RecordStatus::class,
        ];
    }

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

    /** @return BelongsTo<EducationalSystem, $this> */
    public function educationalSystem(): BelongsTo
    {
        return $this->belongsTo(EducationalSystem::class);
    }

    /** @return BelongsTo<Classroom, $this> */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /** @return HasMany<StudentEnrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'school_class_id');
    }
}
