<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Models;


use App\Concerns\TracksActorAttribution;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $school_profile_id
 * @property string $name_en
 * @property string $name_ar
 * @property string $code
 * @property string $branch_type
 * @property string|null $address
 * @property string|null $phone
 * @property string|null $email
 * @property int|null $manager_user_id
 * @property string $status
 * @property bool $is_default
 * @property array<string, mixed>|null $settings_overrides
 */
class Branch extends Model
{
    use TracksActorAttribution;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'school_profile_id',
        'name_en',
        'name_ar',
        'code',
        'branch_type',
        'address',
        'phone',
        'email',
        'manager_user_id',
        'status',
        'is_default',
        'settings_overrides',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'settings_overrides' => 'array',
        ];
    }

    /**
     * @return BelongsTo<SchoolProfile, $this>
     */
    public function schoolProfile(): BelongsTo
    {
        return $this->belongsTo(SchoolProfile::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_user_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function assignedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_branch_assignments')
            ->withPivot('is_primary')
            ->withTimestamps();
    }
}
