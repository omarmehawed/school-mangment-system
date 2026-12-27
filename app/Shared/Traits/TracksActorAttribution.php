<?php

declare(strict_types=1);

namespace App\Shared\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Automatically tracks `created_by`, `updated_by`, and `deleted_by` user IDs
 * and exposes eager-loadable `creator()`, `updater()`, and `deleter()` relations.
 */
trait TracksActorAttribution
{
    public static function bootTracksActorAttribution(): void
    {
        static::creating(static function (Model $model): void {
            $actorId = Auth::id();
            if ($actorId !== null) {
                if (empty($model->getAttribute('created_by'))) {
                    $model->setAttribute('created_by', $actorId);
                }
                if (empty($model->getAttribute('updated_by'))) {
                    $model->setAttribute('updated_by', $actorId);
                }
            }
        });

        static::updating(static function (Model $model): void {
            $actorId = Auth::id();
            if ($actorId !== null) {
                $model->setAttribute('updated_by', $actorId);
            }
        });

        static::deleting(static function (Model $model): void {
            $actorId = Auth::id();
            if ($actorId !== null && method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                $model->setAttribute('deleted_by', $actorId);
                $model->saveQuietly();
            }
        });
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return BelongsTo<User, $this> */
    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * @return array{id: int, name: string, avatar_url: string|null}|null
     */
    public function primaryAuditActor(): ?array
    {
        $user = $this->relationLoaded('updater') && $this->updater !== null
            ? $this->updater
            : ($this->relationLoaded('creator') ? $this->creator : null);

        if (! $user instanceof User) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'avatar_url' => $user->avatar_thumb_url ?? $user->avatar_url,
        ];
    }
}
