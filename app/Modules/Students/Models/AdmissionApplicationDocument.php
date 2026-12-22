<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $admission_application_id
 * @property string $document_code
 * @property string $label
 * @property string $side
 * @property string $original_filename
 * @property string $storage_path
 * @property string $storage_disk
 * @property string $mime_type
 * @property int $file_size
 * @property string $verification_status
 * @property Carbon|null $uploaded_at
 */
class AdmissionApplicationDocument extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'admission_application_id',
        'document_code',
        'label',
        'side',
        'original_filename',
        'storage_path',
        'storage_disk',
        'mime_type',
        'file_size',
        'verification_status',
        'uploaded_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AdmissionApplication, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }
}
