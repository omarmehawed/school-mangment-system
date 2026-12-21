<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\StudentAffairs\Enums\DisciplinaryStatus;
use App\Modules\StudentAffairs\Enums\IncidentStatus;
use App\Modules\StudentAffairs\Models\BehavioralIncident;
use App\Modules\StudentAffairs\Models\BehavioralIncidentCategory;
use App\Modules\StudentAffairs\Models\DisciplinaryAction;
use App\Modules\StudentAffairs\Models\DisciplinaryActionReview;
use App\Modules\StudentAffairs\Models\DisciplinaryActionType;
use App\Modules\StudentAffairs\Services\StudentAffairsService;
use App\Modules\Students\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class BehavioralIncidentController extends Controller
{
    public function __construct(
        private readonly StudentAffairsService $affairs,
    ) {}

    public function indexIncidents(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');
        $canViewRestricted = $actor->can('behavioral_incidents.view_restricted');

        $incidents = BehavioralIncident::query()
            ->whereHas('students', static fn ($q) => $q->whereIn('students.id', $visibleStudentIds))
            ->when(! $canViewRestricted, static fn ($q) => $q->where('is_restricted', false))
            ->with([
                'category:id,name_en,name_ar',
                'students:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar',
                'reporter:id,name',
            ])
            ->orderByDesc('incident_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('student-affairs/incidents', [
            'incidents' => $incidents,
            'categories' => BehavioralIncidentCategory::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'students' => Student::query()->visibleTo($actor)->orderByDesc('id')->limit(200)->get(['id', 'student_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'statuses' => IncidentStatus::values(),
        ]);
    }

    public function storeIncident(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'incident_category_id' => ['required', 'integer', 'exists:behavioral_incident_categories,id'],
            'incident_date' => ['required', 'date'],
            'incident_time' => ['nullable', 'string', 'max:16'],
            'location' => ['required', 'string', 'max:191'],
            'description' => ['required', 'string', 'max:3000'],
            'severity' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'initial_action_taken' => ['nullable', 'string', 'max:1000'],
            'is_restricted' => ['boolean'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ]);

        // Neutral reporting: NEVER auto-creates a DisciplinaryAction
        DB::transaction(function () use ($validated, $actor): void {
            $incident = BehavioralIncident::query()->create([
                'incident_number' => $this->affairs->nextIncidentNumber(),
                'incident_category_id' => (int) $validated['incident_category_id'],
                'incident_date' => $validated['incident_date'],
                'incident_time' => $validated['incident_time'] ?? null,
                'location' => $validated['location'],
                'description' => $validated['description'],
                'reported_by' => $actor->id,
                'reported_at' => now(),
                'severity' => $validated['severity'],
                'initial_action_taken' => $validated['initial_action_taken'] ?? null,
                'status' => IncidentStatus::Reported,
                'is_restricted' => (bool) ($validated['is_restricted'] ?? false),
            ]);

            $attach = [];
            foreach ($validated['student_ids'] as $sid) {
                $attach[(int) $sid] = ['involvement_type' => 'involved', 'review_status' => 'pending'];
            }
            $incident->students()->attach($attach);
        });

        return back()->with('success', __('Behavioral incident reported successfully.'));
    }

    public function updateIncidentStatus(Request $request, BehavioralIncident $incident): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(IncidentStatus::values())],
        ]);

        $incident->update(['status' => IncidentStatus::from($validated['status'])]);

        return back()->with('success', __('Incident status updated.'));
    }

    public function indexDiscipline(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');

        $actions = DisciplinaryAction::query()
            ->whereIn('student_id', $visibleStudentIds)
            ->with([
                'student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar',
                'actionType:id,name_en,name_ar',
                'incident:id,incident_number',
                'reviews',
            ])
            ->orderByDesc('action_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('student-affairs/discipline', [
            'actions' => $actions,
            'actionTypes' => DisciplinaryActionType::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'students' => Student::query()->visibleTo($actor)->orderByDesc('id')->limit(200)->get(['id', 'student_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'incidents' => BehavioralIncident::query()->orderByDesc('id')->limit(100)->get(['id', 'incident_number']),
            'canApprove' => $actor->can('disciplinary_actions.approve'),
            'canReview' => $actor->can('disciplinary_actions.review'),
        ]);
    }

    public function proposeAction(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'behavioral_incident_id' => ['nullable', 'integer', 'exists:behavioral_incidents,id'],
            'action_type_id' => ['required', 'integer', 'exists:disciplinary_action_types,id'],
            'action_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:2000'],
            'reason' => ['required', 'string', 'max:2000'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
        ]);

        DisciplinaryAction::query()->create([
            ...$validated,
            'recorded_by' => $actor->id,
            'status' => DisciplinaryStatus::Proposed,
        ]);

        return back()->with('success', __('Disciplinary action proposed for approval.'));
    }

    public function approveAction(Request $request, DisciplinaryAction $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $action->update([
            'status' => DisciplinaryStatus::Approved,
            'approved_by' => $actor->id,
        ]);

        return back()->with('success', __('Disciplinary action approved.'));
    }

    public function requestReview(Request $request, DisciplinaryAction $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $action->reviews()->create([
            'requested_by' => $actor->id,
            'request_date' => now()->toDateString(),
            'reason' => $validated['reason'],
        ]);

        $action->update(['status' => DisciplinaryStatus::Appealed]);

        return back()->with('success', __('Disciplinary appeal submitted for review.'));
    }

    public function decideReview(Request $request, DisciplinaryActionReview $review): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'outcome' => ['required', Rule::in(['confirmed', 'modified', 'overturned'])],
            'review_notes' => ['required', 'string', 'max:2000'],
        ]);

        $review->update([
            'reviewed_by' => $actor->id,
            'review_date' => now()->toDateString(),
            'outcome' => $validated['outcome'],
            'review_notes' => $validated['review_notes'],
        ]);

        $action = $review->action;
        if ($action !== null) {
            $action->update([
                'status' => $validated['outcome'] === 'overturned'
                    ? DisciplinaryStatus::Overturned
                    : DisciplinaryStatus::Approved,
            ]);
        }

        return back()->with('success', __('Disciplinary review decision recorded.'));
    }
}
