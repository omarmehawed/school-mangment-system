<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only timetable audit log.
 *
 * @property int $id
 * @property int $timetable_version_id
 * @property string $action
 * @property int|null $actor_user_id
 * @property string|null $reason
 * @property array<string, mixed>|null $diff_summary
 * @property Carbon $created_at
 */
class TimetableChangeLog extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'timetable_version_id', 'action', 'actor_user_id', 'reason', 'diff_summary',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'diff_summary' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<TimetableVersion, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(TimetableVersion::class, 'timetable_version_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
