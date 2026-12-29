<?php

declare(strict_types=1);

namespace App\Modules\Academic\Services;

use App\Models\User;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Staff\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Builder;

/**
 * LR-1 / X-6: Single uncached resolver enforcing the full teaching authorization chain:
 * User -> StaffProfile -> TeacherProfile -> TeachingAssignment (active, current year)
 *      -> Subject -> SchoolClass (GradeLevel, AcademicYear, Branch).
 *
 * Intentionally never cached across requests so assignment changes take effect immediately.
 */
final class TeachingScopeResolver
{
    public function hasSchoolWideAuthoringScope(User $user): bool
    {
        return $user->isSchoolAdministrator()
            || $user->can('learning_content.author_all');
    }

    /**
     * Resolves the current academic year ID (or null if none is marked current).
     */
    public function currentAcademicYearId(): ?int
    {
        $id = AcademicYear::query()
            ->where('is_current', true)
            ->orderByDesc('id')
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * Returns an Eloquent Builder over active TeachingAssignments for the given teacher user
     * in the specified (or current) academic year, honoring effective_from/effective_to windows.
     *
     * @return Builder<TeachingAssignment>
     */
    public function activeAssignmentsQuery(User $user, ?int $academicYearId = null): Builder
    {
        $yearId = $academicYearId ?? $this->currentAcademicYearId();
        $today = now()->toDateString();

        $query = TeachingAssignment::query()
            ->where('is_active', true)
            ->where('status', 'active')
            ->where(static function (Builder $q) use ($today): void {
                $q->whereNull('effective_from')
                    ->orWhereDate('effective_from', '<=', $today);
            })
            ->where(static function (Builder $q) use ($today): void {
                $q->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $today);
            })
            ->whereHas('teacherProfile.staffProfile', static fn (Builder $sq) => $sq->where('user_id', $user->id));

        if ($yearId !== null) {
            $query->where('academic_year_id', $yearId);
        } else {
            // No current academic year exists -> fail closed.
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    /**
     * Returns null if the user has school-wide authoring scope, or the distinct subject IDs
     * the teacher is actively assigned to teach in the target (or current) academic year.
     *
     * @return list<int>|null
     */
    public function allowedSubjectIds(User $user, ?int $academicYearId = null): ?array
    {
        if ($this->hasSchoolWideAuthoringScope($user)) {
            return null;
        }

        return array_values(
            $this->activeAssignmentsQuery($user, $academicYearId)
                ->distinct()
                ->pluck('subject_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all()
        );
    }

    /**
     * Validates the full chain: Teacher -> TeachingAssignment -> Subject -> Class/Grade -> AcademicYear -> Branch.
     */
    public function canTeach(
        User $user,
        int $subjectId,
        ?int $schoolClassId = null,
        ?int $gradeLevelId = null,
        ?int $branchId = null,
        ?int $academicYearId = null,
    ): bool {
        if ($this->hasSchoolWideAuthoringScope($user)) {
            return true;
        }

        $query = $this->activeAssignmentsQuery($user, $academicYearId)
            ->where('subject_id', $subjectId);

        if ($schoolClassId !== null) {
            $query->where('school_class_id', $schoolClassId);
        }

        if ($gradeLevelId !== null || $branchId !== null) {
            $query->whereHas('schoolClass', static function (Builder $cq) use ($gradeLevelId, $branchId): void {
                if ($gradeLevelId !== null) {
                    $cq->where('grade_level_id', $gradeLevelId);
                }
                if ($branchId !== null) {
                    $cq->where('branch_id', $branchId);
                }
            });
        }

        return $query->exists();
    }

    /**
     * Aborts with 403 if the user is not authorized to author/manage content for the subject/class/grade/branch.
     */
    public function assertCanManageSubject(
        User $user,
        ?int $subjectId,
        ?int $schoolClassId = null,
        ?int $gradeLevelId = null,
        ?int $branchId = null,
        ?int $academicYearId = null,
    ): void {
        if ($this->hasSchoolWideAuthoringScope($user)) {
            return;
        }

        if ($subjectId === null) {
            abort(403, 'Subject assignment is required for teacher-scoped content operations.');
        }

        if (! $this->canTeach($user, $subjectId, $schoolClassId, $gradeLevelId, $branchId, $academicYearId)) {
            abort(403, 'You are not assigned to teach this subject for the current academic year.');
        }
    }
}
