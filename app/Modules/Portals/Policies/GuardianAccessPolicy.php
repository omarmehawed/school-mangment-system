<?php

declare(strict_types=1);

namespace App\Modules\Portals\Policies;

use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Core\Services\ReferenceDataCacheService;
use App\Modules\Portals\Enums\GuardianAbility;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentGuardian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * P0-7: Single authoritative source of truth for guardian ↔ student authorization.
 *
 * Enforces uniformly across all controllers, services, and query scopes:
 * - Guardian user account is active
 * - Student is not soft-deleted
 * - Link is not blocked (portal_access_blocked = false)
 * - Link effective window is active in the school timezone (effective_from <= today <= effective_to)
 * - Ability-specific flags (can_view_academic / can_view_financial / is_financial_responsible / communications)
 */
final class GuardianAccessPolicy
{
    public function schoolToday(): string
    {
        $tz = (string) config('app.timezone', 'UTC');
        try {
            $context = app(ReferenceDataCacheService::class)->schoolContext();
            $locTz = $context['localization']['timezone'] ?? null;
            if (is_string($locTz) && $locTz !== '') {
                $tz = $locTz;
            }
        } catch (\Throwable) {
            // Fall back to app.timezone if localization table is not seeded in minimal tests.
        }

        return Carbon::now($tz)->toDateString();
    }

    /**
     * Applies unified active-link constraints to a StudentGuardian query.
     *
     * @param  Builder<StudentGuardian>  $query
     * @return Builder<StudentGuardian>
     */
    public function applyActiveLinkConstraints(
        Builder $query,
        User $guardianUser,
        GuardianAbility $ability = GuardianAbility::Any,
    ): Builder {
        if (! $this->isUserActive($guardianUser)) {
            return $query->whereRaw('1 = 0');
        }

        $today = $this->schoolToday();

        $query
            ->where('portal_access_blocked', false)
            ->where(static function (Builder $q) use ($today): void {
                $q->whereNull('effective_from')
                    ->orWhereDate('effective_from', '<=', $today);
            })
            ->where(static function (Builder $q) use ($today): void {
                $q->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $today);
            })
            ->whereHas('guardian', static fn (Builder $g) => $g->where('user_id', $guardianUser->id))
            ->whereHas('student');

        return match ($ability) {
            GuardianAbility::Academic => $query->where('can_view_academic', true),
            GuardianAbility::Financial, GuardianAbility::Pay => $query->where(static function (Builder $q): void {
                $q->where('can_view_financial', true)
                    ->orWhere('is_financial_responsible', true);
            }),
            GuardianAbility::Summons => $query->where('can_receive_school_communications', true),
            GuardianAbility::Any, GuardianAbility::Documents, GuardianAbility::Requests => $query,
        };
    }

    /**
     * @return Builder<StudentGuardian>
     */
    public function activeLinksQuery(User $guardianUser, GuardianAbility $ability = GuardianAbility::Any): Builder
    {
        return $this->applyActiveLinkConstraints(StudentGuardian::query(), $guardianUser, $ability)
            ->orderByDesc('is_primary_contact')
            ->orderBy('id');
    }

    /**
     * @return Builder<Student>
     */
    public function linkedStudentsQuery(User $guardianUser, GuardianAbility $ability = GuardianAbility::Any): Builder
    {
        return $this->scopeStudentsForGuardianUser(Student::query(), $guardianUser, $ability);
    }

    /**
     * Scopes a Student query to students visible to the guardian user for the given ability or legacy flag.
     *
     * @param  Builder<Student>  $query
     * @return Builder<Student>
     */
    public function scopeStudentsForGuardianUser(
        Builder $query,
        User $guardianUser,
        GuardianAbility|string|null $abilityOrFlag = null,
    ): Builder {
        if (! $this->isUserActive($guardianUser)) {
            return $query->whereRaw('1 = 0');
        }

        $ability = match (true) {
            $abilityOrFlag instanceof GuardianAbility => $abilityOrFlag,
            $abilityOrFlag === 'can_view_academic' => GuardianAbility::Academic,
            $abilityOrFlag === 'can_view_financial' => GuardianAbility::Financial,
            $abilityOrFlag === 'can_receive_school_communications' => GuardianAbility::Summons,
            default => GuardianAbility::Any,
        };

        $legacyPickUp = $abilityOrFlag === 'can_pick_up';

        return $query->whereHas('guardianLinks', function (Builder $linkQuery) use ($guardianUser, $ability, $legacyPickUp): void {
            $this->applyActiveLinkConstraints($linkQuery, $guardianUser, $ability);
            if ($legacyPickUp) {
                $linkQuery->where('can_pick_up', true);
            }
        });
    }

    public function canAccess(
        User $guardianUser,
        int|Student $student,
        GuardianAbility $ability = GuardianAbility::Any,
    ): bool {
        $studentId = $student instanceof Student ? $student->id : $student;

        return $this->activeLinksQuery($guardianUser, $ability)
            ->where('student_id', $studentId)
            ->exists();
    }

    public function assertCanAccess(
        User $guardianUser,
        int|Student $student,
        GuardianAbility $ability = GuardianAbility::Any,
    ): StudentGuardian {
        $studentId = $student instanceof Student ? $student->id : $student;

        /** @var StudentGuardian|null $link */
        $link = $this->activeLinksQuery($guardianUser, $ability)
            ->with(['student'])
            ->where('student_id', $studentId)
            ->first();

        if ($link === null) {
            abort(403, 'You do not have portal access to this student for this action.');
        }

        return $link;
    }

    private function isUserActive(User $user): bool
    {
        return $user->status === AccountStatus::Active;
    }
}
