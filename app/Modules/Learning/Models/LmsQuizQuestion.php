<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $lms_quiz_id
 * @property int $question_id
 * @property int $display_order
 * @property string $points
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class LmsQuizQuestion extends Model
{
    protected $table = 'lms_quiz_questions';

    /** @var list<string> */
    protected $fillable = [
        'lms_quiz_id',
        'question_id',
        'display_order',
        'points',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'points' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<LmsQuiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(LmsQuiz::class, 'lms_quiz_id');
    }

    /** @return BelongsTo<Question, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
