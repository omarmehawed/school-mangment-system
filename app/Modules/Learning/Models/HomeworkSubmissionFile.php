<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $homework_submission_id
 * @property string $disk
 * @property string $disk_path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size_bytes
 * @property int $display_order
 */
class HomeworkSubmissionFile extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'homework_submission_id',
        'disk',
        'disk_path',
        'original_name',
        'mime_type',
        'size_bytes',
        'display_order',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'display_order' => 'integer',
        ];
    }

    /** @return BelongsTo<HomeworkSubmission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(HomeworkSubmission::class, 'homework_submission_id');
    }
}
