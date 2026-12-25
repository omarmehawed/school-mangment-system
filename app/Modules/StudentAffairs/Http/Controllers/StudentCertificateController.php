<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\StudentAffairs\Enums\CertificateStatus;
use App\Modules\StudentAffairs\Models\StudentCertificate;
use App\Modules\StudentAffairs\Models\StudentCertificateType;
use App\Modules\StudentAffairs\Services\StudentAffairsService;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class StudentCertificateController extends Controller
{
    public function __construct(
        private readonly StudentAffairsService $affairs,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');

        $certificates = StudentCertificate::query()
            ->whereIn('student_id', $visibleStudentIds)
            ->with([
                'student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar',
                'certificateType:id,name_en,name_ar',
                'enrollment.academicYear:id,name_en,name_ar',
            ])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('student-affairs/certificates', [
            'certificates' => $certificates,
            'certificateTypes' => StudentCertificateType::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'students' => Student::query()->visibleTo($actor)->orderByDesc('id')->limit(200)->get(['id', 'student_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'enrollments' => StudentEnrollment::query()
                ->whereIn('student_id', $visibleStudentIds)
                ->with(['academicYear:id,name_en,name_ar', 'gradeLevel:id,name_en,name_ar'])
                ->orderByDesc('id')
                ->limit(200)
                ->get(['id', 'student_id', 'academic_year_id', 'grade_level_id', 'enrollment_number']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'student_enrollment_id' => ['nullable', 'integer', 'exists:student_enrollments,id'],
            'certificate_type_id' => ['required', 'integer', 'exists:student_certificate_types,id'],
            'recipient' => ['nullable', 'string', 'max:191'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'issue_immediately' => ['boolean'],
        ]);

        $cert = StudentCertificate::query()->create([
            'certificate_number' => $this->affairs->nextCertificateNumber(),
            'student_id' => (int) $validated['student_id'],
            'student_enrollment_id' => isset($validated['student_enrollment_id']) ? (int) $validated['student_enrollment_id'] : null,
            'certificate_type_id' => (int) $validated['certificate_type_id'],
            'issue_date' => now()->toDateString(),
            'recipient' => $validated['recipient'] ?? null,
            'purpose' => $validated['purpose'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => CertificateStatus::Draft,
        ]);

        if ((bool) ($validated['issue_immediately'] ?? true)) {
            $this->affairs->issueCertificate($cert, $actor);
        }

        return back()->with('success', __('Student certificate created successfully.'));
    }

    public function issue(Request $request, StudentCertificate $certificate): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->affairs->issueCertificate($certificate, $actor);

        return back()->with('success', __('Student certificate issued and snapshot frozen.'));
    }

    public function cancel(StudentCertificate $certificate): RedirectResponse
    {
        $certificate->update(['status' => CertificateStatus::Cancelled]);

        return back()->with('success', __('Student certificate cancelled.'));
    }

    /**
     * Signed, authorization-gated certificate authenticity verification (no raw PII in URL).
     */
    public function verify(StudentCertificate $certificate): JsonResponse
    {
        return response()->json([
            'verified' => true,
            'certificate_number' => $certificate->certificate_number,
            'status' => $certificate->status->value,
            'issue_date' => $certificate->issue_date->toDateString(),
        ]);
    }

    public function pdf(StudentCertificate $certificate): \Illuminate\Http\Response
    {
        $certificate->load(['student']);

        return app(ChromiumPdfService::class)->downloadView(
            'pdf.certificate',
            [
                'title' => app()->getLocale() === 'ar' ? 'شهادة قيد / وثيقة طالب' : 'Student Certificate',
                'certificate' => $certificate,
            ],
            "certificate-{$certificate->certificate_number}.pdf",
        );
    }
}
