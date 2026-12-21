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
 * @property string|null $description
 * @property string $status
 */
class EmploymentType extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name_ar',
        'name_en',
        'code',
        'description',
        'status',
    ];

    /** @return HasMany<EmploymentRecord, $this> */
    public function employmentRecords(): HasMany
    {
        return $this->hasMany(EmploymentRecord::class);
    }
}
