<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Models;

use App\Models\User;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property string $name_en
 * @property string $name_ar
 * @property string $code
 * @property string|null $shift_name
 * @property string|null $description
 * @property Carbon|null $effective_from
 * @property Carbon|null $effective_to
 * @property string $status
 * @property int|null $created_by
 */
class TimetableTemplate extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'name_en',
        'name_ar',
        'code',
        'shift_name',
        'description',
        'effective_from',
        'effective_to',
        'status',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<TimetableTemplatePeriod, $this> */
    public function periods(): HasMany
    {
        return $this->hasMany(TimetableTemplatePeriod::class)
            ->orderBy('display_order')
            ->orderBy('start_time');
    }

    /** @return HasMany<TimetableVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(TimetableVersion::class);
    }

    /**
     * Templates referenced by any published or superseded version are locked against retroactive timing edits.
     */
    public function isLockedByPublishedVersion(): bool
    {
        return $this->versions()
            ->whereIn('status', [
                TimetableVersionStatus::Published->value,
                TimetableVersionStatus::Superseded->value,
            ])
            ->exists();
    }
}
