<?php

declare(strict_types=1);

namespace App\Modules\Academic\Models;


use App\Concerns\TracksActorAttribution;
use App\Modules\Academic\Enums\ClassroomType;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Physical Classroom / Facility (independent from Academic Classes).
 *
 * @property int $id
 * @property int $branch_id
 * @property string $name
 * @property string $code
 * @property string|null $building
 * @property string|null $floor
 * @property string|null $room_number
 * @property ClassroomType $room_type
 * @property int $capacity
 * @property list<string>|null $facilities
 * @property string|null $description
 * @property RecordStatus $status
 */
class Classroom extends Model
{
    use TracksActorAttribution;

    /** @var list<string> */
    protected $fillable = [
        'branch_id', 'name', 'code', 'building', 'floor', 'room_number',
        'room_type', 'capacity', 'facilities', 'description', 'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'room_type' => ClassroomType::class,
            'capacity' => 'integer',
            'facilities' => 'array',
            'status' => RecordStatus::class,
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return HasMany<SchoolClass, $this> */
    public function schoolClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'classroom_id');
    }
}
