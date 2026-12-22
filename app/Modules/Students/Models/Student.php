<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use App\Models\User;
use App\Modules\Staff\Models\FloorSupervisorAssignment;
use App\Modules\Students\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Permanent Student identity — independent of User login accounts and annual Enrollments.
 *
 * @property int $id
 * @property string|null $student_number
 * @property string|null $first_name_ar
 * @property string|null $middle_name_ar
 * @property string|null $last_name_ar
 * @property string|null $first_name_en
 * @property string|null $middle_name_en
 * @property string|null $last_name_en
 * @property string|null $profile_photo_path
 * @property Carbon|null $date_of_birth
 * @property string|null $gender
 * @property string|null $nationality
 * @property string $preferred_locale
 * @property string|null $place_of_birth
 * @property string|null $identification_type
 * @property string|null $identification_number
 * @property string|null $primary_phone
 * @property string|null $personal_email
 * @property string|null $address
 * @property string|null $secondary_address
 * @property string|null $city
 * @property string|null $state_or_governorate
 * @property string|null $country
 * @property string|null $postal_code
 * @property StudentStatus $status
 * @property string|null $notes
 * @property int|null $created_by
 * @property int|null $updated_by
 */
class Student extends Model
{
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'student_number',
        'user_id',
        'first_name',
        'last_name',
        'father_full_name',
        'first_name_ar',
        'middle_name_ar',
        'last_name_ar',
        'first_name_en',
        'middle_name_en',
        'last_name_en',
        'profile_photo_path',
        'date_of_birth',
        'gender',
        'nationality',
        'religion',
        'blood_type',
        'second_language',
        'enrollment_type',
        'preferred_locale',
        'place_of_birth',
        'identification_type',
        'identification_number',
        'primary_phone',
        'personal_email',
        'address',
        'secondary_address',
        'city',
        'area',
        'street_name',
        'building_number',
        'floor_number',
        'apartment_number',
        'nearest_landmark',
        'state_or_governorate',
        'country',
        'postal_code',
        'status',
        'admission_application_id',
        'admitted_at',
        'notes',
        'medical_allergies',
        'has_chronic_conditions',
        'medical_emergency_notes',
        'requires_special_support',
        'special_support_summary',
        'wants_bus_service',
        'bus_pickup_point',
        'heard_about_school',
        'created_by',
        'updated_by',
    ];

    /** @var list<string> */
    protected $hidden = [
        'identification_number',
        'medical_allergies',
        'medical_emergency_notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'admitted_at' => 'datetime',
            'identification_number' => 'encrypted',
            'medical_allergies' => 'encrypted',
            'has_chronic_conditions' => 'boolean',
            'requires_special_support' => 'boolean',
            'wants_bus_service' => 'boolean',
            'medical_emergency_notes' => 'encrypted',
            'status' => StudentStatus::class,
        ];
    }

    public function fullName(string $locale = 'en'): string
    {
        if (trim((string) ($this->first_name ?? '')) !== '') {
            if (trim((string) ($this->father_full_name ?? '')) !== '') {
                return trim($this->first_name.' '.$this->father_full_name);
            }

            return trim(implode(' ', array_filter([$this->first_name, $this->last_name])));
        }

        $en = trim(implode(' ', array_filter([$this->first_name_en, $this->middle_name_en, $this->last_name_en])));
        $ar = trim(implode(' ', array_filter([$this->first_name_ar, $this->middle_name_ar, $this->last_name_ar])));

        if ($locale === 'ar') {
            return $ar !== '' ? $ar : $en;
        }

        return $en !== '' ? $en : $ar;
    }

    /**
     * Branch-scoped visibility for students (school-wide admins/principals see all; branch-scoped users see students enrolled or applying to their branches).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSchoolAdministrator() || $user->hasAnyRole(['Principal', 'Vice Principal', 'Admission Officer', 'Student Affairs Officer'])) {
            return $query;
        }

        // Parent / Guardian: strictly own linked children
        if ($user->hasRole('Parent')) {
            return $this->scopeVisibleToGuardianUser($query, $user);
        }

        // Student: strictly own record
        if ($user->hasRole('Student')) {
            return $query->where('user_id', $user->id);
        }

        // Teacher / Floor Supervisor: strictly students in their assigned/supervised classes (Phase 07 assignments)
        if ($user->hasAnyRole(['Teacher', 'Assistant Teacher', 'Floor Supervisor'])) {
            $classIds = DB::table('teaching_assignments')
                ->join('teacher_profiles', 'teacher_profiles.id', '=', 'teaching_assignments.teacher_profile_id')
                ->join('staff_profiles', 'staff_profiles.id', '=', 'teacher_profiles.staff_profile_id')
                ->where('staff_profiles.user_id', $user->id)
                ->where('teaching_assignments.is_active', true)
                ->pluck('teaching_assignments.school_class_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $supervisedIds = FloorSupervisorAssignment::supervisedClassIdsForUserOnDate($user->id, now()->toDateString());
            $allowedClassIds = array_values(array_unique(array_merge($classIds, $supervisedIds)));

            if ($allowedClassIds === []) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('enrollments', static fn (Builder $e) => $e->whereIn('school_class_id', $allowedClassIds));
        }

        $branchIds = DB::table('user_branch_assignments')
            ->where('user_id', $user->id)
            ->pluck('branch_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($branchIds !== []) {
            return $query->where(static function (Builder $sub) use ($branchIds): void {
                $sub->whereHas('enrollments', static fn (Builder $e) => $e->whereIn('branch_id', $branchIds))
                    ->orWhereHas('admissionApplications', static fn (Builder $a) => $a->whereIn('branch_id', $branchIds))
                    ->orWhere(static function (Builder $prospective): void {
                        $prospective->doesntHave('enrollments')->doesntHave('admissionApplications');
                    });
            });
        }

        return $query;
    }

    /**
     * Reusable query scope for future Parent Portal (Phase 15): students visible to guardian user X,
     * optionally filtered by a per-relationship permission flag (can_view_academic / can_view_financial).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleToGuardianUser(Builder $query, User $user, ?string $flag = null): Builder
    {
        return $query->whereHas('guardianLinks', static function (Builder $q) use ($user, $flag): void {
            $q->whereNull('effective_to')
                ->whereHas('guardian', static fn (Builder $g) => $g->where('user_id', $user->id));

            if ($flag !== null && in_array($flag, ['can_view_academic', 'can_view_financial', 'can_pick_up', 'can_receive_school_communications'], true)) {
                $q->where($flag, true);
            }
        });
    }

    /** @return BelongsToMany<Guardian, $this> */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'student_guardians')
            ->withPivot([
                'id',
                'relationship_type',
                'is_primary_contact',
                'has_legal_custody',
                'can_receive_school_communications',
                'effective_from',
                'effective_to',
                'notes',
            ])
            ->withTimestamps();
    }

    /** @return HasMany<StudentGuardian, $this> */
    public function guardianLinks(): HasMany
    {
        return $this->hasMany(StudentGuardian::class);
    }

    /** @return HasMany<StudentEmergencyContact, $this> */
    public function emergencyContacts(): HasMany
    {
        return $this->hasMany(StudentEmergencyContact::class)->orderBy('priority_order');
    }

    /** @return HasMany<StudentPreviousSchool, $this> */
    public function previousSchools(): HasMany
    {
        return $this->hasMany(StudentPreviousSchool::class)->orderByDesc('leaving_date');
    }

    /** @return HasMany<AdmissionApplication, $this> */
    public function admissionApplications(): HasMany
    {
        return $this->hasMany(AdmissionApplication::class)->orderByDesc('application_date');
    }

    /** @return HasMany<StudentDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class)->orderByDesc('created_at');
    }

    /** @return HasMany<StudentEnrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class)->orderByDesc('enrollment_date');
    }

    /** @return HasMany<StudentStatusHistory, $this> */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(StudentStatusHistory::class)->orderByDesc('changed_at');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
