<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only grading history for HomeworkSubmission.
 *
 * @property int $id
 * @property int $homework_submission_id
 * @property int|null $actor_id
 * @property string $action
 * @property string|null $old_score
 * @property string|null $new_score
 * @property string|null $old_status
 * @property string|null $new_status
 * @property string|null $note
 * @property CarbonInterface $created_at
 */
class HomeworkGradingLog extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'homework_submission_id',
        'actor_id',
        'action',
        'old_score',
        'new_score',
        'old_status',
        'new_status',
        'note',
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

    /** @return BelongsTo<HomeworkSubmission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(HomeworkSubmission::class, 'homework_submission_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
