<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Models;

use App\Models\User;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property int $academic_year_id
 * @property int|null $academic_term_id
 * @property int $branch_id
 * @property int $timetable_template_id
 * @property int $version_number
 * @property Carbon $effective_from
 * @property Carbon $effective_to
 * @property TimetableVersionStatus $status
 * @property int|null $cloned_from_version_id
 * @property int|null $created_by
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property int|null $published_by
 * @property Carbon|null $published_at
 * @property string|null $override_reason
 * @property int|null $override_approved_by
 * @property string|null $notes
 */
class TimetableVersion extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name', 'code', 'academic_year_id', 'academic_term_id', 'branch_id',
        'timetable_template_id', 'version_number', 'effective_from', 'effective_to',
        'status', 'cloned_from_version_id', 'created_by', 'approved_by', 'approved_at',
        'published_by', 'published_at', 'override_reason', 'override_approved_by', 'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'status' => TimetableVersionStatus::class,
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Branch-scoped visibility helper for non-school-wide roles.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSchoolAdministrator() || $user->hasAnyRole(['Principal'])) {
            return $query;
        }

        $branchIds = DB::table('user_branch_assignments')
            ->where('user_id', $user->id)
            ->pluck('branch_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($branchIds === []) {
            return $query;
        }

        return $query->whereIn('branch_id', $branchIds);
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

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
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

    /** @return HasMany<TimetableEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class);
    }

    /** @return HasMany<TimetableException, $this> */
    public function exceptions(): HasMany
    {
        return $this->hasMany(TimetableException::class);
    }

    /** @return HasMany<TimetableChangeLog, $this> */
    public function changeLogs(): HasMany
    {
        return $this->hasMany(TimetableChangeLog::class)->orderByDesc('created_at');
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
}
