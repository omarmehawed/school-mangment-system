<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\Subject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $staff_profile_id
 * @property int|null $academic_department_id
 * @property string|null $specialization_en
 * @property string|null $specialization_ar
 * @property string|null $qualifications_summary
 * @property int $years_of_experience
 * @property string|null $teacher_code
 * @property string|null $professional_bio
 * @property string|null $teaching_philosophy
 * @property string|null $preferred_teaching_language
 * @property string|null $teaching_license_number
 * @property Carbon|null $teaching_license_expiry_date
 * @property string $profile_status
 */
class TeacherProfile extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'staff_profile_id',
        'academic_department_id',
        'teacher_code',
        'specialization_en',
        'specialization_ar',
        'qualifications_summary',
        'professional_bio',
        'teaching_philosophy',
        'preferred_teaching_language',
        'teaching_license_number',
        'teaching_license_expiry_date',
        'profile_status',
        'years_of_experience',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'years_of_experience' => 'integer',
            'teaching_license_expiry_date' => 'date',
        ];
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }

    /** @return BelongsTo<AcademicDepartment, $this> */
    public function academicDepartment(): BelongsTo
    {
        return $this->belongsTo(AcademicDepartment::class);
    }

    /** @return HasMany<TeacherQualification, $this> */
    public function qualifications(): HasMany
    {
        return $this->hasMany(TeacherQualification::class);
    }

    /** @return HasMany<TeacherCertification, $this> */
    public function certifications(): HasMany
    {
        return $this->hasMany(TeacherCertification::class);
    }

    /** @return HasMany<TeacherWorkExperience, $this> */
    public function workExperiences(): HasMany
    {
        return $this->hasMany(TeacherWorkExperience::class);
    }

    /** @return BelongsToMany<Subject, $this> */
    public function teachableSubjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'teacher_subjects')
            ->withPivot(['proficiency_level', 'is_primary'])
            ->withTimestamps();
    }

    /** @return HasMany<TeachingAssignment, $this> */
    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    /** @return HasMany<ClassTeacherAssignment, $this> */
    public function classTeacherAssignments(): HasMany
    {
        return $this->hasMany(ClassTeacherAssignment::class);
    }

    /** @return HasMany<TeacherSubjectSpecialization, $this> */
    public function subjectSpecializations(): HasMany
    {
        return $this->hasMany(TeacherSubjectSpecialization::class);
    }

    /** @return HasMany<TeacherAvailabilityRule, $this> */
    public function availabilityRules(): HasMany
    {
        return $this->hasMany(TeacherAvailabilityRule::class)->orderBy('day_of_week')->orderBy('start_time');
    }
}
