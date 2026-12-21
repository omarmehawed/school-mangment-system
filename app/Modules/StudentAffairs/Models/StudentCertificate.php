<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Models\User;
use App\Modules\StudentAffairs\Enums\CertificateStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $certificate_number
 * @property int $student_id
 * @property int|null $student_enrollment_id
 * @property int $certificate_type_id
 * @property int|null $template_id
 * @property Carbon $issue_date
 * @property int|null $issued_by
 * @property string|null $recipient
 * @property string|null $purpose
 * @property string|null $rendered_snapshot_en
 * @property string|null $rendered_snapshot_ar
 * @property CertificateStatus $status
 * @property string|null $notes
 */
class StudentCertificate extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'certificate_number',
        'student_id',
        'student_enrollment_id',
        'certificate_type_id',
        'template_id',
        'issue_date',
        'issued_by',
        'recipient',
        'purpose',
        'rendered_snapshot_en',
        'rendered_snapshot_ar',
        'status',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'status' => CertificateStatus::class,
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<StudentEnrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /** @return BelongsTo<StudentCertificateType, $this> */
    public function certificateType(): BelongsTo
    {
        return $this->belongsTo(StudentCertificateType::class, 'certificate_type_id');
    }

    /** @return BelongsTo<StudentCertificateTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(StudentCertificateTemplate::class, 'template_id');
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
