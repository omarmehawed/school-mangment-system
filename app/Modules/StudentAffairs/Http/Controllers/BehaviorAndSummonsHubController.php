<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use App\Modules\StudentAffairs\Enums\DisciplinaryStatus;
use App\Modules\StudentAffairs\Enums\IncidentStatus;
use App\Modules\StudentAffairs\Enums\SummonsStatus;
use App\Modules\StudentAffairs\Models\BehavioralIncident;
use App\Modules\StudentAffairs\Models\DisciplinaryAction;
use App\Modules\StudentAffairs\Models\DisciplinaryActionType;
use App\Modules\StudentAffairs\Models\ParentSummons;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class BehaviorAndSummonsHubController extends Controller
{
    public function __construct(
        private readonly SchoolSetupService $schoolSetup,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $tab = (string) $request->query('tab', 'incidents');
        $statusFilter = trim((string) $request->query('status', ''));

        $incidents = BehavioralIncident::query()
            ->with([
                'category:id,name_en,name_ar',
                'students:id,student_number,first_name,last_name,father_full_name,first_name_en,last_name_en',
                'disciplinaryActions.actionType:id,name_en,name_ar',
                'summons:id,summons_number,behavioral_incident_id,summons_status,scheduled_date',
            ])
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->where('incident_number', 'like', "%{$search}%")
                        ->orWhere('incident_type_text', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('students', static function ($s) use ($search): void {
                            $s->where('student_number', 'like', "%{$search}%")
                                ->orWhere('first_name', 'like', "%{$search}%")
                                ->orWhere('father_full_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($tab === 'incidents' && $statusFilter !== '', static fn ($q) => $q->where('status', $statusFilter))
            ->orderByDesc('incident_date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'incidents_page')
            ->withQueryString();

        $disciplinaryActions = DisciplinaryAction::query()
            ->with([
                'student:id,student_number,first_name,last_name,father_full_name,first_name_en,last_name_en',
                'actionType:id,name_en,name_ar',
                'incident:id,incident_number,incident_type_text,incident_date',
            ])
            ->when($search !== '', static function ($q) use ($search): void {
                $q->whereHas('student', static function ($s) use ($search): void {
                    $s->where('student_number', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('father_full_name', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('action_date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'discipline_page')
            ->withQueryString();

        $summons = ParentSummons::query()
            ->with([
                'student:id,student_number,first_name,last_name,father_full_name,first_name_en,last_name_en',
                'incident:id,incident_number,incident_type_text',
                'incident.disciplinaryActions.actionType:id,name_en,name_ar',
                'guardians:id,first_name,last_name,full_four_part_name,primary_phone',
                'meetings:id,related_summons_id,discussion_summary,agreed_actions,status',
            ])
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where('summons_number', 'like', "%{$search}%")
                    ->orWhere('summons_reason', 'like', "%{$search}%")
                    ->orWhereHas('student', static function ($s) use ($search): void {
                        $s->where('student_number', 'like', "%{$search}%")
                            ->orWhere('first_name', 'like', "%{$search}%");
                    });
            })
            ->when($tab === 'summons' && $statusFilter !== '', static fn ($q) => $q->where('summons_status', $statusFilter))
            ->orderByDesc('scheduled_date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'summons_page')
            ->withQueryString();

        $today = now()->toDateString();

        return Inertia::render('student-affairs/behavior-hub', [
            'incidents' => $incidents,
            'disciplinaryActions' => $disciplinaryActions,
            'summons' => $summons,
            'stats' => [
                'total_incidents' => BehavioralIncident::query()->count(),
                'total_actions' => DisciplinaryAction::query()->count(),
                'attended_today' => ParentSummons::query()->whereDate('scheduled_date', $today)->where('summons_status', SummonsStatus::Attended->value)->count(),
                'no_show_count' => ParentSummons::query()->where('summons_status', SummonsStatus::NoShow->value)->count(),
                'summons_led_to_action' => ParentSummons::query()->whereNotNull('behavioral_incident_id')
                    ->whereHas('incident.disciplinaryActions')->count(),
            ],
            'students' => Student::query()->where('status', 'active')->orderBy('first_name')->limit(300)->get(['id', 'student_number', 'first_name', 'last_name', 'father_full_name']),
            'guardians' => Guardian::query()->orderBy('first_name')->limit(200)->get(['id', 'first_name', 'last_name', 'full_four_part_name', 'primary_phone']),
            'actionTypes' => DisciplinaryActionType::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code']),
            'incidentOptions' => BehavioralIncident::query()->orderByDesc('id')->limit(100)->get(['id', 'incident_number', 'incident_type_text', 'incident_date']),
            'filters' => [
                'search' => $search,
                'tab' => $tab,
                'status' => $statusFilter,
            ],
        ]);
    }

    public function storeIncident(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validate([
            'incident_type_text' => ['required', 'string', 'max:191'],
            'incident_date' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:191'],
            'severity' => ['nullable', 'in:low,medium,high'],
            'description' => ['required', 'string', 'max:3000'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ]);

        DB::transaction(function () use ($validated, $actor): void {
            $seq = (int) BehavioralIncident::query()->max('id') + 1;
            $incident = BehavioralIncident::query()->create([
                'incident_number' => sprintf('INC-%s-%04d', now()->format('Y'), $seq),
                'incident_type_text' => $validated['incident_type_text'],
                'incident_date' => $validated['incident_date'],
                'location' => $validated['location'] ?? 'School Campus',
                'severity' => $validated['severity'] ?? 'medium',
                'description' => $validated['description'],
                'reported_by' => $actor->id,
                'reported_at' => now(),
                'status' => IncidentStatus::Reported,
            ]);

            foreach ($validated['student_ids'] as $sid) {
                DB::table('behavioral_incident_students')->insert([
                    'behavioral_incident_id' => $incident->id,
                    'student_id' => (int) $sid,
                    'involvement_type' => 'involved',
                    'review_status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return back()->with('success', __('Behavioral incident recorded successfully.'));
    }

    public function storeAction(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validate([
            'behavioral_incident_id' => ['required', 'integer', 'exists:behavioral_incidents,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'action_type_id' => ['required', 'integer', 'exists:disciplinary_action_types,id'],
            'action_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:2000'],
            'reason' => ['required', 'string', 'max:1000'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date'],
        ]);

        DisciplinaryAction::query()->create([
            ...$validated,
            'recorded_by' => $actor->id,
            'status' => DisciplinaryStatus::Active,
        ]);

        return back()->with('success', __('Disciplinary action recorded and linked to the behavioral incident.'));
    }

    public function incidentPdf(BehavioralIncident $incident): HttpResponse
    {
        $incident->load(['students', 'disciplinaryActions.actionType', 'summons', 'reporter:id,name']);
        $school = $this->schoolSetup->getOrInitializeSchool();

        return app(ChromiumPdfService::class)->downloadView(
            'student-affairs.incident-pdf',
            [
                'incident' => $incident,
                'school' => $school,
            ],
            "incident-{$incident->incident_number}.pdf",
        );
    }
}
