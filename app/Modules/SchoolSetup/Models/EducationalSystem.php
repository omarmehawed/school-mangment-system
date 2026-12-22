<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Models;

use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $school_profile_id
 * @property string $name_en
 * @property string $name_ar
 * @property string $code
 * @property string|null $description
 * @property int $display_order
 * @property string $status
 */
class EducationalSystem extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'school_profile_id',
        'name_en',
        'name_ar',
        'code',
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

    /** @return BelongsTo<SchoolProfile, $this> */
    public function schoolProfile(): BelongsTo
    {
        return $this->belongsTo(SchoolProfile::class);
    }

    /** @return HasMany<GradeLevel, $this> */
    public function gradeLevels(): HasMany
    {
        return $this->hasMany(GradeLevel::class);
    }

    /** @return HasMany<SchoolClass, $this> */
    public function schoolClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }
}
