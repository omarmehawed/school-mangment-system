<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Models\User;
use App\Modules\Staff\Enums\DocumentCategory;
use App\Modules\Staff\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Private staff documents — never served via public URLs.
 *
 * @property int $id
 * @property int $staff_profile_id
 * @property DocumentCategory $category
 * @property string $title
 * @property string $original_filename
 * @property string $stored_path
 * @property string $mime_type
 * @property int $size_bytes
 * @property Carbon|null $expires_at
 * @property string|null $notes
 * @property int|null $uploaded_by
 */
class StaffDocument extends Model
{
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'staff_profile_id',
        'document_type_id',
        'category',
        'title',
        'reference_number',
        'issue_date',
        'original_filename',
        'stored_path',
        'storage_disk',
        'mime_type',
        'size_bytes',
        'expires_at',
        'notes',
        'verification_status',
        'uploaded_by',
        'uploaded_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'category' => DocumentCategory::class,
            'verification_status' => VerificationStatus::class,
            'size_bytes' => 'integer',
            'issue_date' => 'date',
            'expires_at' => 'date',
            'uploaded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<EmployeeDocumentType, $this> */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(EmployeeDocumentType::class, 'document_type_id');
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
