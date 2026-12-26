<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Examinations\Enums\ExamDeliveryMode;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Enums\ExamScoringRule;
use App\Modules\Examinations\Enums\GradingLifecycleStatus;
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
 * @property string $code
 * @property int $exam_type_id
 * @property int|null $exam_period_id
 * @property int $branch_id
 * @property int $academic_year_id
 * @property int|null $academic_term_id
 * @property int $subject_id
 * @property int $grade_level_id
 * @property string $title
 * @property string $max_score
 * @property string $pass_mark
 * @property int $duration_minutes
 * @property Carbon|null $window_start_at
 * @property Carbon|null $window_end_at
 * @property ExamDeliveryMode $delivery_mode
 * @property int $attempts_allowed
 * @property ExamScoringRule $scoring_rule
 * @property string|null $instructions
 * @property bool $shuffle_questions
 * @property bool $shuffle_options
 * @property bool $fullscreen_required
 * @property bool $copy_paste_restricted
 * @property bool $warnings_enabled
 * @property int $max_warnings
 * @property string $warning_action
 * @property ExamLifecycleStatus $status
 * @property GradingLifecycleStatus $grading_status
 * @property Carbon|null $published_at
 * @property int|null $published_by
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Exam extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'code',
        'exam_type_id',
        'exam_period_id',
        'branch_id',
        'academic_year_id',
        'academic_term_id',
        'subject_id',
        'grade_level_id',
        'title',
        'max_score',
        'pass_mark',
        'duration_minutes',
        'window_start_at',
        'window_end_at',
        'delivery_mode',
        'attempts_allowed',
        'scoring_rule',
        'instructions',
        'shuffle_questions',
        'shuffle_options',
        'fullscreen_required',
        'copy_paste_restricted',
        'warnings_enabled',
        'max_warnings',
        'warning_action',
        'status',
        'grading_status',
        'published_at',
        'published_by',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'max_score' => 'decimal:2',
            'pass_mark' => 'decimal:2',
            'duration_minutes' => 'integer',
            'window_start_at' => 'datetime',
            'window_end_at' => 'datetime',
            'delivery_mode' => ExamDeliveryMode::class,
            'attempts_allowed' => 'integer',
            'scoring_rule' => ExamScoringRule::class,
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'fullscreen_required' => 'boolean',
            'copy_paste_restricted' => 'boolean',
            'warnings_enabled' => 'boolean',
            'max_warnings' => 'integer',
            'status' => ExamLifecycleStatus::class,
            'grading_status' => GradingLifecycleStatus::class,
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ExamType, $this> */
    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class);
    }

    /** @return BelongsTo<ExamPeriod, $this> */
    public function examPeriod(): BelongsTo
    {
        return $this->belongsTo(ExamPeriod::class);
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

    /** @return BelongsTo<User, $this> */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsToMany<SchoolClass, $this> */
    public function targetClasses(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'exam_target_classes', 'exam_id', 'school_class_id')
            ->withTimestamps();
    }

    /** @return HasMany<ExamStateHistory, $this> */
    public function stateHistories(): HasMany
    {
        return $this->hasMany(ExamStateHistory::class);
    }

    /** @return HasMany<ExamParticipation, $this> */
    public function participations(): HasMany
    {
        return $this->hasMany(ExamParticipation::class);
    }

    /** @return HasMany<ExamPaper, $this> */
    public function papers(): HasMany
    {
        return $this->hasMany(ExamPaper::class);
    }

    /** @return HasMany<ExamPaperVersion, $this> */
    public function paperVersions(): HasMany
    {
        return $this->hasMany(ExamPaperVersion::class);
    }

    /** @return HasMany<ExamSeatAllocation, $this> */
    public function seatAllocations(): HasMany
    {
        return $this->hasMany(ExamSeatAllocation::class);
    }

    /** @return HasMany<ExamInvigilatorAssignment, $this> */
    public function invigilatorAssignments(): HasMany
    {
        return $this->hasMany(ExamInvigilatorAssignment::class);
    }

    /** @return HasMany<ExamScore, $this> */
    public function scores(): HasMany
    {
        return $this->hasMany(ExamScore::class);
    }

    /** @return HasMany<ExamIncident, $this> */
    public function incidents(): HasMany
    {
        return $this->hasMany(ExamIncident::class);
    }

    /** @return HasMany<ExamAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }
}
