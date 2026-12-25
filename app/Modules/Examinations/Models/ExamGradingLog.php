<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Models\User;
use App\Modules\Learning\Models\Question;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only audit log of grading and moderation actions on exam scores.
 *
 * @property int $id
 * @property int $exam_score_id
 * @property int|null $question_id
 * @property int|null $actor_id
 * @property string $action
 * @property string|null $old_score
 * @property string|null $new_score
 * @property string|null $reason
 * @property Carbon|null $created_at
 */
class ExamGradingLog extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'exam_score_id',
        'question_id',
        'actor_id',
        'action',
        'old_score',
        'new_score',
        'reason',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'old_score' => 'decimal:2',
            'new_score' => 'decimal:2',
            'created_at' => 'datetime',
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
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
