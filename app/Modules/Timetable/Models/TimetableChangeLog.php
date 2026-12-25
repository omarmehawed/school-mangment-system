<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only audit log for all timetable mutations, requests, approvals, overrides, and publications.
 *
 * @property int $id
 * @property int|null $timetable_version_id
 * @property int|null $timetable_entry_id
 * @property string $action
 * @property int|null $actor_id
 * @property array<string, mixed>|null $before_state
 * @property array<string, mixed>|null $after_state
 * @property string|null $reason
 * @property Carbon $created_at
 */
class TimetableChangeLog extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'timetable_version_id',
        'timetable_entry_id',
        'action',
        'actor_id',
        'before_state',
        'after_state',
        'reason',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'before_state' => 'array',
            'after_state' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<TimetableVersion, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(TimetableVersion::class, 'timetable_version_id');
    }

    /** @return BelongsTo<TimetableEntry, $this> */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(TimetableEntry::class, 'timetable_entry_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function record(
        string $action,
        ?int $versionId = null,
        ?int $entryId = null,
        ?int $actorId = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
    ): self {
        return self::query()->create([
            'timetable_version_id' => $versionId,
            'timetable_entry_id' => $entryId,
            'action' => $action,
            'actor_id' => $actorId,
            'before_state' => $before,
            'after_state' => $after,
            'reason' => $reason,
        ]);
    }
}
