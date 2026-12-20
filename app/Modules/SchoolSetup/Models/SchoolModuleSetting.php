<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $school_profile_id
 * @property string $module_key
 * @property bool $is_enabled
 * @property Carbon|null $enabled_at
 * @property Carbon|null $disabled_at
 * @property array<string, mixed>|null $settings
 */
class SchoolModuleSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'school_profile_id',
        'module_key',
        'is_enabled',
        'enabled_at',
        'disabled_at',
        'settings',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'enabled_at' => 'datetime',
            'disabled_at' => 'datetime',
            'settings' => 'array',
        ];
    }
}
