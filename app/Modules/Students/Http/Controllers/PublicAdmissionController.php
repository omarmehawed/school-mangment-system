<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\EducationalSystem;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use App\Modules\Students\Models\AcademicYearOpenGrade;
use App\Modules\Students\Models\AdmissionApplication;
use App\Modules\Students\Models\AdmissionApplicationDocument;
use App\Modules\Students\Models\AdmissionFormSetting;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Services\AdmissionWorkflowService;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

final class PublicAdmissionController extends Controller
{
    public function __construct(
        private readonly AdmissionWorkflowService $workflow,
        private readonly SchoolSetupService $schoolSetup,
    ) {}

    public function show(Request $request, ?string $academicYearCode = null): Response
    {
        $school = $this->schoolSetup->getOrInitializeSchool()->load('branding');
        $academicYear = $academicYearCode !== null
            ? AcademicYear::query()->where('code', $academicYearCode)->first()
            : null;
        $academicYear ??= AcademicYear::query()->where('is_current', true)->first()
            ?? AcademicYear::query()->orderByDesc('start_date')->firstOrFail();

        $branches = Branch::query()->where('status', 'active')->orderByDesc('is_default')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code', 'is_default']);
        $systems = EducationalSystem::query()->where('status', 'active')->orderBy('display_order')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code']);

        // Only open grades for this academic year (fallback to all active grades if none configured yet)
        $openGradeIds = AcademicYearOpenGrade::query()
            ->where('academic_year_id', $academicYear->id)
            ->where('is_open_for_admission', true)
            ->pluck('grade_level_id');

        $gradesQuery = GradeLevel::query()
            ->with(['stage:id,name_en,name_ar,code', 'educationalSystem:id,name_en,name_ar,code'])
            ->where('status', 'active')
            ->orderBy('display_order');
        if ($openGradeIds->isNotEmpty()) {
            $gradesQuery->whereIn('id', $openGradeIds);
        }

        $resumeApp = null;
        if ($request->filled('resume')) {
            $resumeApp = $this->workflow->findForResume((string) $request->query('resume'));
        }

        // Support "Apply for another student" reusing parent details from previous application
        $prefillParentPayload = null;
        if ($request->filled('parent_from')) {
            $prevApp = AdmissionApplication::query()->where('application_number', (string) $request->query('parent_from'))->first();
            if ($prevApp !== null && is_array($prevApp->form_payload)) {
                $prefillParentPayload = [
                    'guardians' => $prevApp->form_payload['guardians'] ?? [],
                    'contacts' => $prevApp->form_payload['contacts'] ?? [],
                    'address' => $prevApp->form_payload['address'] ?? [],
                    'emergency_contact' => $prevApp->form_payload['emergency_contact'] ?? [],
                ];
            }
        }

        // If logged-in user is a Parent, auto-load their children for quick sibling linking
        $parentChildren = [];
        /** @var User|null $authUser */
        $authUser = $request->user();
        if ($authUser !== null) {
            $guardian = Guardian::query()->where('user_id', $authUser->id)->first();
            if ($guardian !== null) {
                $parentChildren = $guardian->students()
                    ->with(['enrollments.gradeLevel:id,name_en,name_ar'])
                    ->get()
                    ->map(static fn (Student $s): array => [
                        'id' => $s->id,
                        'student_number' => $s->student_number,
                        'full_name' => $s->fullName(app()->getLocale()),
                        'grade' => $s->enrollments->first()?->gradeLevel?->name_en,
                    ])->values()->all();
            }
        }

        return Inertia::render('admissions/apply', [
            'school' => [
                'name_en' => $school->name_en,
                'name_ar' => $school->name_ar,
                'code' => $school->code,
                'email' => $school->email,
                'primary_phone' => $school->primary_phone,
                'logo_url' => $school->branding?->main_logo_path ? Storage::url($school->branding->main_logo_path) : null,
            ],
            'academicYear' => [
                'id' => $academicYear->id,
                'code' => $academicYear->code,
                'name_en' => $academicYear->name_en,
                'name_ar' => $academicYear->name_ar,
                'start_date' => $academicYear->start_date->toDateString(),
                'end_date' => $academicYear->end_date->toDateString(),
            ],
            'branches' => $branches,
            'educationalSystems' => $systems,
            'openGrades' => $gradesQuery->get(),
            'settings' => AdmissionFormSetting::singleton(),
            'resumeApplication' => $resumeApp,
            'prefillParentPayload' => $prefillParentPayload,
            'parentChildren' => $parentChildren,
            'isInternal' => $request->boolean('internal') && $authUser !== null,
        ]);
    }

