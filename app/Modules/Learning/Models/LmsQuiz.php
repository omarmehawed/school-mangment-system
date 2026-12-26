<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Learning\Enums\QuizStatus;
use App\Modules\Learning\Enums\WarningAction;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property int $subject_id
 * @property int $academic_year_id
 * @property int $branch_id
 * @property int|null $created_by
 * @property string $max_score
 * @property string $pass_mark
 * @property int $duration_minutes
 * @property Carbon|null $available_from
 * @property Carbon|null $available_until
 * @property int $max_attempts
 * @property QuizStatus $status
 * @property bool $shuffle_questions
 * @property bool $shuffle_options
 * @property bool $fullscreen_required
 * @property bool $copy_paste_restricted
 * @property bool $warnings_enabled
 * @property int $max_warnings
 * @property WarningAction $warning_action
 * @property bool $manual_review_flag
 * @property Carbon|null $grades_published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class LmsQuiz extends Model
{
    protected $table = 'lms_quizzes';

    /** @var list<string> */
    protected $fillable = [
        'title',
        'description',
        'subject_id',
        'academic_year_id',
        'branch_id',
        'created_by',
        'max_score',
        'pass_mark',
        'duration_minutes',
        'available_from',
        'available_until',
        'max_attempts',
        'status',
        'shuffle_questions',
        'shuffle_options',
        'fullscreen_required',
        'copy_paste_restricted',
        'warnings_enabled',
        'max_warnings',
        'warning_action',
        'manual_review_flag',
        'grades_published_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'max_score' => 'decimal:2',
            'pass_mark' => 'decimal:2',
            'duration_minutes' => 'integer',
            'available_from' => 'datetime',
            'available_until' => 'datetime',
            'max_attempts' => 'integer',
            'status' => QuizStatus::class,
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'fullscreen_required' => 'boolean',
            'copy_paste_restricted' => 'boolean',
            'warnings_enabled' => 'boolean',
            'max_warnings' => 'integer',
            'warning_action' => WarningAction::class,
            'manual_review_flag' => 'boolean',
            'grades_published_at' => 'datetime',
        ];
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

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsToMany<SchoolClass, $this> */
    public function targetClasses(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'lms_quiz_target_classes', 'lms_quiz_id', 'school_class_id')
            ->withTimestamps();
    }

    /** @return HasMany<LmsQuizQuestion, $this> */
    public function quizQuestions(): HasMany
    {
        return $this->hasMany(LmsQuizQuestion::class, 'lms_quiz_id')->orderBy('display_order');
    }

    /** @return BelongsToMany<Question, $this> */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'lms_quiz_questions', 'lms_quiz_id', 'question_id')
            ->withPivot(['display_order', 'points'])
            ->withTimestamps()
            ->orderBy('lms_quiz_questions.display_order');
    }

    /** @return HasMany<LmsQuizAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(LmsQuizAttempt::class, 'lms_quiz_id');
    }
}
