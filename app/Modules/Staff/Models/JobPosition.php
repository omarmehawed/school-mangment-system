<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Modules\SchoolSetup\Models\SchoolDepartment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $staff_category_id
 * @property string $name_ar
 * @property string $name_en
 * @property string $code
 * @property string|null $description
 * @property int|null $default_school_department_id
 * @property int $display_order
 * @property string $status
 */
class JobPosition extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'staff_category_id',
        'name_ar',
        'name_en',
        'code',
        'description',
        'default_school_department_id',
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

    /** @return BelongsTo<StaffCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(StaffCategory::class, 'staff_category_id');
    }

    /** @return BelongsTo<SchoolDepartment, $this> */
    public function defaultDepartment(): BelongsTo
    {
        return $this->belongsTo(SchoolDepartment::class, 'default_school_department_id');
    }

    /** @return HasMany<EmploymentRecord, $this> */
    public function employmentRecords(): HasMany
    {
        return $this->hasMany(EmploymentRecord::class);
    }
}
