<?php

declare(strict_types=1);

namespace App\Modules\Results\Models;

use App\Models\User;
use App\Modules\Results\Enums\AcademicDocumentType;
use App\Modules\Results\Enums\IssuedDocumentStatus;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $document_number
 * @property int $student_id
 * @property int $academic_year_id
 * @property int|null $academic_term_id
 * @property int $template_id
 * @property int $template_version
 * @property AcademicDocumentType $document_type
 * @property string $verification_token
 * @property array<string, mixed> $data_snapshot
 * @property string|null $pdf_path
 * @property IssuedDocumentStatus $status
 * @property string|null $revoked_reason
 * @property int|null $revoked_by
 * @property Carbon|null $revoked_at
 * @property int|null $reissued_from_id
 * @property int|null $issued_by
 * @property Carbon $issued_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class IssuedAcademicDocument extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'document_number',
        'student_id',
        'academic_year_id',
        'academic_term_id',
        'template_id',
        'template_version',
        'document_type',
        'verification_token',
        'data_snapshot',
        'pdf_path',
        'status',
        'revoked_reason',
        'revoked_by',
        'revoked_at',
        'reissued_from_id',
        'issued_by',
        'issued_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'template_version' => 'integer',
            'document_type' => AcademicDocumentType::class,
            'data_snapshot' => 'array',
            'status' => IssuedDocumentStatus::class,
            'revoked_at' => 'datetime',
            'issued_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<AcademicTerm, $this> */
    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    /** @return BelongsTo<ReportCardTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(ReportCardTemplate::class, 'template_id');
    }

    /** @return BelongsTo<User, $this> */
    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    /** @return BelongsTo<IssuedAcademicDocument, $this> */
    public function reissuedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reissued_from_id');
    }

    /** @return BelongsTo<User, $this> */
    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
