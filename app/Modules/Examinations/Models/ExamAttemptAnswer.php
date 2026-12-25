<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Modules\Learning\Models\Question;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_attempt_id
 * @property int $question_id
 * @property array<string, mixed>|null $answer_payload
 * @property int $sequence_number
 * @property bool $flagged_for_review
 * @property Carbon|null $saved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExamAttemptAnswer extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'exam_attempt_id',
        'question_id',
        'answer_payload',
        'sequence_number',
        'flagged_for_review',
        'saved_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'answer_payload' => 'array',
            'sequence_number' => 'integer',
            'flagged_for_review' => 'boolean',
            'saved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ExamAttempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    /** @return BelongsTo<Question, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
