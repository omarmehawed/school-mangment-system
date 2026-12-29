<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Phase 9 (GA-1): Registered physical gate device bound to a single branch.
 *
 * @property int $id
 * @property int $branch_id
 * @property string $name
 * @property string $type
 * @property string $api_token_hash
 * @property bool $is_active
 * @property Carbon|null $last_seen_at
 */
class SchoolGateDevice extends Model
{
    public const TYPES = ['turnstile', 'rfid', 'qr_scanner', 'manual_desk'];

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'name',
        'type',
        'api_token_hash',
        'is_active',
        'last_seen_at',
    ];

    /** @var list<string> */
    protected $hidden = [
        'api_token_hash',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return HasMany<StudentGateMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StudentGateMovement::class, 'device_id');
    }

    /**
     * Generates a cryptographically strong device token and its SHA-256 hash.
     *
     * @return array{plain: string, hash: string}
     */
    public static function generateTokenPair(): array
    {
        $plain = 'gate_'.Str::random(48);

        return [
            'plain' => $plain,
            'hash' => hash('sha256', $plain),
        ];
    }

    public static function findActiveByPlainToken(string $plainToken): ?self
    {
        $trimmed = trim($plainToken);
        if ($trimmed === '') {
            return null;
        }

        $hash = hash('sha256', $trimmed);
        $device = self::query()
            ->where('api_token_hash', $hash)
            ->where('is_active', true)
            ->first();

        if ($device === null || ! hash_equals($device->api_token_hash, $hash)) {
            return null;
        }

        return $device;
    }
}
