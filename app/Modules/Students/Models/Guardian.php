<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use App\Concerns\TracksActorAttribution;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Guardian / Parent entity — reusable across siblings, independent of User login accounts.
 *
 * @property int $id
 * @property string|null $first_name_ar
 * @property string|null $middle_name_ar
 * @property string|null $last_name_ar
 * @property string|null $first_name_en
 * @property string|null $middle_name_en
 * @property string|null $last_name_en
 * @property string|null $profile_photo_path
 * @property Carbon|null $date_of_birth
 * @property string $primary_phone
 * @property string|null $secondary_phone
 * @property string|null $email
 * @property string|null $occupation
 * @property string|null $workplace
 * @property string|null $address
 * @property string|null $city
 * @property string|null $country
 * @property string $preferred_locale
 * @property string|null $notes
 */
class Guardian extends Model
{
    use SoftDeletes;
    use TracksActorAttribution;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'full_four_part_name',
        'first_name_ar',
        'middle_name_ar',
        'last_name_ar',
        'first_name_en',
        'middle_name_en',
        'last_name_en',
        'profile_photo_path',
        'date_of_birth',
        'national_id',
        'nationality',
        'religion',
        'marital_status',
        'educational_qualification',
        'primary_phone',
        'secondary_phone',
        'whatsapp_number',
        'landline_number',
        'email',
        'occupation',
        'job_title',
        'workplace',
        'company_name',
        'company_address',
        'address',
        'city',
        'country',
        'same_address_as_student',
        'is_deceased',
        'preferred_locale',
        'notes',
    ];

    /** @var list<string> */
    protected $hidden = [
        'national_id',
    ];

    /** @var list<string> */
    protected $appends = ['photo_url', 'avatar_url'];

    public function getPhotoUrlAttribute(): ?string
    {
        $raw = $this->profile_photo_path;
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }
        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://') || str_starts_with($raw, '/')) {
            return $raw;
        }

        return '/storage/'.ltrim($raw, '/');
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->photo_url;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'national_id' => 'encrypted',
            'same_address_as_student' => 'boolean',
            'is_deceased' => 'boolean',
        ];
    }

    public function fullName(string $locale = 'en'): string
    {
        if (trim((string) ($this->full_four_part_name ?? '')) !== '') {
            return trim((string) $this->full_four_part_name);
        }
        $single = trim(implode(' ', array_filter([$this->first_name, $this->last_name])));
        if ($single !== '') {
            return $single;
        }

        $en = trim(implode(' ', array_filter([$this->first_name_en, $this->middle_name_en, $this->last_name_en])));
        $ar = trim(implode(' ', array_filter([$this->first_name_ar, $this->middle_name_ar, $this->last_name_ar])));

        return $locale === 'ar' ? ($ar !== '' ? $ar : $en) : ($en !== '' ? $en : $ar);
    }

    /** @return BelongsToMany<Student, $this> */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_guardians')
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

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<StudentGuardian, $this> */
    public function studentLinks(): HasMany
    {
        return $this->hasMany(StudentGuardian::class);
    }
}
