<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;


use App\Concerns\TracksActorAttribution;
use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\EducationalSystem;
use App\Modules\Students\Enums\AdmissionApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $application_number
 * @property int $student_id
 * @property int $admission_period_id
 * @property int $academic_year_id
 * @property int $branch_id
 * @property int $requested_grade_level_id
 * @property Carbon $application_date
 * @property string $application_source
 * @property AdmissionApplicationStatus $status
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $submitted_at
 */
class AdmissionApplication extends Model
{
    use TracksActorAttribution;

    /** @var list<string> */
    protected $fillable = [
        'application_number',
        'student_id',
        'linked_sibling_student_id',
        'admission_period_id',
        'academic_year_id',
        'branch_id',
        'educational_system_id',
        'requested_grade_level_id',
        'application_date',
        'application_source',
        'contact_phone',
        'contact_email',
        'status',
        'waitlist_position',
        'documents_pending',
        'applicant_photo_path',
        'accepted_terms_version',
        'consents_accepted_at',
        'notes',
        'form_payload',
        'created_by',
        'submitted_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'application_date' => 'date',
            'status' => AdmissionApplicationStatus::class,
            'submitted_at' => 'datetime',
            'consents_accepted_at' => 'datetime',
            'documents_pending' => 'boolean',
            'form_payload' => 'array',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function linkedSibling(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'linked_sibling_student_id');
    }

    /** @return BelongsTo<EducationalSystem, $this> */
    public function educationalSystem(): BelongsTo
    {
        return $this->belongsTo(EducationalSystem::class);
    }

    /** @return HasMany<AdmissionApplicationDocument, $this> */
    public function applicationDocuments(): HasMany
    {
        return $this->hasMany(AdmissionApplicationDocument::class);
    }

    /** @return BelongsTo<AdmissionPeriod, $this> */
    public function admissionPeriod(): BelongsTo
    {
        return $this->belongsTo(AdmissionPeriod::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<GradeLevel, $this> */
    public function requestedGradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class, 'requested_grade_level_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<AdmissionStatusHistory, $this> */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(AdmissionStatusHistory::class)->orderByDesc('changed_at');
    }

    /** @return HasMany<AdmissionDecision, $this> */
    public function decisions(): HasMany
    {
        return $this->hasMany(AdmissionDecision::class)->orderByDesc('decision_date');
    }

    /** @return HasMany<StudentDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    /** @return HasMany<AdmissionInterview, $this> */
    public function interviews(): HasMany
    {
        return $this->hasMany(AdmissionInterview::class)->orderByDesc('scheduled_at');
    }
}
