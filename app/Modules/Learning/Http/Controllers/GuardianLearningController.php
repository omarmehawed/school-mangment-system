<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\PublicationStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkSubmission;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Models\LessonPublication;
use App\Modules\Learning\Services\LearningProgressService;
use App\Modules\Learning\Services\LearningScopeService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Guardian Minimal Read-Only Learning Home ("This week") using ParentLayout.
 * Strictly read-only: no editing, no submitting on behalf of students.
 */
final class GuardianLearningController extends Controller
{
    public function __construct(
        private readonly LearningScopeService $scopeService,
        private readonly LearningProgressService $progressService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $children = $this->scopeService->guardianStudentsForUser($user);
        $firstChild = $children->first();
        $selectedId = $request->integer('student_id') ?: ($firstChild !== null ? $firstChild->id : 0);
        $selectedChild = $children->firstWhere('id', $selectedId) ?? $children->first();

        $subjects = [];
        $homeworkList = [];
        $releasedFeedback = [];
        $recentLessons = [];
        $attendanceNotes = [];

        if ($selectedChild !== null) {
            $enrollment = $selectedChild->enrollments->first();
            if ($enrollment !== null) {
                $spaces = LearningSpace::query()
                    ->with(['subject', 'schoolClass'])
                    ->where('school_class_id', $enrollment->school_class_id)
                    ->where('academic_year_id', $enrollment->academic_year_id)
                    ->where('status', 'active')
                    ->get();

                $spaceIds = $spaces->pluck('id')->all();

                $subjects = $spaces->map(fn (LearningSpace $sp): array => [
                    'id' => $sp->id,
                    'subject_name_en' => $sp->subject->name_en ?? '',
                    'subject_name_ar' => $sp->subject->name_ar ?? '',
                    'progress' => $this->progressService->spaceProgressForStudent($sp, $selectedChild),
                ])->values()->all();

                $homeworkList = Homework::query()
                    ->with('subject')
                    ->whereIn('learning_space_id', $spaceIds)
                    ->whereIn('status', [HomeworkStatus::Published->value, HomeworkStatus::Closed->value])
                    ->orderByDesc('due_at')
                    ->limit(25)
                    ->get()
                    ->map(static function (Homework $hw) use ($selectedChild): array {
                        $sub = HomeworkSubmission::query()
                            ->where('homework_id', $hw->id)
                            ->where('student_id', $selectedChild->id)
                            ->orderByDesc('attempt_number')
                            ->first();

                        return [
                            'id' => $hw->id,
                            'title' => $hw->title,
                            'subject_name_en' => $hw->subject->name_en ?? '',
                            'subject_name_ar' => $hw->subject->name_ar ?? '',
                            'due_at' => $hw->due_at?->format('Y-m-d H:i'),
                            'status' => $sub !== null ? $sub->status->value : 'assigned',
                            'is_late' => $sub !== null && $sub->is_late,
                            'earned_score' => ($sub !== null && $sub->released_at !== null) ? $sub->earned_score : null,
                            'max_score' => $hw->max_score,
                            'feedback' => ($sub !== null && $sub->released_at !== null) ? $sub->feedback : null,
                        ];
                    })
                    ->values()
                    ->all();

                $releasedFeedback = HomeworkSubmission::query()
                    ->with('homework.subject')
                    ->where('student_id', $selectedChild->id)
                    ->whereNotNull('released_at')
                    ->orderByDesc('released_at')
                    ->limit(10)
                    ->get()
                    ->map(static fn (HomeworkSubmission $s): array => [
                        'homework_title' => $s->homework->title ?? '',
                        'subject_name_en' => $s->homework->subject->name_en ?? '',
                        'earned_score' => $s->earned_score,
                        'max_score' => $s->homework->max_score,
                        'feedback' => $s->feedback,
                        'released_at' => $s->released_at?->format('Y-m-d H:i'),
                    ])
                    ->values()
                    ->all();

                $recentLessons = LessonPublication::query()
                    ->with(['lesson', 'learningSpace.subject'])
                    ->whereIn('learning_space_id', $spaceIds)
                    ->where('status', PublicationStatus::Published->value)
                    ->orderByDesc('published_at')
                    ->limit(10)
                    ->get()
                    ->map(static fn (LessonPublication $p): array => [
                        'title' => $p->lesson->title ?? '',
                        'subject_name_en' => $p->learningSpace->subject->name_en ?? '',
                        'published_at' => $p->published_at?->format('Y-m-d'),
                    ])
                    ->values()
                    ->all();

                $attendanceNotes = AttendanceRecord::query()
                    ->with('session')
                    ->where('student_id', $selectedChild->id)
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get()
                    ->map(static fn (AttendanceRecord $r): array => [
                        'date' => $r->session->session_date->toDateString(),
                        'status' => $r->recorded_status->value,
                    ])
                    ->values()
                    ->all();
            }
        }

        return Inertia::render('portals/parent/guardian-learning', [
            'children' => $children->map(static fn ($c): array => [
                'id' => $c->id,
                'name' => trim(($c->first_name ?? '').' '.($c->father_full_name ?? '')),
                'student_number' => $c->student_number,
            ])->values(),
            'selectedStudentId' => $selectedChild?->id,
            'subjects' => $subjects,
            'homeworkList' => $homeworkList,
            'releasedFeedback' => $releasedFeedback,
            'recentLessons' => $recentLessons,
            'attendanceNotes' => $attendanceNotes,
        ]);
    }
}
