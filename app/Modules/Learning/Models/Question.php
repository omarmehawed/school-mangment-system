<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Models\User;
use App\Modules\Academic\Models\Subject;
use App\Modules\Examinations\Enums\QuestionDifficulty;
use App\Modules\Examinations\Models\QuestionTag;
use App\Modules\Learning\Enums\QuestionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Shared question model reused by Homework (Phase 12A) and Exams (Phase 13).
 *
 * @property int $id
 * @property int $subject_id
 * @property int|null $learning_unit_id
 * @property int|null $lesson_id
 * @property QuestionType $type
 * @property QuestionDifficulty $difficulty
 * @property array<string, mixed>|null $extensible_meta
 * @property string $text
 * @property string $default_points
 * @property string|null $exact_match_answer
 * @property string|null $explanation
 * @property int|null $created_by
 * @property string $status
 */
class Question extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'subject_id',
        'learning_unit_id',
        'lesson_id',
        'type',
        'difficulty',
        'extensible_meta',
        'text',
        'default_points',
        'exact_match_answer',
        'explanation',
        'created_by',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'difficulty' => QuestionDifficulty::class,
            'extensible_meta' => 'array',
            'default_points' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<LearningUnit, $this> */
    public function learningUnit(): BelongsTo
    {
        return $this->belongsTo(LearningUnit::class);
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /** @return BelongsToMany<QuestionTag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(QuestionTag::class, 'question_tag_pivot', 'question_id', 'question_tag_id')
            ->withTimestamps();
    }

    /** @return HasMany<QuestionOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('display_order');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
