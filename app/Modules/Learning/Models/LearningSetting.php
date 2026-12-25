<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Modules\SchoolSetup\Models\SchoolProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $school_profile_id
 * @property bool $use_units
 * @property int $max_upload_mb
 * @property int $max_video_mb
 * @property list<string>|null $allowed_embed_providers
 * @property int $due_date_crowding_threshold
 * @property string $missing_homework_policy
 * @property bool $daily_digest_enabled
 */
class LearningSetting extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'school_profile_id',
        'use_units',
        'max_upload_mb',
        'max_video_mb',
        'allowed_embed_providers',
        'due_date_crowding_threshold',
        'missing_homework_policy',
        'daily_digest_enabled',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'use_units' => 'boolean',
            'max_upload_mb' => 'integer',
            'max_video_mb' => 'integer',
            'allowed_embed_providers' => 'array',
            'due_date_crowding_threshold' => 'integer',
            'daily_digest_enabled' => 'boolean',
        ];
    }

    public static function current(): self
    {
        $existing = self::query()->first();
        if ($existing !== null) {
            return $existing;
        }

        return self::query()->create([
            'school_profile_id' => SchoolProfile::query()->value('id'),
            'use_units' => true,
            'max_upload_mb' => 25,
            'max_video_mb' => 100,
            'allowed_embed_providers' => ['youtube.com', 'youtu.be', 'vimeo.com'],
            'due_date_crowding_threshold' => 3,
            'missing_homework_policy' => 'zero',
            'daily_digest_enabled' => true,
        ]);
    }

    /** @return BelongsTo<SchoolProfile, $this> */
    public function schoolProfile(): BelongsTo
    {
        return $this->belongsTo(SchoolProfile::class);
    }
}
