<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $academic_year_id
 * @property string $name_en
 * @property string $name_ar
 * @property string $code
 * @property int $sequence
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property string $status
 */
class AcademicTerm extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'academic_year_id',
        'name_en',
        'name_ar',
        'code',
        'sequence',
        'start_date',
        'end_date',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
