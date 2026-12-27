<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Models;


use App\Concerns\TracksActorAttribution;
use App\Modules\SchoolSetup\Enums\AcademicYearStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $school_profile_id
 * @property string $name_en
 * @property string $name_ar
 * @property string $code
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property AcademicYearStatus $status
 * @property bool $is_current
 * @property string|null $description
 */
class AcademicYear extends Model
{
    use TracksActorAttribution;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'school_profile_id',
        'name_en',
        'name_ar',
        'code',
        'start_date',
        'end_date',
        'status',
        'is_current',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => AcademicYearStatus::class,
            'is_current' => 'boolean',
        ];
    }

    /**
     * @return HasMany<AcademicTerm, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(AcademicTerm::class)->orderBy('sequence');
    }
}
