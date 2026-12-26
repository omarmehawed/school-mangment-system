<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Examinations\Enums\ExamDeliveryMode;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Enums\ExamScoringRule;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Services\ExamConflictValidationService;
use App\Modules\Examinations\Services\ExamNotificationService;
use App\Modules\Examinations\Services\ExamParticipationSyncService;
use App\Modules\Examinations\Services\ExamScopeService;
use App\Modules\Examinations\StateMachines\ExamLifecycleMachine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

final class ExamController extends Controller
{
    public function __construct(
        private readonly ExamScopeService $scopeService,
        private readonly ExamLifecycleMachine $lifecycleMachine,
        private readonly ExamConflictValidationService $conflictValidator,
        private readonly ExamParticipationSyncService $participationSync,
        private readonly ExamNotificationService $notificationService,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:60', 'unique:exams,code'],
            'exam_type_id' => ['required', 'integer', 'exists:exam_types,id'],
            'exam_period_id' => ['nullable', 'integer', 'exists:exam_periods,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'title' => ['required', 'string', 'max:255'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:1000'],
            'pass_mark' => ['required', 'numeric', 'min:0', 'lte:max_score'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:600'],
            'window_start_at' => ['nullable', 'date'],
            'window_end_at' => ['nullable', 'date', 'after:window_start_at'],
            'delivery_mode' => ['required', Rule::enum(ExamDeliveryMode::class)],
            'attempts_allowed' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'scoring_rule' => ['sometimes', Rule::enum(ExamScoringRule::class)],
            'instructions' => ['nullable', 'string'],
            'shuffle_questions' => ['sometimes', 'boolean'],
            'shuffle_options' => ['sometimes', 'boolean'],
            'fullscreen_required' => ['sometimes', 'boolean'],
            'copy_paste_restricted' => ['sometimes', 'boolean'],
            'warnings_enabled' => ['sometimes', 'boolean'],
            'max_warnings' => ['sometimes', 'integer', 'min:0', 'max:3'],
            'warning_action' => ['sometimes', Rule::in(['flag_only', 'warn', 'auto_submit'])],
            'target_class_ids' => ['sometimes', 'array'],
            'target_class_ids.*' => ['integer', 'exists:school_classes,id'],
        ]);

        abort_unless($this->scopeService->canAccessBranch($user, (int) $validated['branch_id']), 403);

        $targetClassIds = $validated['target_class_ids'] ?? [];
        unset($validated['target_class_ids']);

        $validated['code'] = ! empty($validated['code'])
            ? $validated['code']
            : 'EXM-'.strtoupper(Str::random(6));
        $validated['created_by'] = $user->id;
        $validated['status'] = ExamLifecycleStatus::Draft->value;

        $exam = Exam::query()->create($validated);

        if (is_array($targetClassIds) && $targetClassIds !== []) {
            $exam->targetClasses()->sync($targetClassIds);
        }

        $this->participationSync->syncForExam($exam, $user);

        return back()->with('success', 'Exam created successfully.');
    }

    public function update(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'exam_type_id' => ['required', 'integer', 'exists:exam_types,id'],
            'exam_period_id' => ['nullable', 'integer', 'exists:exam_periods,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'title' => ['required', 'string', 'max:255'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:1000'],
            'pass_mark' => ['required', 'numeric', 'min:0', 'lte:max_score'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:600'],
            'window_start_at' => ['nullable', 'date'],
            'window_end_at' => ['nullable', 'date', 'after:window_start_at'],
            'delivery_mode' => ['required', Rule::enum(ExamDeliveryMode::class)],
            'attempts_allowed' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'scoring_rule' => ['sometimes', Rule::enum(ExamScoringRule::class)],
            'instructions' => ['nullable', 'string'],
            'shuffle_questions' => ['sometimes', 'boolean'],
            'shuffle_options' => ['sometimes', 'boolean'],
            'fullscreen_required' => ['sometimes', 'boolean'],
            'copy_paste_restricted' => ['sometimes', 'boolean'],
            'warnings_enabled' => ['sometimes', 'boolean'],
            'max_warnings' => ['sometimes', 'integer', 'min:0', 'max:3'],
            'warning_action' => ['sometimes', Rule::in(['flag_only', 'warn', 'auto_submit'])],
            'target_class_ids' => ['sometimes', 'array'],
            'target_class_ids.*' => ['integer', 'exists:school_classes,id'],
        ]);

        $targetClassIds = $validated['target_class_ids'] ?? null;
        unset($validated['target_class_ids']);

        $exam->update($validated);
        if (is_array($targetClassIds)) {
            $exam->targetClasses()->sync($targetClassIds);
            $this->participationSync->syncForExam($exam, $user);
        }

        return back()->with('success', 'Exam updated successfully.');
    }

    public function transition(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'to_status' => ['required', Rule::enum(ExamLifecycleStatus::class)],
            'reason' => ['nullable', 'string', 'max:1000'],
            'force' => ['sometimes', 'boolean'],
        ]);

        $toStatus = ExamLifecycleStatus::from((string) $validated['to_status']);

        if ($toStatus === ExamLifecycleStatus::Scheduled && ! (bool) ($validated['force'] ?? false)) {
            $report = $this->conflictValidator->validate($exam);
            if ($report['has_conflicts']) {
                return back()->withErrors([
                    'conflicts' => $report['conflicts'][0]['message_en'],
                ]);
            }
        }

        try {
            $this->lifecycleMachine->transition($exam, $toStatus, $user, $validated['reason'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['to_status' => $e->getMessage()]);
        }

        if ($toStatus === ExamLifecycleStatus::Scheduled) {
            $this->participationSync->syncForExam($exam, $user);
            $this->notificationService->notifyExamScheduled($exam);
        }

        return back()->with('success', "Exam transitioned to {$toStatus->value}.");
    }

    public function checkConflicts(Request $request, Exam $exam): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'window_start_at' => ['nullable', 'date'],
            'window_end_at' => ['nullable', 'date'],
            'target_class_ids' => ['nullable', 'array'],
            'target_class_ids.*' => ['integer'],
            'classroom_ids' => ['nullable', 'array'],
            'classroom_ids.*' => ['integer'],
            'invigilator_staff_ids' => ['nullable', 'array'],
            'invigilator_staff_ids.*' => ['integer'],
        ]);

        $result = $this->conflictValidator->validate(
            $exam,
            ! empty($validated['window_start_at']) ? Carbon::parse((string) $validated['window_start_at']) : null,
            ! empty($validated['window_end_at']) ? Carbon::parse((string) $validated['window_end_at']) : null,
            isset($validated['target_class_ids']) ? array_values(array_map('intval', $validated['target_class_ids'])) : null,
            isset($validated['classroom_ids']) ? array_values(array_map('intval', $validated['classroom_ids'])) : null,
            isset($validated['invigilator_staff_ids']) ? array_values(array_map('intval', $validated['invigilator_staff_ids'])) : null,
        );

        return response()->json($result);
    }

    public function syncParticipations(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $created = $this->participationSync->syncForExam($exam, $user);

        return back()->with('success', "Synced participations ({$created} new students added).");
    }
}
