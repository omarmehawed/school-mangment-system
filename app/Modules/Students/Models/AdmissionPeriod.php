<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Enums\AdmissionPeriodStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name_en
 * @property string $name_ar
 * @property int $academic_year_id
 * @property int $branch_id
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property int|null $application_capacity
 * @property AdmissionPeriodStatus $status
 * @property string|null $description
 * @property int|null $created_by
 */
class AdmissionPeriod extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name_en',
        'name_ar',
        'academic_year_id',
        'branch_id',
        'start_date',
        'end_date',
        'application_capacity',
        'status',
        'description',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'application_capacity' => 'integer',
            'status' => AdmissionPeriodStatus::class,
        ];
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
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

    /** @return BelongsToMany<GradeLevel, $this> */
    public function eligibleGradeLevels(): BelongsToMany
    {
        return $this->belongsToMany(GradeLevel::class, 'admission_period_grade_levels')->withTimestamps();
    }

    /** @return HasMany<AdmissionDocumentRequirement, $this> */
    public function documentRequirements(): HasMany
    {
        return $this->hasMany(AdmissionDocumentRequirement::class);
    }

    /** @return HasMany<AdmissionApplication, $this> */
    public function applications(): HasMany
    {
        return $this->hasMany(AdmissionApplication::class);
    }
}
