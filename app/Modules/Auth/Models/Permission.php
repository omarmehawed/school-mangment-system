<?php

declare(strict_types=1);

namespace App\Modules\Auth\Models;

use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * @property int $id
 * @property string $name
 * @property string $guard_name
 * @property string $module
 * @property string|null $display_name_en
 * @property string|null $display_name_ar
 * @property string|null $description_en
 * @property string|null $description_ar
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Permission extends SpatiePermission
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'guard_name',
        'module',
        'display_name_en',
        'display_name_ar',
        'description_en',
        'description_ar',
    ];
}
