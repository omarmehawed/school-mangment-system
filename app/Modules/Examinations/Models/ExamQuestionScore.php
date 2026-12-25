<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Models\User;
use App\Modules\Examinations\Enums\ExamQuestionScoreStatus;
use App\Modules\Learning\Models\Question;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_score_id
 * @property int $question_id
 * @property string|null $points_awarded
 * @property string $max_points
 * @property ExamQuestionScoreStatus $status
 * @property int|null $grader_id
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExamQuestionScore extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'exam_score_id',
        'question_id',
        'points_awarded',
        'max_points',
        'status',
        'grader_id',
        'note',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'points_awarded' => 'decimal:2',
            'max_points' => 'decimal:2',
            'status' => ExamQuestionScoreStatus::class,
        ];
    }

    /** @return BelongsTo<ExamScore, $this> */
    public function examScore(): BelongsTo
    {
        return $this->belongsTo(ExamScore::class);
    }

    /** @return BelongsTo<Question, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /** @return BelongsTo<User, $this> */
    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'grader_id');
    }
}
