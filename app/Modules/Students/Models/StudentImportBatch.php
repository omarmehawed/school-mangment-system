<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit record of each previewed & confirmed Student/Guardian import batch.
 *
 * @property int $id
 * @property int|null $uploaded_by
 * @property string $original_filename
 * @property int $total_rows
 * @property int $imported_rows
 * @property int $skipped_rows
 * @property int $failed_rows
 * @property string $status
 * @property array<string, mixed>|null $report_json
 */
class StudentImportBatch extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'uploaded_by',
        'original_filename',
        'total_rows',
        'imported_rows',
        'skipped_rows',
        'failed_rows',
        'status',
        'report_json',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'imported_rows' => 'integer',
            'skipped_rows' => 'integer',
            'failed_rows' => 'integer',
            'report_json' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
