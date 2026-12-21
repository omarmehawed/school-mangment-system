<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Staff\Enums\FloorSupervisorScopeType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $staff_profile_id
 * @property int $branch_id
 * @property int $academic_year_id
 * @property FloorSupervisorScopeType $scope_type
 * @property string|null $floor_label
 * @property Carbon $effective_from
 * @property Carbon|null $effective_to
 * @property bool $is_active
 * @property int|null $assigned_by
 * @property string|null $notes
 */
class FloorSupervisorAssignment extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'staff_profile_id',
        'branch_id',
        'academic_year_id',
        'scope_type',
        'floor_label',
        'effective_from',
        'effective_to',
        'is_active',
        'assigned_by',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'scope_type' => FloorSupervisorScopeType::class,
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Reusable query for Phase 10/11: returns IDs of Academic Classes supervised
     * by a given user on a specific date.
     *
     * @return list<int>
     */
    public static function supervisedClassIdsForUserOnDate(int $userId, Carbon|string $date): array
    {
        $day = $date instanceof Carbon ? $date->toDateString() : Carbon::parse($date)->toDateString();

        $assignments = self::query()
            ->with('classes:id')
            ->whereHas('staffProfile', static fn (Builder $q): Builder => $q->where('user_id', $userId))
            ->where('is_active', true)
            ->whereDate('effective_from', '<=', $day)
            ->where(static function (Builder $q) use ($day): void {
                $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $day);
            })
            ->get();

        $classIds = [];

        foreach ($assignments as $assignment) {
            if ($assignment->scope_type === FloorSupervisorScopeType::Classes) {
                foreach ($assignment->classes as $class) {
                    $classIds[] = $class->id;
                }
            } else {
                // Floor scope: all active classes in the assigned branch and academic year
                $branchClassIds = SchoolClass::query()
                    ->where('branch_id', $assignment->branch_id)
                    ->where('academic_year_id', $assignment->academic_year_id)
                    ->where('status', 'active')
                    ->pluck('id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->all();
                array_push($classIds, ...$branchClassIds);
            }
        }

        return array_values(array_unique($classIds));
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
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

    /** @return BelongsTo<User, $this> */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /** @return BelongsToMany<SchoolClass, $this> */
    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'floor_supervisor_classes')->withTimestamps();
    }
}
