<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Enums\EnrollmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Annual Student Enrollment — one primary enrollment per Student per Academic Year.
 *
 * @property int $id
 * @property int $student_id
 * @property int $academic_year_id
 * @property int $branch_id
 * @property int $grade_level_id
 * @property int|null $school_class_id
 * @property int|null $admission_application_id
 * @property string $enrollment_number
 * @property string $enrollment_source
 * @property Carbon $enrollment_date
 * @property Carbon $start_date
 * @property Carbon|null $end_date
 * @property EnrollmentStatus $enrollment_status
 * @property string|null $notes
 * @property int|null $created_by
 */
class StudentEnrollment extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'academic_year_id',
        'branch_id',
        'grade_level_id',
        'school_class_id',
        'admission_application_id',
        'enrollment_number',
        'enrollment_source',
        'enrollment_date',
        'start_date',
        'end_date',
        'enrollment_status',
        'notes',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enrollment_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'enrollment_status' => EnrollmentStatus::class,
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

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<GradeLevel, $this> */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<AdmissionApplication, $this> */
    public function admissionApplication(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<StudentEnrollmentMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StudentEnrollmentMovement::class)->orderByDesc('effective_date');
    }
}
