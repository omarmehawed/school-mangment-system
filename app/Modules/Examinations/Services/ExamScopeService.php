<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use App\Models\User;
use App\Modules\Attendance\Services\AttendanceScopeService;
use App\Modules\Auth\Models\Role;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamInvigilatorAssignment;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;

/**
 * Enforces branch, teacher (via Phase 07 teaching_assignments), and invigilator scoping.
 */
final class ExamScopeService
{
    public function __construct(
        private readonly AttendanceScopeService $attendanceScope,
    ) {}

    /**
     * Returns null when the user has unrestricted school-wide branch access.
     *
     * @return list<int>|null
     */
    public function accessibleBranchIds(User $user): ?array
    {
        if ($user->hasRole(Role::SCHOOL_ADMINISTRATOR)) {
            return null;
        }

        return $this->attendanceScope->accessibleBranchIds($user);
    }

    /**
     * Returns null for unrestricted access to all exams, or a concrete list of exam IDs.
     *
     * @return list<int>|null
     */
    public function accessibleExamIds(User $user): ?array
    {
        if ($user->hasRole(Role::SCHOOL_ADMINISTRATOR)) {
            return null;
        }

        $hasBroadExamPermission = $user->can('examinations.manage')
            || $user->can('examinations.committees.manage')
            || $user->can('examinations.grading.moderate')
            || $user->can('examinations.publish')
            || $user->can('examinations.papers.approve')
            || $user->can('examinations.reports.view');

        $branchIds = $this->accessibleBranchIds($user);

        if ($hasBroadExamPermission) {
            if ($branchIds === null) {
                return null;
            }

            /** @var list<int> $ids */
            $ids = Exam::query()
                ->whereIn('branch_id', $branchIds)
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->values()
                ->all();

            return $ids;
        }

        $ids = [];

        // Exams created by this user
        $createdIds = Exam::query()
            ->where('created_by', $user->id)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $ids = array_merge($ids, $createdIds);

        // Teacher scope via Phase 07 teaching_assignments
        $staff = $this->staffProfileFor($user);
        if ($staff !== null) {
            $teacherProfile = TeacherProfile::query()->where('staff_profile_id', $staff->id)->first();
            if ($teacherProfile !== null) {
                $assignments = TeachingAssignment::query()
                    ->where('teacher_profile_id', $teacherProfile->id)
                    ->where('is_active', true)
                    ->get(['school_class_id', 'subject_id', 'academic_year_id']);

                if ($assignments->isNotEmpty()) {
                    $teacherExamIds = Exam::query()
                        ->where(static function ($q) use ($assignments): void {
                            foreach ($assignments as $a) {
                                $q->orWhere(static function ($sub) use ($a): void {
                                    $sub->where('subject_id', $a->subject_id)
                                        ->where('academic_year_id', $a->academic_year_id)
                                        ->whereHas('targetClasses', static fn ($cq) => $cq->where('school_classes.id', $a->school_class_id));
                                });
                            }
                        })
                        ->pluck('id')
                        ->map(static fn ($id): int => (int) $id)
                        ->all();
                    $ids = array_merge($ids, $teacherExamIds);
                }
            }

            // Invigilator scope
            $invigilatorExamIds = ExamInvigilatorAssignment::query()
                ->where(static function ($q) use ($staff): void {
                    $q->where('staff_profile_id', $staff->id)
                        ->orWhere('replaced_by_staff_id', $staff->id);
                })
                ->pluck('exam_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();
            $ids = array_merge($ids, $invigilatorExamIds);
        }

        return array_values(array_unique($ids));
    }

    public function canAccessExam(User $user, Exam $exam): bool
    {
        $allowed = $this->accessibleExamIds($user);

        return $allowed === null || in_array($exam->id, $allowed, true);
    }

    public function canAccessBranch(User $user, int $branchId): bool
    {
        $branchIds = $this->accessibleBranchIds($user);

        return $branchIds === null || in_array($branchId, $branchIds, true);
    }

    public function staffProfileFor(User $user): ?StaffProfile
    {
        return StaffProfile::query()->where('user_id', $user->id)->first();
    }
}
