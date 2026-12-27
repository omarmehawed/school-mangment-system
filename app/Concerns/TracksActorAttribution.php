<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Models\SystemAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Automatically tracks `created_by`, `updated_by`, and `deleted_by` user IDs,
 * writes sanitized entries to `system_audit_logs`, and exposes eager-loadable
 * `creator()`, `updater()`, and `deleter()` relations + `toAuditAttribution()`.
 */
trait TracksActorAttribution
{
    /** @var array<string, bool> */
    private static array $auditColumnCache = [];

    private static ?bool $auditTableExists = null;

    /** @var list<string> */
    private const array SENSITIVE_AUDIT_KEYS = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'identification_number',
        'national_id',
        'credentials',
        'api_key',
        'secret_key',
        'hmac_secret',
        'webhook_secret',
        'token',
        'secret',
        'access_token',
        'refresh_token',
    ];

    public static function bootTracksActorAttribution(): void
    {
        static::creating(static function (Model $model): void {
            $actorId = Auth::id();
            if ($actorId !== null) {
                if (self::modelHasColumn($model, 'created_by') && empty($model->getAttribute('created_by'))) {
                    $model->setAttribute('created_by', $actorId);
                }
                if (self::modelHasColumn($model, 'updated_by') && empty($model->getAttribute('updated_by'))) {
                    $model->setAttribute('updated_by', $actorId);
                }
            }
        });

        static::created(static function (Model $model): void {
            self::writeSystemAuditLog($model, 'created', null, $model->getAttributes());
        });

        static::updating(static function (Model $model): void {
            $actorId = Auth::id();
            if ($actorId !== null && self::modelHasColumn($model, 'updated_by')) {
                $model->setAttribute('updated_by', $actorId);
            }
        });

        static::updated(static function (Model $model): void {
            $dirty = $model->getChanges();
            unset($dirty['updated_at'], $dirty['updated_by'], $dirty['deleted_at'], $dirty['deleted_by']);
            if ($dirty === []) {
                return;
            }
            $old = [];
            foreach (array_keys($dirty) as $key) {
                $old[$key] = $model->getOriginal($key);
            }
            self::writeSystemAuditLog($model, 'updated', $old, $dirty);
        });

        static::deleting(static function (Model $model): void {
            $actorId = Auth::id();
            if ($actorId !== null && method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                if (self::modelHasColumn($model, 'deleted_by')) {
                    $model->setAttribute('deleted_by', $actorId);
                    $model->saveQuietly();
                }
            }
        });

        static::deleted(static function (Model $model): void {
            self::writeSystemAuditLog($model, 'deleted', $model->getOriginal(), null);
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(static function (Model $model): void {
                $actorId = Auth::id();
                if ($actorId !== null && self::modelHasColumn($model, 'deleted_by')) {
                    $model->setAttribute('deleted_by', null);
                    if (self::modelHasColumn($model, 'updated_by')) {
                        $model->setAttribute('updated_by', $actorId);
                    }
                    $model->saveQuietly();
                }
                self::writeSystemAuditLog($model, 'restored', null, ['restored_at' => now()->toIso8601String()]);
            });
        }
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

    /**
     * Standardized audit attribution payload for Inertia pages & components.
     *
     * @return array{
     *   created_by: array{id: int, name: string, avatar_url: string|null}|null,
     *   created_at: string|null,
     *   updated_by: array{id: int, name: string, avatar_url: string|null}|null,
     *   updated_at: string|null,
     *   deleted_by: array{id: int, name: string, avatar_url: string|null}|null,
     *   deleted_at: string|null
     * }
     */
    public function toAuditAttribution(): array
    {
        $formatUser = static function (mixed $u): ?array {
            if (! $u instanceof User) {
                return null;
            }

            return [
                'id' => $u->id,
                'name' => $u->name,
                'avatar_url' => $u->avatar_thumb_url ?? $u->avatar_url,
            ];
        };

        $creator = $this->relationLoaded('creator') ? $formatUser($this->creator) : null;
        $updater = $this->relationLoaded('updater') ? $formatUser($this->updater) : null;
        $deleter = $this->relationLoaded('deleter') ? $formatUser($this->deleter) : null;

        return [
            'created_by' => $creator,
            'created_at' => $this->getAttribute('created_at')?->toIso8601String(),
            'updated_by' => $updater,
            'updated_at' => $this->getAttribute('updated_at')?->toIso8601String(),
            'deleted_by' => $deleter,
            'deleted_at' => $this->getAttribute('deleted_at')?->toIso8601String(),
        ];
    }

    private static function modelHasColumn(Model $model, string $column): bool
    {
        $table = $model->getTable();
        $cacheKey = "{$table}.{$column}";
        if (! array_key_exists($cacheKey, self::$auditColumnCache)) {
            self::$auditColumnCache[$cacheKey] = Schema::hasColumn($table, $column);
        }

        return self::$auditColumnCache[$cacheKey];
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private static function writeSystemAuditLog(Model $model, string $action, ?array $oldValues, ?array $newValues): void
    {
        if ($model instanceof SystemAuditLog) {
            return;
        }

        $actorId = Auth::id();
        if ($actorId === null) {
            return;
        }

        if (self::$auditTableExists === null) {
            self::$auditTableExists = Schema::hasTable('system_audit_logs');
        }
        if (! self::$auditTableExists) {
            return;
        }

        try {
            $branchId = $model->getAttribute('branch_id');
            SystemAuditLog::query()->create([
                'branch_id' => is_numeric($branchId) ? (int) $branchId : null,
                'actor_id' => $actorId,
                'action' => $action,
                'auditable_type' => $model->getMorphClass(),
                'auditable_id' => (int) $model->getKey(),
                'entity_label' => self::resolveEntityLabel($model),
                'old_values' => $oldValues !== null ? self::sanitizeAuditValues($oldValues) : null,
                'new_values' => $newValues !== null ? self::sanitizeAuditValues($newValues) : null,
                'ip_address' => request()?->ip(),
            ]);
        } catch (\Throwable) {
            // Never break primary business transaction if audit log write encounters an edge case
        }
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function sanitizeAuditValues(array $values): array
    {
        $clean = [];
        foreach ($values as $key => $val) {
            $lower = strtolower((string) $key);
            if (in_array($lower, self::SENSITIVE_AUDIT_KEYS, true)
                || str_contains($lower, 'password')
                || str_contains($lower, 'secret')
                || str_contains($lower, 'token')
                || str_contains($lower, 'national_id')
                || str_contains($lower, 'identification_number')
            ) {
                continue;
            }
            if (is_scalar($val) || $val === null || is_array($val)) {
                $clean[$key] = $val;
            }
        }

        return $clean;
    }

    private static function resolveEntityLabel(Model $model): string
    {
        if (method_exists($model, 'fullName')) {
            $name = trim((string) $model->fullName('en'));
            if ($name !== '') {
                $code = $model->getAttribute('student_number');

                return $code ? "{$name} ({$code})" : $name;
            }
        }

        foreach (['title_en', 'title_ar', 'title', 'name_en', 'name_ar', 'name', 'invoice_number', 'reference', 'code', 'email'] as $attr) {
            $val = $model->getAttribute($attr);
            if (is_string($val) && trim($val) !== '') {
                return mb_substr(trim($val), 0, 180);
            }
        }

        return class_basename($model).' #'.$model->getKey();
    }
}
