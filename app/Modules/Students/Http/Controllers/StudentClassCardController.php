<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateBatchClassCardsPdfJob;
use App\Models\BatchPdfJob;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class StudentClassCardController extends Controller
{
    public function show(Request $request, StudentEnrollment $enrollment): Response
    {
        /** @var Student $student */
        $student = $enrollment->student()->firstOrFail();
        $this->authorize('view', $student);

        $card = $this->buildCardPayload($enrollment);

        return Inertia::render('students/class-card', [
            'cards' => [$card],
            'batchTitle' => null,
            'school' => $this->schoolBrandingPayload(),
        ]);
    }

    public function batchByClass(Request $request, SchoolClass $schoolClass): Response
    {
        $enrollments = StudentEnrollment::query()
            ->where('school_class_id', $schoolClass->id)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->with(['student', 'academicYear', 'branch', 'gradeLevel.stage', 'schoolClass'])
            ->orderBy('enrollment_number')
            ->get();

        $cards = $enrollments->map(fn (StudentEnrollment $e): array => $this->buildCardPayload($e))->values()->all();

        return Inertia::render('students/class-card', [
            'cards' => $cards,
            'batchTitle' => $schoolClass->name_en.' / '.$schoolClass->name_ar,
            'school' => $this->schoolBrandingPayload(),
        ]);
    }

    public function pdfSingle(StudentEnrollment $enrollment): HttpResponse
    {
        /** @var Student $student */
        $student = $enrollment->student()->firstOrFail();
        $this->authorize('view', $student);
        $enrollment->load(['student', 'gradeLevel', 'schoolClass', 'academicYear']);

        return app(ChromiumPdfService::class)->downloadView(
            'pdf.student-class-cards',
            [
                'title' => app()->getLocale() === 'ar' ? 'بطاقة الفصل الدراسي للطالب' : 'Student Class Card',
                'enrollments' => collect([$enrollment]),
            ],
            "class-card-{$enrollment->enrollment_number}.pdf",
        );
    }

    public function pdfBatchByClass(SchoolClass $schoolClass): HttpResponse
    {
        $enrollments = StudentEnrollment::query()
            ->where('school_class_id', $schoolClass->id)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->with(['student', 'gradeLevel', 'schoolClass', 'academicYear'])
            ->orderBy('enrollment_number')
            ->get();

        return app(ChromiumPdfService::class)->downloadView(
            'pdf.student-class-cards',
            [
                'title' => (app()->getLocale() === 'ar' ? 'بطاقات الفصل: ' : 'Class Cards: ').(app()->getLocale() === 'ar' ? $schoolClass->name_ar : $schoolClass->name_en),
                'enrollments' => $enrollments,
            ],
            "class-cards-{$schoolClass->code}.pdf",
        );
    }

    public function queueBatchByClass(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $locale = app()->getLocale();
        $batchJob = BatchPdfJob::query()->create([
            'user_id' => $user->id,
            'job_type' => 'class_cards',
            'status' => 'pending',
            'title' => ($locale === 'ar' ? 'بطاقات الفصل: ' : 'Class Cards: ')
                .($locale === 'ar' ? $schoolClass->name_ar : $schoolClass->name_en),
            'target_id' => $schoolClass->id,
            'locale' => $locale,
        ]);

        GenerateBatchClassCardsPdfJob::dispatch($batchJob->id);

        return redirect()->route('students.cards.batch-jobs.index')
            ->with('success', __('Batch PDF generation queued.'));
    }

    public function batchJobsIndex(Request $request): Response
    {
        $user = $request->user();
        $jobs = BatchPdfJob::query()
            ->when($user !== null && ! $user->hasRole('School Administrator'), static fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('students/batch-pdfs', [
            'jobs' => $jobs,
        ]);
    }

    public function downloadBatchJob(Request $request, BatchPdfJob $batchPdfJob): StreamedResponse
    {
        $user = $request->user();
        if ($user === null || ($batchPdfJob->user_id !== $user->id && ! $user->hasRole('School Administrator'))) {
            abort(403);
        }

        if ($batchPdfJob->status !== 'completed' || $batchPdfJob->disk_path === null || ! Storage::disk($batchPdfJob->disk)->exists($batchPdfJob->disk_path)) {
            abort(404);
        }

        return Storage::disk($batchPdfJob->disk)->download(
            $batchPdfJob->disk_path,
            $batchPdfJob->filename ?? "batch-{$batchPdfJob->id}.pdf",
        );
    }

    /**
     * Signed, authorization-gated QR verification endpoint — contains NO raw PII in the URL.
     */
    public function verify(Request $request, StudentEnrollment $enrollment): JsonResponse
    {
        /** @var Student $student */
        $student = $enrollment->student()->firstOrFail();
        $this->authorize('view', $student);

        return response()->json([
            'verified' => true,
            'enrollment_id' => $enrollment->id,
            'enrollment_number' => $enrollment->enrollment_number,
            'student_number' => $student->student_number,
            'enrollment_status' => $enrollment->enrollment_status->value,
        ]);
    }

    /** @return array<string, mixed> */
    private function buildCardPayload(StudentEnrollment $enrollment): array
    {
        $enrollment->loadMissing([
            'student',
            'academicYear:id,name_en,name_ar',
            'branch:id,name_en,name_ar,code',
            'gradeLevel:id,educational_stage_id,name_en,name_ar',
            'gradeLevel.stage:id,name_en,name_ar',
            'schoolClass:id,name_en,name_ar,code,section_name',
        ]);

        /** @var Student $student */
        $student = $enrollment->student;

        // Optional Phase 07 Class Teacher name (if assigned in DB)
        $classTeacherName = null;
        if ($enrollment->school_class_id !== null) {
            $teacherRow = DB::table('class_teacher_assignments')
                ->join('teacher_profiles', 'teacher_profiles.id', '=', 'class_teacher_assignments.teacher_profile_id')
                ->join('staff_profiles', 'staff_profiles.id', '=', 'teacher_profiles.staff_profile_id')
                ->where('class_teacher_assignments.school_class_id', $enrollment->school_class_id)
                ->where('class_teacher_assignments.academic_year_id', $enrollment->academic_year_id)
                ->where('class_teacher_assignments.is_active', true)
                ->select(['staff_profiles.first_name_en', 'staff_profiles.last_name_en', 'staff_profiles.first_name_ar', 'staff_profiles.last_name_ar'])
                ->first();

            if ($teacherRow !== null) {
                $classTeacherName = [
                    'en' => trim(($teacherRow->first_name_en ?? '').' '.($teacherRow->last_name_en ?? '')),
                    'ar' => trim(($teacherRow->first_name_ar ?? '').' '.($teacherRow->last_name_ar ?? '')),
                ];
            }
        }

        // Opaque signed URL — never embeds national ID, phone, or personal data
        $verifyUrl = URL::signedRoute('students.cards.verify', ['enrollment' => $enrollment->id]);

        return [
            'enrollment_id' => $enrollment->id,
            'enrollment_number' => $enrollment->enrollment_number,
            'enrollment_status' => $enrollment->enrollment_status->value,
            'student_number' => $student->student_number,
            'name_en' => $student->fullName('en'),
            'name_ar' => $student->fullName('ar'),
            'academic_year' => $enrollment->academicYear,
            'branch' => $enrollment->branch,
            'stage' => $enrollment->gradeLevel?->stage,
            'grade_level' => $enrollment->gradeLevel,
            'school_class' => $enrollment->schoolClass,
            'class_teacher' => $classTeacherName,
            'qr_verify_url' => $verifyUrl,
        ];
    }

    /** @return array<string, mixed> */
    private function schoolBrandingPayload(): array
    {
        $school = SchoolProfile::query()->with('branding')->first();
        $branding = $school?->branding;
        $logoPath = $branding !== null ? ($branding->light_logo_path ?? $branding->main_logo_path) : null;

        return [
            'name_en' => $school !== null ? $school->name_en : (string) config('app.name', 'School Management System'),
            'name_ar' => $school !== null ? $school->name_ar : 'نظام إدارة المدرسة',
            'logo_url' => $logoPath !== null ? asset('storage/'.$logoPath) : null,
            'primary_color' => $branding !== null ? $branding->primary_color : '#1e40af',
        ];
    }
}
