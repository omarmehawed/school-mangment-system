<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\StudentAffairs\Enums\SummonsStatus;
use App\Modules\StudentAffairs\Models\ParentSummons;
use App\Modules\StudentAffairs\Models\StudentAffairsSetting;
use App\Modules\StudentAffairs\Services\ParentSummonsWorkflowService;
use App\Modules\Students\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Minimal Guardian-facing Summons screen (Parent role only — NEVER exposes internal_notes or incident details).
 */
final class GuardianSummonsController extends Controller
{
    public function __construct(
        private readonly ParentSummonsWorkflowService $workflow,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $childIds = Student::query()->visibleToGuardianUser($actor)->pluck('id');
        $settings = StudentAffairsSetting::current();

        $summons = ParentSummons::query()
            ->whereIn('student_id', $childIds)
            ->whereIn('summons_status', [
                SummonsStatus::Scheduled->value,
                SummonsStatus::Sent->value,
                SummonsStatus::Acknowledged->value,
                SummonsStatus::Rescheduled->value,
                SummonsStatus::Attended->value,
                SummonsStatus::NoShow->value,
                SummonsStatus::Closed->value,
            ])
            ->with(['student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar'])
            ->orderByDesc('scheduled_date')
            ->get()
            ->map(static fn (ParentSummons $s): array => [
                // Strict privacy whitelist: NEVER expose internal_notes, behavioral_incident_id, or staff notes
                'id' => $s->id,
                'summons_number' => $s->summons_number,
                'student' => $s->student,
                'summons_reason' => $s->summons_reason,
                'instructions_to_guardian' => $s->instructions_to_guardian,
                'scheduled_date' => $s->scheduled_date->toDateString(),
                'scheduled_time' => $s->scheduled_time,
                'location' => $s->location,
                'summons_status' => $s->summons_status->value,
                'acknowledged_at' => $s->acknowledged_at?->toIso8601String(),
                'is_overdue' => $s->isOverdue(),
            ]);

        return Inertia::render('portals/parent/guardian-summons', [
            'summons' => $summons,
            'rescheduleAllowed' => $settings->guardian_reschedule_allowed,
        ]);
    }

    public function acknowledge(Request $request, ParentSummons $summons): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $childIds = Student::query()->visibleToGuardianUser($actor)->pluck('id')->all();

        if (! in_array($summons->student_id, $childIds, true)) {
            abort(403);
        }

        // Receipt acknowledgement ONLY (explicitly NOT agreement with content)
        $this->workflow->transition($summons, SummonsStatus::Acknowledged, $actor, 'Guardian confirmed receipt of summons');

        return back()->with('success', __('Receipt of summons confirmed.'));
    }

    public function requestReschedule(Request $request, ParentSummons $summons): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $childIds = Student::query()->visibleToGuardianUser($actor)->pluck('id')->all();

        if (! in_array($summons->student_id, $childIds, true)) {
            abort(403);
        }

        if (! StudentAffairsSetting::current()->guardian_reschedule_allowed) {
            abort(403);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $this->workflow->transition($summons, SummonsStatus::Rescheduled, $actor, 'Guardian reschedule request: '.$validated['reason']);

        return back()->with('success', __('Reschedule request submitted to Student Affairs.'));
    }
}
