<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Auth\Contracts\BranchContext;
use App\Modules\Finance\Support\FinanceBranchScope;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\EducationalSystem;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Modules\Students\Enums\AdmissionApplicationStatus;
use App\Modules\Students\Models\AdmissionApplication;
use App\Modules\Students\Models\AdmissionApplicationDocument;
use App\Modules\Students\Models\AdmissionFormSetting;
use App\Modules\Students\Services\AdmissionService;
use App\Modules\Students\Services\AdmissionWorkflowService;
use App\Modules\Students\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AdmissionApplicationController extends Controller
{
    public function __construct(
        private readonly AdmissionService $admissions,
        private readonly EnrollmentService $enrollments,
        private readonly AdmissionWorkflowService $workflow,
        private readonly AcademicYearContext $yearContext,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $academicYears = AcademicYear::query()->orderByDesc('is_current')->orderByDesc('start_date')->get(['id', 'code', 'name_en', 'name_ar', 'is_current', 'status']);
        $currentYear = $academicYears->firstWhere('is_current', true) ?? $academicYears->first();
        $contextYearId = $this->yearContext->selectedYearId();
        $defaultYear = $contextYearId !== null
            ? ($academicYears->firstWhere('id', $contextYearId) ?? $currentYear)
            : $currentYear;

        $branchContext = app(BranchContext::class);
        $yearId = $request->query('academic_year_id', $defaultYear ? (string) $defaultYear->id : '');
        $status = $request->query('status');
        $gradeId = $request->query('grade_level_id');
        $systemId = $request->query('educational_system_id');
        $branchId = $request->filled('branch_id')
            ? $request->query('branch_id')
            : ($branchContext->activeBranchId() !== null ? (string) $branchContext->activeBranchId() : null);
        $docsPending = $request->query('documents_pending');
        $search = trim((string) $request->query('search', ''));

        $baseQuery = AdmissionApplication::query()
            ->when($yearId !== null && $yearId !== '' && $yearId !== 'all', static fn ($q) => $q->where('academic_year_id', (int) $yearId))
            ->when($branchId !== null && $branchId !== '', static fn ($q) => $q->where('branch_id', (int) $branchId));

        $applications = (clone $baseQuery)
            ->with([
                'student:id,student_number,first_name,last_name,father_full_name,first_name_en,last_name_en,first_name_ar,last_name_ar,status',
                'academicYear:id,code,name_en,name_ar',
                'branch:id,name_en,name_ar',
                'educationalSystem:id,name_en,name_ar,code',
                'requestedGradeLevel:id,name_en,name_ar,code',
                'decisions',
            ])
            ->withCount('applicationDocuments')
            ->when($status !== null && $status !== '', static fn ($q) => $q->where('status', (string) $status))
            ->when($gradeId !== null && $gradeId !== '', static fn ($q) => $q->where('requested_grade_level_id', (int) $gradeId))
            ->when($systemId !== null && $systemId !== '', static fn ($q) => $q->where('educational_system_id', (int) $systemId))
            ->when($branchId !== null && $branchId !== '', static fn ($q) => $q->where('branch_id', (int) $branchId))
            ->when($docsPending === 'yes', static fn ($q) => $q->where('documents_pending', true))
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->where('application_number', 'like', "%{$search}%")
                        ->orWhere('contact_phone', 'like', "%{$search}%")
                        ->orWhere('contact_email', 'like', "%{$search}%")
                        ->orWhereHas('student', static function ($s) use ($search): void {
                            $s->where('student_number', 'like', "%{$search}%")
                                ->orWhere('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('father_full_name', 'like', "%{$search}%")
                                ->orWhere('first_name_en', 'like', "%{$search}%")
                                ->orWhere('first_name_ar', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('students/applications', [
            'applications' => $applications,
            'stats' => [
                'total' => (clone $baseQuery)->count(),
                'draft' => (clone $baseQuery)->where('status', AdmissionApplicationStatus::Draft->value)->count(),
                'submitted' => (clone $baseQuery)->where('status', AdmissionApplicationStatus::Submitted->value)->count(),
                'under_review' => (clone $baseQuery)->where('status', AdmissionApplicationStatus::UnderReview->value)->count(),
                'waitlisted' => (clone $baseQuery)->where('status', AdmissionApplicationStatus::Waitlisted->value)->count(),
                'accepted' => (clone $baseQuery)->where('status', AdmissionApplicationStatus::Accepted->value)->count(),
                'accepted_pending_docs' => (clone $baseQuery)->where('status', AdmissionApplicationStatus::Accepted->value)->where('documents_pending', true)->count(),
                'rejected' => (clone $baseQuery)->where('status', AdmissionApplicationStatus::Rejected->value)->count(),
            ],
            'academicYears' => $academicYears,
            'currentYearCode' => $currentYear?->code,
            'publicApplyUrl' => $currentYear ? url('/apply/'.$currentYear->code) : url('/apply'),
            'branches' => Branch::query()->where('status', 'active')->orderByDesc('is_default')->get(['id', 'name_en', 'name_ar']),
            'educationalSystems' => EducationalSystem::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'name_en', 'name_ar', 'code']),
            'gradeLevels' => GradeLevel::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'name_en', 'name_ar', 'code']),
            'statuses' => [
                AdmissionApplicationStatus::Draft->value,
                AdmissionApplicationStatus::Submitted->value,
                AdmissionApplicationStatus::UnderReview->value,
                AdmissionApplicationStatus::Waitlisted->value,
                AdmissionApplicationStatus::Accepted->value,
                AdmissionApplicationStatus::Rejected->value,
            ],
            'filters' => [
                'academic_year_id' => (string) ($yearId ?? ''),
                'status' => (string) ($status ?? ''),
                'grade_level_id' => (string) ($gradeId ?? ''),
                'educational_system_id' => (string) ($systemId ?? ''),
                'branch_id' => (string) ($branchId ?? ''),
                'documents_pending' => (string) ($docsPending ?? ''),
                'search' => $search,
            ],
        ]);
    }

    public function show(AdmissionApplication $application): Response
    {
        $application->load([
            'student',
            'linkedSibling:id,student_number,first_name,last_name,father_full_name',
            'academicYear:id,code,name_en,name_ar',
            'branch:id,name_en,name_ar',
            'educationalSystem:id,name_en,name_ar,code',
            'requestedGradeLevel:id,name_en,name_ar,code',
            'applicationDocuments',
            'decisions.reviewer:id,name',
            'statusHistories.actor:id,name',
        ]);

        $settings = AdmissionFormSetting::singleton();
        $missingDocs = $this->workflow->computeMissingRequiredDocuments($application, $application->form_payload ?? [], $settings);

        return Inertia::render('students/application-show', [
            'application' => $application,
            'missingDocuments' => $missingDocs,
            'settings' => $settings,
            'photoUrl' => $application->applicant_photo_path
                ? route('students.applications.photo', ['application' => $application->id])
                : null,
            'pdfUrl' => route('admissions.apply.pdf', ['application' => $application->application_number]),
        ]);
    }

    public function accept(Request $request, AdmissionApplication $application): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $student = $this->workflow->acceptAndMaterialize($application, $actor, $validated['reason'] ?? null);

        return back()->with('success', __('Application accepted. Student ID :num generated and ready for Class Distribution.', ['num' => $student->student_number]));
    }

    public function downloadDocument(Request $request, AdmissionApplicationDocument $document): StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $application = $document->application;
        FinanceBranchScope::assertBranchAccess($actor, $application?->branch_id);

        abort_if(
            empty($document->storage_path) || ! Storage::disk($document->storage_disk)->exists($document->storage_path),
            404
        );

        return Storage::disk($document->storage_disk)->download($document->storage_path, $document->original_filename, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function photo(Request $request, AdmissionApplication $application): StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        FinanceBranchScope::assertBranchAccess($actor, $application->branch_id);
        abort_if(empty($application->applicant_photo_path) || ! Storage::disk('private')->exists($application->applicant_photo_path), 404);

        return Storage::disk('private')->response($application->applicant_photo_path);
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
