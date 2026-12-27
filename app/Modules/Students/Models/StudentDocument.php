<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;


use App\Concerns\TracksActorAttribution;
use App\Models\User;
use App\Modules\Students\Enums\StudentDocumentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Private student document — stored exclusively on private disk, never served publicly.
 *
 * @property int $id
 * @property int $student_id
 * @property int|null $admission_application_id
 * @property int $document_type_id
 * @property string $title
 * @property string|null $reference_number
 * @property Carbon|null $issue_date
 * @property Carbon|null $expiry_date
 * @property string $storage_disk
 * @property string $storage_path
 * @property string $original_filename
 * @property string $mime_type
 * @property int $file_size
 * @property StudentDocumentStatus $verification_status
 * @property int|null $uploaded_by
 * @property Carbon|null $uploaded_at
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property string|null $notes
 */
class StudentDocument extends Model
{
    use TracksActorAttribution;

    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'admission_application_id',
        'document_type_id',
        'title',
        'reference_number',
        'issue_date',
        'expiry_date',
        'storage_disk',
        'storage_path',
        'original_filename',
        'mime_type',
        'file_size',
        'verification_status',
        'uploaded_by',
        'updated_by',
        'uploaded_at',
        'verified_by',
        'verified_at',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'expiry_date' => 'date',
            'file_size' => 'integer',
            'verification_status' => StudentDocumentStatus::class,
            'uploaded_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<AdmissionApplication, $this> */
    public function admissionApplication(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class);
    }

    /** @return BelongsTo<StudentDocumentType, $this> */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(StudentDocumentType::class, 'document_type_id');
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
