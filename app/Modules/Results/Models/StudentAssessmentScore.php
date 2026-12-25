<?php

declare(strict_types=1);

namespace App\Modules\Results\Models;

use App\Models\User;
use App\Modules\Academic\Models\Subject;
use App\Modules\Results\Enums\AssessmentScoreSource;
use App\Modules\Results\Enums\AssessmentScoreStatus;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\GradingComponent;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_id
 * @property int $student_enrollment_id
 * @property int $subject_id
 * @property int $academic_year_id
 * @property int|null $academic_term_id
 * @property int $grading_component_id
 * @property AssessmentScoreSource $source_type
 * @property string $source_ref
 * @property string|null $score
 * @property string $max_score
 * @property AssessmentScoreStatus $status
 * @property int|null $entered_by
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class StudentAssessmentScore extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'student_enrollment_id',
        'subject_id',
        'academic_year_id',
        'academic_term_id',
        'grading_component_id',
        'source_type',
        'source_ref',
        'score',
        'max_score',
        'status',
        'entered_by',
        'approved_by',
        'approved_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'source_type' => AssessmentScoreSource::class,
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'status' => AssessmentScoreStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<StudentEnrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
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

    /** @return BelongsTo<GradingComponent, $this> */
    public function gradingComponent(): BelongsTo
    {
        return $this->belongsTo(GradingComponent::class);
    }

    /** @return BelongsTo<User, $this> */
    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
