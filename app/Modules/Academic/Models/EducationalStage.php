<?php

declare(strict_types=1);

namespace App\Modules\Academic\Models;


use App\Concerns\TracksActorAttribution;
use App\Modules\Academic\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name_ar
 * @property string $name_en
 * @property string $code
 * @property string|null $description
 * @property int $display_order
 * @property int|null $min_age
 * @property int|null $max_age
 * @property RecordStatus $status
 * @property bool $student_portal_enabled
 */
class EducationalStage extends Model
{
    use TracksActorAttribution;

    /** @var list<string> */
    protected $fillable = [
        'name_ar', 'name_en', 'code', 'description',
        'display_order', 'min_age', 'max_age', 'status',
        'student_portal_enabled',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'min_age' => 'integer',
            'max_age' => 'integer',
            'status' => RecordStatus::class,
            'student_portal_enabled' => 'boolean',
        ];
    }

    /** @return HasMany<GradeLevel, $this> */
    public function gradeLevels(): HasMany
    {
        return $this->hasMany(GradeLevel::class)->orderBy('display_order');
    }
}
