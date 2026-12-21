<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $disciplinary_action_id
 * @property int|null $requested_by
 * @property Carbon $request_date
 * @property string $reason
 * @property int|null $reviewed_by
 * @property Carbon|null $review_date
 * @property string|null $outcome
 * @property string|null $review_notes
 */
class DisciplinaryActionReview extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'disciplinary_action_id',
        'requested_by',
        'request_date',
        'reason',
        'reviewed_by',
        'review_date',
        'outcome',
        'review_notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'review_date' => 'date',
        ];
    }

    /** @return BelongsTo<DisciplinaryAction, $this> */
    public function action(): BelongsTo
    {
        return $this->belongsTo(DisciplinaryAction::class, 'disciplinary_action_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
