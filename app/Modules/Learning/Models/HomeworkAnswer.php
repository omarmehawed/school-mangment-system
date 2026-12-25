<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $homework_submission_id
 * @property int $question_id
 * @property int|null $selected_option_id
 * @property string|null $text_answer
 * @property bool|null $is_correct
 * @property string|null $earned_points
 * @property string|null $feedback
 */
class HomeworkAnswer extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'homework_submission_id',
        'question_id',
        'selected_option_id',
        'text_answer',
        'is_correct',
        'earned_points',
        'feedback',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'earned_points' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<HomeworkSubmission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(HomeworkSubmission::class, 'homework_submission_id');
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
}
