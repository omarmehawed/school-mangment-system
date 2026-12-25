<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Examinations\Enums\ExamPeriodStatus;
use App\Modules\Examinations\Enums\TimetableBehavior;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $academic_year_id
 * @property int|null $academic_term_id
 * @property string $name_en
 * @property string $name_ar
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property TimetableBehavior $timetable_behavior
 * @property ExamPeriodStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExamPeriod extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'academic_year_id',
        'academic_term_id',
        'name_en',
        'name_ar',
        'start_date',
        'end_date',
        'timetable_behavior',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'timetable_behavior' => TimetableBehavior::class,
            'status' => ExamPeriodStatus::class,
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

    /** @return BelongsToMany<GradeLevel, $this> */
    public function gradeLevels(): BelongsToMany
    {
        return $this->belongsToMany(GradeLevel::class, 'exam_period_grade_levels', 'exam_period_id', 'grade_level_id')
            ->withTimestamps();
    }

    /** @return HasMany<Exam, $this> */
    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    /** @return HasMany<ExamCommittee, $this> */
    public function committees(): HasMany
    {
        return $this->hasMany(ExamCommittee::class);
    }
}
