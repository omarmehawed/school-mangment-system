<?php

declare(strict_types=1);

namespace App\Modules\Results\Models;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Results\Enums\ResultStatus;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\GradingPolicy;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_id
 * @property int $student_enrollment_id
 * @property int $subject_id
 * @property int $school_class_id
 * @property int $academic_year_id
 * @property int|null $academic_term_id
 * @property int $grading_policy_id
 * @property int $policy_version
 * @property int $version
 * @property bool $is_current
 * @property bool $is_dirty
 * @property array<string, mixed> $inputs_snapshot
 * @property array<string, mixed> $outputs_snapshot
 * @property string $final_score
 * @property string $max_score
 * @property string $percentage
 * @property string|null $grade_label
 * @property string|null $gpa_value
 * @property bool $passed
 * @property string|null $academic_decision
 * @property int|null $class_rank
 * @property ResultStatus $status
 * @property int|null $calculated_by
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property int|null $published_by
 * @property Carbon|null $published_at
 * @property string|null $withdrawn_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class SubjectResult extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'student_enrollment_id',
        'subject_id',
        'school_class_id',
        'academic_year_id',
        'academic_term_id',
        'grading_policy_id',
        'policy_version',
        'version',
        'is_current',
        'is_dirty',
        'inputs_snapshot',
        'outputs_snapshot',
        'final_score',
        'max_score',
        'percentage',
        'grade_label',
        'gpa_value',
        'passed',
        'academic_decision',
        'class_rank',
        'status',
        'calculated_by',
        'approved_by',
        'approved_at',
        'published_by',
        'published_at',
        'withdrawn_reason',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'policy_version' => 'integer',
            'version' => 'integer',
            'is_current' => 'boolean',
            'is_dirty' => 'boolean',
            'inputs_snapshot' => 'array',
            'outputs_snapshot' => 'array',
            'final_score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'percentage' => 'decimal:2',
            'gpa_value' => 'decimal:2',
            'passed' => 'boolean',
            'class_rank' => 'integer',
            'status' => ResultStatus::class,
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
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

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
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

    /** @return BelongsTo<GradingPolicy, $this> */
    public function gradingPolicy(): BelongsTo
    {
        return $this->belongsTo(GradingPolicy::class);
    }

    /** @return BelongsTo<User, $this> */
    public function calculatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'calculated_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return BelongsTo<User, $this> */
    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /** @return HasMany<GradeAppeal, $this> */
    public function gradeAppeals(): HasMany
    {
        return $this->hasMany(GradeAppeal::class);
    }
}
