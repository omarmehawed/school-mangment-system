<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only audit trail of exam and grading lifecycle state transitions.
 *
 * @property int $id
 * @property int $exam_id
 * @property string $machine
 * @property string|null $from_status
 * @property string $to_status
 * @property string|null $reason
 * @property int|null $actor_id
 * @property Carbon|null $created_at
 */
class ExamStateHistory extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'exam_id',
        'machine',
        'from_status',
        'to_status',
        'reason',
        'actor_id',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Exam, $this> */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
