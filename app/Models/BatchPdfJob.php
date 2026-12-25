<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Tracks queued batch PDF generation jobs (class cards per class, future report cards).
 *
 * @property int $id
 * @property int $user_id
 * @property string $job_type
 * @property string $status
 * @property string $title
 * @property int|null $target_id
 * @property string $locale
 * @property string $disk
 * @property string|null $disk_path
 * @property string|null $filename
 * @property string|null $error_message
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class BatchPdfJob extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'job_type',
        'status',
        'title',
        'target_id',
        'locale',
        'disk',
        'disk_path',
        'filename',
        'error_message',
        'started_at',
        'completed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'target_id' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
