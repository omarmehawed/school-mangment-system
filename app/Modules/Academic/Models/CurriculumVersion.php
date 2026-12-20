<?php

declare(strict_types=1);

namespace App\Modules\Academic\Models;

use App\Modules\Academic\Enums\CurriculumVersionStatus;
use App\Modules\SchoolSetup\Models\AcademicYear;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $curriculum_id
 * @property string $version_number
 * @property string $version_name
 * @property int|null $academic_year_id
 * @property Carbon $effective_from
 * @property Carbon|null $effective_to
 * @property string|null $change_notes
 * @property CurriculumVersionStatus $status
 */
class CurriculumVersion extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'curriculum_id', 'version_number', 'version_name', 'academic_year_id',
        'effective_from', 'effective_to', 'change_notes', 'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_to' => 'date',
            'status' => CurriculumVersionStatus::class,
        ];
    }

    /** @return BelongsTo<Curriculum, $this> */
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return HasMany<CurriculumUnit, $this> */
    public function units(): HasMany
    {
        return $this->hasMany(CurriculumUnit::class)->orderBy('sequence_number');
    }
}
