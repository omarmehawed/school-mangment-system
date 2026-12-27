<?php

namespace App\Models;

use App\Concerns\TracksActorAttribution;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Models\AuthenticationLog;
use App\Modules\Auth\Models\Role;
use App\Shared\Enums\Locale;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $username
 * @property string|null $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property AccountStatus $status
 * @property string|null $phone
 * @property Locale $preferred_locale
 * @property Carbon|null $last_login_at
 * @property Carbon|null $password_changed_at
 * @property bool $must_change_password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name',
    'username',
    'email',
    'password',
    'status',
    'phone',
    'avatar_path',
    'preferred_locale',
    'last_login_at',
    'password_changed_at',
    'must_change_password',
    'created_by',
    'updated_by',
    'deleted_by',
])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, SoftDeletes, TracksActorAttribution, TwoFactorAuthenticatable;

    /** @var list<string> */
    protected $appends = ['avatar_url', 'avatar_thumb_url', 'avatar'];

    public function getAvatarUrlAttribute(): ?string
    {
        if (! is_string($this->avatar_path) || trim($this->avatar_path) === '') {
            return null;
        }
        if (str_starts_with($this->avatar_path, 'http://') || str_starts_with($this->avatar_path, 'https://') || str_starts_with($this->avatar_path, '/')) {
            return $this->avatar_path;
        }

        return '/storage/'.ltrim($this->avatar_path, '/');
    }

    public function getAvatarThumbUrlAttribute(): ?string
    {
        $raw = $this->avatar_path;
        if (is_string($raw) && str_starts_with($raw, 'official-photos/')) {
            $thumb = \App\Services\OfficialPhotoValidatorService::thumbPathFor($raw);
            if ($thumb !== null) {
                return '/storage/'.ltrim($thumb, '/');
            }
        }

        return $this->avatar_url;
    }

    public function getAvatarAttribute(): ?string
    {
        return $this->avatar_url;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => AccountStatus::class,
            'preferred_locale' => Locale::class,
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'must_change_password' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Accounts without an email address (e.g., young students) are not blocked by email verification.
     */
    public function hasVerifiedEmail(): bool
    {
        if ($this->email === null || $this->email === '') {
            return true;
        }

        return $this->email_verified_at !== null;
    }

    public function isActive(): bool
    {
        return $this->status === AccountStatus::Active;
    }

    public function isSchoolAdministrator(): bool
    {
        return $this->hasRole(Role::SCHOOL_ADMINISTRATOR);
    }

    /**
     * @return HasMany<AuthenticationLog, $this>
     */
    public function authenticationLogs(): HasMany
    {
        return $this->hasMany(AuthenticationLog::class)->latest('created_at');
    }
}
