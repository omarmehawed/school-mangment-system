<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use App\Concerns\TracksActorAttribution;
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
    use TracksActorAttribution;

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
        'photo_path',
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
        'is_platform_suspended',
        'platform_suspension_type',
        'platform_suspended_reason',
        'platform_suspended_until',
        'platform_suspended_at',
        'platform_suspended_by',
        'unblock_requested_at',
        'unblock_request_note',
        'created_by',
        'updated_by',
    ];

    /** @var list<string> */
    protected $hidden = [
        'identification_number',
        'medical_allergies',
        'medical_emergency_notes',
    ];

    /** @var list<string> */
    protected $appends = ['photo_url', 'photo_thumb_url', 'avatar_url', 'avatar_thumb_url'];

    public function getPhotoUrlAttribute(): ?string
    {
        $raw = $this->photo_path ?: $this->profile_photo_path;
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }
        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://') || str_starts_with($raw, '/')) {
            return $raw;
        }

        return '/storage/'.ltrim($raw, '/');
    }

    public function getPhotoThumbUrlAttribute(): ?string
    {
        $raw = $this->photo_path ?: $this->profile_photo_path;
        if (is_string($raw) && str_starts_with($raw, 'official-photos/')) {
            $thumb = \App\Services\OfficialPhotoValidatorService::thumbPathFor($raw);
            if ($thumb !== null) {
                return '/storage/'.ltrim($thumb, '/');
            }
        }

        return $this->photo_url;
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->photo_url;
    }

    public function getAvatarThumbUrlAttribute(): ?string
    {
        return $this->photo_thumb_url;
    }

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
            'is_platform_suspended' => 'boolean',
            'platform_suspended_until' => 'datetime',
            'platform_suspended_at' => 'datetime',
            'unblock_requested_at' => 'datetime',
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
        return app(\App\Modules\Auth\Services\AuthorizationScopeService::class)->applyStudentScope($query, $user);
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

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return BelongsTo<User, $this> */
    public function platformSuspender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'platform_suspended_by');
    }

    public const array SUSPENSION_TYPES = [
        'financial',
        'disciplinary',
        'missing_documents',
        'administrative',
        'other',
    ];

    /**
     * Auto-expires ONLY timed suspensions (e.g., temporary disciplinary suspensions)
     * whose `platform_suspended_until` timestamp has passed.
     */
    public function checkAndClearExpiredSuspension(): bool
    {
        if (! $this->is_platform_suspended || $this->platform_suspended_until === null) {
            return false;
        }

        if ($this->platform_suspended_until->isPast()) {
            $this->forceFill([
                'is_platform_suspended' => false,
                'platform_suspension_type' => null,
                'platform_suspended_reason' => null,
                'platform_suspended_until' => null,
                'platform_suspended_at' => null,
                'platform_suspended_by' => null,
                'unblock_requested_at' => null,
                'unblock_request_note' => null,
            ])->save();

            return true;
        }

        return false;
    }
}
