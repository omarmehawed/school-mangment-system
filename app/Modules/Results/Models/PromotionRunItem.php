<?php

declare(strict_types=1);

namespace App\Modules\Results\Models;

use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Results\Enums\PromotionDecision;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $promotion_run_id
 * @property int $student_id
 * @property int $from_enrollment_id
 * @property int $from_grade_level_id
 * @property int|null $to_grade_level_id
 * @property PromotionDecision $decision
 * @property bool $is_override
 * @property string|null $override_reason
 * @property int|null $target_enrollment_id
 * @property string|null $error_message
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PromotionRunItem extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'promotion_run_id',
        'student_id',
        'from_enrollment_id',
        'from_grade_level_id',
        'to_grade_level_id',
        'decision',
        'is_override',
        'override_reason',
        'target_enrollment_id',
        'error_message',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'decision' => PromotionDecision::class,
            'is_override' => 'boolean',
        ];
    }

    /** @return BelongsTo<PromotionRun, $this> */
    public function promotionRun(): BelongsTo
    {
        return $this->belongsTo(PromotionRun::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<StudentEnrollment, $this> */
    public function fromEnrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'from_enrollment_id');
    }

    /** @return BelongsTo<GradeLevel, $this> */
    public function fromGradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class, 'from_grade_level_id');
    }

    /** @return BelongsTo<GradeLevel, $this> */
    public function toGradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class, 'to_grade_level_id');
    }

    /** @return BelongsTo<StudentEnrollment, $this> */
    public function targetEnrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'target_enrollment_id');
    }
}
