<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Students\Enums\AdmissionApplicationStatus;
use App\Modules\Students\Models\AdmissionApplication;
use App\Modules\Students\Models\AdmissionPeriod;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Services\AdmissionService;
use App\Modules\Students\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class AdmissionApplicationController extends Controller
{
    public function __construct(
        private readonly AdmissionService $admissions,
        private readonly EnrollmentService $enrollments,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $status = $request->query('status');
        $periodId = $request->query('admission_period_id');

        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');

        $applications = AdmissionApplication::query()
            ->whereIn('student_id', $visibleStudentIds)
            ->with([
                'student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar,status',
                'admissionPeriod:id,name_en,name_ar',
                'branch:id,name_en,name_ar',
                'requestedGradeLevel:id,name_en,name_ar',
                'decisions',
            ])
            ->when($status !== null && $status !== '', static fn ($q) => $q->where('status', (string) $status))
            ->when($periodId !== null && $periodId !== '', static fn ($q) => $q->where('admission_period_id', (int) $periodId))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('students/applications', [
            'applications' => $applications,
            'students' => Student::query()->visibleTo($actor)->orderByDesc('id')->limit(200)->get(['id', 'student_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'periods' => AdmissionPeriod::query()->with(['branch:id,name_en,name_ar', 'eligibleGradeLevels:id,name_en,name_ar'])->orderByDesc('start_date')->get(),
            'gradeLevels' => GradeLevel::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'name_en', 'name_ar']),
            'statuses' => AdmissionApplicationStatus::values(),
            'filters' => [
                'status' => $status ?? '',
                'admission_period_id' => $periodId ?? '',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'admission_period_id' => ['required', 'integer', 'exists:admission_periods,id'],
            'requested_grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'application_date' => ['nullable', 'date'],
            'application_source' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', Rule::in([AdmissionApplicationStatus::Draft->value, AdmissionApplicationStatus::Submitted->value])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->admissions->createApplication([
            'student_id' => (int) $validated['student_id'],
            'admission_period_id' => (int) $validated['admission_period_id'],
            'requested_grade_level_id' => (int) $validated['requested_grade_level_id'],
            'application_date' => $validated['application_date'] ?? null,
            'application_source' => $validated['application_source'] ?? null,
            'status' => $validated['status'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ], $actor);

        return back()->with('success', __('Admission application created successfully.'));
    }

    public function transition(Request $request, AdmissionApplication $application): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'status' => ['required', Rule::in(AdmissionApplicationStatus::values())],
            'reason' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $target = AdmissionApplicationStatus::from($validated['status']);

        if ($target === AdmissionApplicationStatus::Accepted && ! $actor->can('admission_applications.accept')) {
            abort(403);
        }
        if ($target === AdmissionApplicationStatus::Rejected && ! $actor->can('admission_applications.reject')) {
            abort(403);
        }
        if ($target === AdmissionApplicationStatus::Withdrawn && ! $actor->can('admission_applications.withdraw')) {
            abort(403);
        }

        $this->admissions->transitionApplication(
            $application,
            $target,
            $validated['reason'] ?? null,
            $validated['notes'] ?? null,
            $actor,
        );

        return back()->with('success', __('Admission application status updated.'));
    }

    public function register(Request $request, AdmissionApplication $application): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
        ]);

        $this->enrollments->registerFromAdmission($application, $actor, $validated['start_date'] ?? null);

        return back()->with('success', __('Student officially registered and enrolled.'));
    }

    public function scheduleInterview(Request $request, AdmissionApplication $application): RedirectResponse
    {
        $validated = $request->validate([
            'scheduled_at' => ['required', 'date'],
            'interviewer_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'location' => ['nullable', 'string', 'max:191'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $application->interviews()->create([
            'scheduled_at' => $validated['scheduled_at'],
            'interviewer_user_id' => isset($validated['interviewer_user_id']) ? (int) $validated['interviewer_user_id'] : $request->user()?->id,
            'location' => $validated['location'] ?? null,
            'result' => 'pending',
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', __('Admission interview scheduled successfully.'));
    }

    public function promoteFromWaitlist(Request $request, AdmissionApplication $application): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if ($application->status !== AdmissionApplicationStatus::Waitlisted) {
            return back()->withErrors(['status' => __('Only waitlisted applications can be promoted from the waiting list.')]);
        }

        $this->admissions->transitionApplication(
            $application,
            AdmissionApplicationStatus::Accepted,
            'Promoted from waiting list',
            $request->input('notes'),
            $actor,
        );

        $application->update(['waitlist_position' => null]);

        return back()->with('success', __('Application promoted from waiting list to Accepted.'));
    }
}
