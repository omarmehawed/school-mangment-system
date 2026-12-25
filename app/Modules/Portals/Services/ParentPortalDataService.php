<?php

declare(strict_types=1);

namespace App\Modules\Portals\Services;

use App\Models\User;
use App\Modules\StudentAffairs\Enums\SummonsStatus;
use App\Modules\StudentAffairs\Models\ParentSummons;
use App\Modules\StudentAffairs\Models\StudentRequestType;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentGuardian;
use Illuminate\Notifications\DatabaseNotification;

final class ParentPortalDataService
{
    public function __construct(
        private readonly PortalAccessService $accessService,
        private readonly StudentPortalDataService $studentDataService,
        private readonly PortalUnifiedRequestService $requestService,
    ) {}

    /**
     * Full Parent Portal dashboard payload:
     * - "All Children" overview (only unblocked children)
     * - Selected child detailed sections (strict IDOR enforced)
     * - Unified requests list + request types
     * - Notification preferences & notifications
     *
     * @return array<string, mixed>
     */
    public function buildDashboard(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
        ?string $month = null,
    ): array {
        $links = $this->accessService->unblockedGuardianLinks($guardian);

        if ($selectedChildId !== null) {
            $selectedLink = $this->accessService->assertGuardianCanAccessStudent($guardian, $selectedChildId);
        } else {
            /** @var StudentGuardian|null $selectedLink */
            $selectedLink = $links->first();
        }

        $childrenOverview = [];
        foreach ($links as $link) {
            /** @var Student $child */
            $child = $link->student;
            $sections = $this->studentDataService->buildStudentSections($child, $month, true);

            $openSummonsCount = ParentSummons::query()
                ->where('student_id', $child->id)
                ->whereIn('summons_status', [
                    SummonsStatus::Sent->value,
                    SummonsStatus::Scheduled->value,
                    SummonsStatus::Acknowledged->value,
                ])
                ->count();

            $latestTerm = $sections['results']['term_results'][0] ?? null;

            $childrenOverview[] = [
                'id' => $child->id,
                'student_number' => $child->student_number,
                'full_name_en' => $child->fullName('en'),
                'full_name_ar' => $child->fullName('ar'),
                'relationship_type' => $link->relationship_type,
                'grade_level_en' => $sections['student']['grade_level_en'],
                'grade_level_ar' => $sections['student']['grade_level_ar'],
                'class_name_en' => $sections['student']['class_name_en'],
                'class_name_ar' => $sections['student']['class_name_ar'],
                'attendance_rate' => $sections['attendance']['summary']['rate'],
                'pending_homework_count' => count($sections['home']['upcoming_homework']),
                'upcoming_exams_count' => count($sections['home']['upcoming_exams']),
                'latest_result_percentage' => $latestTerm !== null ? $latestTerm['percentage'] : null,
                'open_summons_count' => $openSummonsCount,
                'finance_enabled' => $this->accessService->isFinanceEnabledForLink($link),
            ];
        }

        $selectedChildData = null;
        if ($selectedLink !== null) {
            /** @var Student $selectedStudent */
            $selectedStudent = $selectedLink->student;
            $sections = $this->studentDataService->buildStudentSections($selectedStudent, $month, true);
            $summons = $this->buildSummons($selectedStudent);

            $selectedChildData = [
                'student' => $sections['student'],
                'home' => $sections['home'],
                'learning' => $sections['learning'],
                'attendance' => $sections['attendance'],
                'results' => $sections['results'],
                'academic_history' => $sections['academic_history'],
                'summons' => $summons,
                'finance_enabled' => $this->accessService->isFinanceEnabledForLink($selectedLink),
            ];
        }

        $preferences = $this->accessService->getOrCreatePreferences($user);
        $notifications = $user->notifications()
            ->latest('created_at')
            ->limit(20)
            ->get()
            ->map(static fn (DatabaseNotification $n): array => [
                'id' => $n->id,
                'type' => $n->type,
                'data' => $n->data,
                'read_at' => $n->read_at?->toIso8601String(),
                'created_at' => $n->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        $requestTypes = StudentRequestType::query()
            ->where('status', 'active')
            ->orderBy('name_en')
            ->get()
            ->map(static fn (StudentRequestType $t): array => [
                'id' => $t->id,
                'name_en' => $t->name_en,
                'name_ar' => $t->name_ar,
            ])
            ->values()
            ->all();

        return [
            'guardian' => [
                'id' => $guardian->id,
                'full_name_en' => $guardian->fullName('en'),
                'full_name_ar' => $guardian->fullName('ar'),
                'email' => $guardian->email,
                'primary_phone' => $guardian->primary_phone,
            ],
            'children' => $childrenOverview,
            'selected_child_id' => $selectedLink?->student_id,
            'selected_child' => $selectedChildData,
            'requests' => $this->requestService->listForGuardian($guardian, $selectedLink?->student_id),
            'request_types' => $requestTypes,
            'preferences' => [
                'digest_enabled' => $preferences->digest_enabled,
                'attendance_alerts' => $preferences->attendance_alerts,
                'homework_alerts' => $preferences->homework_alerts,
                'exam_alerts' => $preferences->exam_alerts,
                'result_alerts' => $preferences->result_alerts,
            ],
            'notifications' => $notifications,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildSummons(Student $student): array
    {
        return array_values(ParentSummons::query()
            ->where('student_id', $student->id)
            ->orderByDesc('scheduled_date')
            ->limit(20)
            ->get()
            ->map(static fn (ParentSummons $s): array => [
                'id' => $s->id,
                'summons_number' => $s->summons_number,
                'reason' => $s->summons_reason,
                'priority' => $s->priority,
                'scheduled_date' => $s->scheduled_date->toDateString(),
                'scheduled_time' => $s->scheduled_time,
                'location' => $s->location,
                'instructions' => $s->instructions_to_guardian,
                'status' => $s->summons_status->value,
                'acknowledged_at' => $s->acknowledged_at?->toIso8601String(),
            ])
            ->all());
    }
}
