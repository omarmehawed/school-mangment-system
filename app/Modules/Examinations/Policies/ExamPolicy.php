<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Policies;

use App\Models\User;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Services\ExamScopeService;

final class ExamPolicy
{
    public function __construct(
        private readonly ExamScopeService $scopeService,
    ) {}

    public function view(User $user, Exam $exam): bool
    {
        return $user->can('examinations.view') && $this->scopeService->canAccessExam($user, $exam);
    }

    public function create(User $user): bool
    {
        return $user->can('examinations.create') || $user->can('examinations.manage');
    }

    public function update(User $user, Exam $exam): bool
    {
        return ($user->can('examinations.manage') || $user->can('examinations.create'))
            && $this->scopeService->canAccessExam($user, $exam);
    }

    public function managePapers(User $user, Exam $exam): bool
    {
        return $user->can('examinations.papers.manage') && $this->scopeService->canAccessExam($user, $exam);
    }

    public function approvePapers(User $user, Exam $exam): bool
    {
        return $user->can('examinations.papers.approve') && $this->scopeService->canAccessExam($user, $exam);
    }

    public function manageCommittees(User $user, Exam $exam): bool
    {
        return $user->can('examinations.committees.manage') && $this->scopeService->canAccessExam($user, $exam);
    }

    public function invigilate(User $user, Exam $exam): bool
    {
        return ($user->can('examinations.invigilate') || $user->can('examinations.committees.manage'))
            && $this->scopeService->canAccessExam($user, $exam);
    }

    public function grade(User $user, Exam $exam): bool
    {
        return ($user->can('examinations.grading.grade') || $user->can('examinations.grading.moderate'))
            && $this->scopeService->canAccessExam($user, $exam);
    }

    public function moderate(User $user, Exam $exam): bool
    {
        return $user->can('examinations.grading.moderate') && $this->scopeService->canAccessExam($user, $exam);
    }

    public function publish(User $user, Exam $exam): bool
    {
        return $user->can('examinations.publish') && $this->scopeService->canAccessExam($user, $exam);
    }

    public function manageIncidents(User $user, Exam $exam): bool
    {
        return ($user->can('examinations.incidents.manage') || $user->can('examinations.invigilate'))
            && $this->scopeService->canAccessExam($user, $exam);
    }
}
