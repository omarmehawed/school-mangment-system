<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Models;

use App\Models\User;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $academic_year_id
 * @property int|null $academic_term_id
 * @property int $timetable_template_id
 * @property int $version_number
 * @property string $name_en
 * @property string $name_ar
 * @property TimetableVersionStatus $status
 * @property Carbon|null $effective_from
 * @property Carbon|null $effective_to
 * @property int|null $cloned_from_version_id
 * @property int|null $created_by
 * @property int|null $validated_by
 * @property Carbon|null $validated_at
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property int|null $published_by
 * @property Carbon|null $published_at
 * @property array<string, mixed>|null $validation_summary
 * @property string|null $notes
 */
class TimetableVersion extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'academic_year_id',
        'academic_term_id',
        'timetable_template_id',
        'version_number',
        'name_en',
        'name_ar',
        'status',
        'effective_from',
        'effective_to',
        'cloned_from_version_id',
        'created_by',
        'validated_by',
        'validated_at',
        'approved_by',
        'approved_at',
        'published_by',
        'published_at',
        'validation_summary',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'status' => TimetableVersionStatus::class,
            'effective_from' => 'date',
            'effective_to' => 'date',
            'validated_at' => 'datetime',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
            'validation_summary' => 'array',
        ];
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [
            TimetableVersionStatus::Draft,
            TimetableVersionStatus::Validated,
        ], true);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<AcademicTerm, $this> */
    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    /** @return BelongsTo<TimetableTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(TimetableTemplate::class, 'timetable_template_id');
    }

    /** @return BelongsTo<self, $this> */
    public function clonedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'cloned_from_version_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return BelongsTo<User, $this> */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /** @return HasMany<TimetableEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class);
    }

    /** @return HasMany<TimetableChangeLog, $this> */
    public function changeLogs(): HasMany
    {
        return $this->hasMany(TimetableChangeLog::class)->orderByDesc('id');
    }

    /** @return HasMany<TimetableException, $this> */
    public function exceptions(): HasMany
    {
        return $this->hasMany(TimetableException::class)->orderByDesc('exception_date');
    }

    /** @return HasMany<TimetableChangeRequest, $this> */
    public function changeRequests(): HasMany
    {
        return $this->hasMany(TimetableChangeRequest::class)->orderByDesc('id');
    }
}