    public function saveDraft(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'application_number' => ['nullable', 'string', 'max:64'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'payload' => ['required', 'array'],
            'source' => ['nullable', 'string', 'max:32'],
        ]);

        $academicYear = AcademicYear::query()->findOrFail((int) $validated['academic_year_id']);
        $branch = isset($validated['branch_id'])
            ? Branch::query()->findOrFail((int) $validated['branch_id'])
            : Branch::query()->where('status', 'active')->orderByDesc('is_default')->firstOrFail();

        $existing = ! empty($validated['application_number'])
            ? AdmissionApplication::query()->where('application_number', $validated['application_number'])->first()
            : null;

        /** @var User|null $actor */
        $actor = $request->user();
        $app = $this->workflow->saveDraft(
            $validated['payload'],
            $academicYear,
            $branch,
            $existing,
            $actor,
            (string) ($validated['source'] ?? ($actor ? 'internal' : 'online')),
        );

        return response()->json([
            'id' => $app->id,
            'application_number' => $app->application_number,
            'status' => $app->status->value,
            'documents' => $app->applicationDocuments()->get(),
        ]);
    }

    public function checkDuplicate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'national_id' => ['required', 'string', 'max:64'],
            'date_of_birth' => ['required', 'date'],
            'exclude_application_number' => ['nullable', 'string', 'max:64'],
        ]);

        $match = $this->workflow->findDuplicateByIdentity(
            (int) $validated['academic_year_id'],
            $validated['national_id'],
            $validated['date_of_birth'],
            $validated['exclude_application_number'] ?? null,
        );

        if ($match === null) {
            return response()->json(['duplicate' => false]);
        }

        return response()->json([
            'duplicate' => true,
            'application' => [
                'id' => $match->id,
                'application_number' => $match->application_number,
                'status' => $match->status->value,
                'application_date' => $match->application_date->toDateString(),
            ],
        ]);
    }

    public function resume(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:191'],
        ]);

        $app = $this->workflow->findForResume($validated['identifier']);
        if ($app === null) {
            return response()->json(['message' => __('No saved application was found matching that number, phone, or email.')], 404);
        }

        return response()->json([
            'application' => $app,
        ]);
    }

    public function lookupSibling(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:120'],
        ]);

        $q = trim($validated['query']);
        $student = Student::query()
            ->with(['guardians', 'enrollments.gradeLevel:id,name_en,name_ar'])
            ->where('student_number', $q)
            ->orWhere('first_name', 'like', "%{$q}%")
            ->orWhere('first_name_en', 'like', "%{$q}%")
            ->orWhere('first_name_ar', 'like', "%{$q}%")
            ->first();

        if ($student === null) {
            return response()->json(['message' => __('No enrolled sibling found matching that name or student ID.')], 404);
        }

        $guardians = $student->guardians->map(static fn (Guardian $g): array => [
            'id' => $g->id,
            'full_four_part_name' => $g->full_four_part_name ?: $g->fullName(),
            'relationship_type' => $g->pivot->relationship_type ?? 'father',
            'nationality' => $g->nationality ?? 'Egyptian',
            'religion' => $g->religion ?? '',
            'marital_status' => $g->marital_status ?? '',
            'educational_qualification' => $g->educational_qualification ?? '',
            'occupation' => $g->occupation ?? '',
            'job_title' => $g->job_title ?? '',
            'employer' => $g->workplace ?? '',
            'company_name' => $g->company_name ?? '',
            'company_address' => $g->company_address ?? '',
            'primary_phone' => $g->primary_phone,
            'secondary_phone' => $g->secondary_phone ?? '',
            'whatsapp_number' => $g->whatsapp_number ?? '',
            'landline_number' => $g->landline_number ?? '',
            'email' => $g->email ?? '',
            'same_address_as_student' => $g->same_address_as_student ?? true,
            'is_primary_communicator' => (bool) ($g->pivot->is_primary_contact ?? false),
            'is_financial_responsible' => (bool) ($g->pivot->is_primary_contact ?? false),
            'is_deceased' => (bool) ($g->is_deceased ?? false),
        ])->values()->all();

        return response()->json([
            'sibling' => [
                'id' => $student->id,
                'student_number' => $student->student_number,
                'full_name' => $student->fullName(),
                'grade' => $student->enrollments->first()?->gradeLevel?->name_en ?? '',
            ],
            'guardians' => $guardians,
            'address' => [
                'country' => $student->country ?? 'Egypt',
                'governorate' => $student->state_or_governorate ?? '',
                'city' => $student->city ?? '',
                'area' => $student->area ?? '',
                'street_name' => $student->street_name ?? '',
                'building_number' => $student->building_number ?? '',
                'floor_number' => $student->floor_number ?? '',
                'apartment_number' => $student->apartment_number ?? '',
                'nearest_landmark' => $student->nearest_landmark ?? '',
                'postal_code' => $student->postal_code ?? '',
            ],
        ]);
    }

    public function uploadDocument(Request $request, AdmissionApplication $application): JsonResponse
    {
        $validated = $request->validate([
            'document_code' => ['required', 'string', 'max:64'],
            'label' => ['required', 'string', 'max:191'],
            'side' => ['nullable', 'in:single,front,back'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'], // 10 MB max
        ]);

        $file = $request->file('file');
        $path = $file->store("students/admissions/{$application->application_number}", 'private');

        $doc = AdmissionApplicationDocument::query()->updateOrCreate(
            [
                'admission_application_id' => $application->id,
                'document_code' => $validated['document_code'],
                'side' => $validated['side'] ?? 'single',
            ],
            [
                'label' => $validated['label'],
                'original_filename' => $file->getClientOriginalName(),
                'storage_path' => $path,
                'storage_disk' => 'private',
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'file_size' => $file->getSize(),
                'verification_status' => 'uploaded',
                'uploaded_at' => now(),
            ],
        );

        if ($validated['document_code'] === 'student_photo') {
            $application->update(['applicant_photo_path' => $path]);
        }

        return response()->json([
            'document' => $doc,
        ]);
    }

    public function submit(Request $request, AdmissionApplication $application): JsonResponse
    {
        $validated = $request->validate([
            'payload' => ['required', 'array'],
        ]);

        /** @var User|null $actor */
        $actor = $request->user();
        $app = $this->workflow->submit($application, $validated['payload'], $actor);

        return response()->json([
            'id' => $app->id,
            'application_number' => $app->application_number,
            'status' => $app->status->value,
            'documents_pending' => $app->documents_pending,
            'pdf_url' => route('admissions.apply.pdf', ['application' => $app->application_number]),
        ]);
    }

    public function pdf(string $applicationNumber): HttpResponse
    {
        $application = AdmissionApplication::query()
            ->with(['academicYear', 'branch', 'educationalSystem', 'requestedGradeLevel', 'applicationDocuments'])
            ->where('application_number', $applicationNumber)
            ->firstOrFail();

        $school = $this->schoolSetup->getOrInitializeSchool()->load('branding');
        $settings = AdmissionFormSetting::singleton();

        return app(ChromiumPdfService::class)->downloadView(
            'admissions.application-pdf',
            [
                'application' => $application,
                'school' => $school,
                'settings' => $settings,
                'payload' => $application->form_payload ?? [],
            ],
            "application-{$application->application_number}.pdf",
        );
    }
}
