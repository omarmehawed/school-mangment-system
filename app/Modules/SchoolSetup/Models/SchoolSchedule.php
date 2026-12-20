<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_profile_id
 * @property int|null $branch_id
 * @property list<int> $working_days
 * @property string $opening_time
 * @property string $closing_time
 * @property string|null $arrival_time
 * @property string|null $dismissal_time
 * @property list<array{name: string, start: string, end: string}>|null $breaks
 */
class SchoolSchedule extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'school_profile_id',
        'branch_id',
        'working_days',
        'opening_time',
        'closing_time',
        'arrival_time',
        'dismissal_time',
        'breaks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'working_days' => 'array',
            'breaks' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
