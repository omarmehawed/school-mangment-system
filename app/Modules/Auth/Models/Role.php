<?php

declare(strict_types=1);

namespace App\Modules\Auth\Models;

use App\Modules\Auth\Enums\AuthorizationScope;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property int $id
 * @property string $name
 * @property string $guard_name
 * @property string|null $display_name_en
 * @property string|null $display_name_ar
 * @property string|null $description_en
 * @property string|null $description_ar
 * @property bool $is_system
 * @property bool $is_protected
 * @property bool $is_active
 * @property AuthorizationScope $scope
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Role extends SpatieRole
{
    public const string SCHOOL_ADMINISTRATOR = 'School Administrator';

    public const string CUSTOM_OTHER = 'custom_other';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'guard_name',
        'display_name_en',
        'display_name_ar',
        'description_en',
        'description_ar',
        'is_system',
        'is_protected',
        'is_active',
        'scope',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_protected' => 'boolean',
            'is_active' => 'boolean',
            'scope' => AuthorizationScope::class,
        ];
    }

    public function localizedName(string $locale = 'en'): string
    {
        if ($locale === 'ar' && is_string($this->display_name_ar) && $this->display_name_ar !== '') {
            return $this->display_name_ar;
        }

        return is_string($this->display_name_en) && $this->display_name_en !== ''
            ? $this->display_name_en
            : $this->name;
    }
}
