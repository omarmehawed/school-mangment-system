<?php

declare(strict_types=1);

namespace App\Modules\Results\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only moderation audit log for subject, term, and annual results.
 *
 * @property int $id
 * @property string $result_type
 * @property int $result_id
 * @property int|null $actor_id
 * @property string $action
 * @property string|null $note
 * @property Carbon|null $created_at
 */
class ResultModerationLog extends Model
{
    public const null UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'result_type',
        'result_id',
        'actor_id',
        'action',
        'note',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'result_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
