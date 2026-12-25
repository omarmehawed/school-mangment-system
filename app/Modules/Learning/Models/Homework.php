<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\HomeworkSubmissionType;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $learning_space_id
 * @property int $school_class_id
 * @property int $subject_id
 * @property int $academic_year_id
 * @property int|null $academic_term_id
 * @property int|null $learning_unit_id
 * @property int|null $lesson_id
 * @property string|null $homework_group_id
 * @property string $title
 * @property string|null $instructions
 * @property CarbonInterface|null $assigned_at
 * @property CarbonInterface|null $due_at
 * @property string|null $max_score
 * @property HomeworkSubmissionType $submission_type
 * @property bool $allow_late
 * @property string|null $late_penalty_percent
 * @property int $max_attempts
 * @property HomeworkStatus $status
 * @property int|null $published_by
 * @property CarbonInterface|null $published_at
 * @property string $show_answers_after
 * @property CarbonInterface|null $grades_released_at
 * @property int|null $created_by
 */
class Homework extends Model
{
    protected $table = 'homework';

    /** @var list<string> */
    protected $fillable = [
        'learning_space_id',
        'school_class_id',
        'subject_id',
        'academic_year_id',
        'academic_term_id',
        'learning_unit_id',
        'lesson_id',
        'homework_group_id',
        'title',
        'instructions',
        'assigned_at',
        'due_at',
        'max_score',
        'submission_type',
        'allow_late',
        'late_penalty_percent',
        'max_attempts',
        'status',
        'published_by',
        'published_at',
        'show_answers_after',
        'grades_released_at',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'due_at' => 'datetime',
            'max_score' => 'decimal:2',
            'submission_type' => HomeworkSubmissionType::class,
            'allow_late' => 'boolean',
            'late_penalty_percent' => 'decimal:2',
            'max_attempts' => 'integer',
            'status' => HomeworkStatus::class,
            'published_at' => 'datetime',
            'grades_released_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<LearningSpace, $this> */
    public function learningSpace(): BelongsTo
    {
        return $this->belongsTo(LearningSpace::class);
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

    /** @return BelongsTo<LearningUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(LearningUnit::class, 'learning_unit_id');
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /** @return BelongsToMany<Question, $this> */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'homework_questions')
            ->withPivot(['points', 'display_order', 'question_snapshot'])
            ->withTimestamps()
            ->orderByPivot('display_order');
    }

    /** @return BelongsToMany<LearningResource, $this> */
    public function attachments(): BelongsToMany
    {
        return $this->belongsToMany(LearningResource::class, 'homework_attachments')
            ->withPivot('display_order')
            ->withTimestamps()
            ->orderByPivot('display_order');
    }

    /** @return HasMany<HomeworkSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(HomeworkSubmission::class);
    }

    /** @return HasMany<HomeworkCompletionMark, $this> */
    public function completionMarks(): HasMany
    {
        return $this->hasMany(HomeworkCompletionMark::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
