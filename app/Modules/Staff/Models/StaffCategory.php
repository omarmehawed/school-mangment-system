<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name_ar
 * @property string $name_en
 * @property string $code
 * @property string $staff_type
 * @property string|null $description
 * @property int $display_order
 * @property string $status
 */
class StaffCategory extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name_ar',
        'name_en',
        'code',
        'staff_type',
        'description',
        'display_order',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
        ];
    }

    /** @return HasMany<JobPosition, $this> */
    public function jobPositions(): HasMany
    {
        return $this->hasMany(JobPosition::class);
    }
}
