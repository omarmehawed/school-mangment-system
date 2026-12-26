<?php

declare(strict_types=1);

namespace App\Modules\Portals\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Portals\Models\StudentTransferRequest;
use App\Modules\Portals\Services\PortalAccessService;
use App\Modules\Portals\Services\StudentPortalDataService;
use App\Modules\Results\Enums\IssuedDocumentStatus;
use App\Modules\Results\Models\IssuedAcademicDocument;
use App\Modules\Results\Services\ReportCardPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class StudentPortalController extends Controller
{
    public function __construct(
        private readonly PortalAccessService $accessService,
        private readonly StudentPortalDataService $dataService,
        private readonly ReportCardPdfService $pdfService,
    ) {}

    public function suspended(Request $request): InertiaResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = \App\Modules\Students\Models\Student::query()->where('user_id', $user->id)->first();

        if ($student === null || ! $student->is_platform_suspended || $student->checkAndClearExpiredSuspension()) {
            return redirect()->route('portal.student.home');
        }

        $school = \App\Modules\SchoolSetup\Models\SchoolProfile::query()->first();

        return Inertia::render('portals/student/suspended', [
            'suspensionType' => $student->platform_suspension_type ?? 'financial',
            'reason' => $student->platform_suspended_reason,
            'suspendedUntil' => $student->platform_suspended_until?->toIso8601String(),
            'suspendedAt' => $student->platform_suspended_at?->toIso8601String(),
            'school' => [
                'name_en' => $school?->name_en ?? 'School Administration',
                'name_ar' => $school?->name_ar ?? 'إدارة المدرسة',
                'phone' => $school?->primary_phone ?? null,
                'email' => $school?->email ?? null,
            ],
        ]);
    }

    public function index(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);

        return Inertia::render('portals/student/home', $this->dataService->buildHomePage($student));
    }

    public function subjects(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);

        return Inertia::render('portals/student/subjects', $this->dataService->buildSubjectsPage($student));
    }

    public function subjectWorkspace(Request $request, Subject $subject): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);

        return Inertia::render(
            'portals/student/subject-workspace',
            $this->dataService->buildSubjectWorkspacePage($student, $subject),
        );
    }

    public function homework(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);

        $status = $request->string('status')->toString() ?: 'all';

        return Inertia::render(
            'portals/student/homework',
            $this->dataService->buildHomeworkPage($student, $status),
        );
    }

    public function timetable(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);

        return Inertia::render('portals/student/timetable', $this->dataService->buildTimetablePage($student));
    }

    public function attendance(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);

        $month = $request->string('month')->toString() ?: null;

        return Inertia::render(
            'portals/student/attendance',
            $this->dataService->buildAttendancePage($student, $month),
        );
    }

    public function examCard(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);

        return Inertia::render('portals/student/exam-card', $this->dataService->buildExamCardPage($student));
    }

    public function results(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);

        return Inertia::render('portals/student/results', $this->dataService->buildResultsPage($student));
    }

    public function teachers(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);

        return Inertia::render('portals/student/teachers', $this->dataService->buildTeachersPage($student));
    }

    public function transfers(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);

        return Inertia::render('portals/student/transfers', $this->dataService->buildTransfersPage($student));
    }

    public function storeTransfer(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);
        $enrollment = $this->accessService->resolveActiveEnrollment($student);

        if ($enrollment === null || $enrollment->school_class_id === null) {
            return back()->withErrors(['requested_school_class_id' => 'No active class enrollment found.']);
        }

        $validated = $request->validate([
            'requested_school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'attachment_path' => ['nullable', 'string', 'max:500'],
        ]);

        $requestedClassId = (int) $validated['requested_school_class_id'];

        if ($requestedClassId === $enrollment->school_class_id) {
            return back()->withErrors(['requested_school_class_id' => 'Please select a different class than your current class.']);
        }

        $targetClass = SchoolClass::query()
            ->where('id', $requestedClassId)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('grade_level_id', $enrollment->grade_level_id)
            ->where('branch_id', $enrollment->branch_id)
            ->first();

        if ($targetClass === null) {
            return back()->withErrors(['requested_school_class_id' => 'Selected class is not eligible for transfer in your current grade level.']);
        }

        $hasPending = StudentTransferRequest::query()
            ->where('student_id', $student->id)
            ->where('status', StudentTransferRequest::STATUS_PENDING)
            ->exists();

        if ($hasPending) {
            return back()->withErrors(['requested_school_class_id' => 'You already have a pending class transfer request.']);
        }

        StudentTransferRequest::query()->create([
            'student_id' => $student->id,
            'from_school_class_id' => $enrollment->school_class_id,
            'requested_school_class_id' => $targetClass->id,
            'reason' => (string) $validated['reason'],
            'attachment_path' => isset($validated['attachment_path']) ? (string) $validated['attachment_path'] : null,
            'requested_by_user_id' => $user->id,
            'status' => StudentTransferRequest::STATUS_PENDING,
        ]);

        return back()->with('success', 'Class transfer request submitted for administrative review.');
    }

    public function lostAndFound(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);

        return Inertia::render('portals/student/lost-and-found', $this->dataService->buildLostAndFoundPage($student));
    }

    public function notifications(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);

        return Inertia::render('portals/student/notifications', $this->dataService->buildNotificationsPage($user, $student));
    }

    public function profile(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);

        return Inertia::render('portals/student/profile', $this->dataService->buildProfilePage($user, $student));
    }

    public function downloadDocument(Request $request, IssuedAcademicDocument $document): HttpResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);

        if ($document->student_id !== $student->id || $document->status !== IssuedDocumentStatus::Issued) {
            abort(403, 'You are not authorized to download this document.');
        }

        $this->accessService->logDocumentDownload(
            user: $user,
            studentId: $student->id,
            documentType: $document->document_type->value,
            documentId: $document->id,
            ipAddress: $request->ip(),
        );

        return $this->pdfService->downloadDocumentPdf($document, inline: false);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->accessService->resolveStudentForUser($user);

        $validated = $request->validate([
            'digest_enabled' => ['required', 'boolean'],
            'attendance_alerts' => ['required', 'boolean'],
            'homework_alerts' => ['required', 'boolean'],
            'exam_alerts' => ['required', 'boolean'],
            'result_alerts' => ['required', 'boolean'],
        ]);

        $prefs = $this->accessService->getOrCreatePreferences($user);
        $prefs->update($validated);

        return back()->with('success', 'Notification preferences updated.');
    }
}
