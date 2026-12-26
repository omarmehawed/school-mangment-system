<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $lms_quiz_attempt_id
 * @property int $question_id
 * @property int|null $selected_option_id
 * @property string|null $text_answer
 * @property array<string, mixed>|null $answer_payload
 * @property int $sequence_number
 * @property bool|null $is_correct
 * @property string|null $earned_points
 * @property string|null $teacher_feedback
 * @property int|null $graded_by
 * @property Carbon|null $graded_at
 * @property Carbon|null $saved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class LmsQuizAnswer extends Model
{
    protected $table = 'lms_quiz_answers';

    /** @var list<string> */
    protected $fillable = [
        'lms_quiz_attempt_id',
        'question_id',
        'selected_option_id',
        'text_answer',
        'answer_payload',
        'sequence_number',
        'is_correct',
        'earned_points',
        'teacher_feedback',
        'graded_by',
        'graded_at',
        'saved_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'answer_payload' => 'array',
            'sequence_number' => 'integer',
            'is_correct' => 'boolean',
            'earned_points' => 'decimal:2',
            'graded_at' => 'datetime',
            'saved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<LmsQuizAttempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(LmsQuizAttempt::class, 'lms_quiz_attempt_id');
    }

    /** @return BelongsTo<Question, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /** @return BelongsTo<QuestionOption, $this> */
    public function selectedOption(): BelongsTo
    {
        return $this->belongsTo(QuestionOption::class, 'selected_option_id');
    }

    /** @return BelongsTo<User, $this> */
    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
