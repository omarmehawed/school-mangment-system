<?php

declare(strict_types=1);

namespace App\Modules\Portals\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Finance\Models\FinancialDocument;
use App\Modules\Finance\Services\FinancialDocumentPdfService;
use App\Modules\Portals\Models\StudentTransferRequest;
use App\Modules\Portals\Services\ParentFinanceDataService;
use App\Modules\Portals\Services\ParentPortalDataService;
use App\Modules\Portals\Services\PortalAccessService;
use App\Modules\Portals\Services\PortalUnifiedRequestService;
use App\Modules\Results\Enums\IssuedDocumentStatus;
use App\Modules\Results\Models\IssuedAcademicDocument;
use App\Modules\Results\Services\ReportCardPdfService;
use App\Modules\StudentAffairs\Enums\SummonsStatus;
use App\Modules\StudentAffairs\Models\ParentSummons;
use App\Modules\StudentAffairs\Models\StudentAffairsSetting;
use App\Modules\StudentAffairs\Models\StudentRequest;
use App\Modules\StudentAffairs\Services\ParentSummonsWorkflowService;
use App\Modules\Students\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class ParentPortalController extends Controller
{
    public function __construct(
        private readonly PortalAccessService $accessService,
        private readonly ParentPortalDataService $dataService,
        private readonly ParentFinanceDataService $financeDataService,
        private readonly PortalUnifiedRequestService $requestService,
        private readonly ReportCardPdfService $pdfService,
        private readonly FinancialDocumentPdfService $financialDocumentPdfService,
        private readonly ParentSummonsWorkflowService $summonsWorkflow,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);

        return Inertia::render(
            'portals/parent/home',
            $this->dataService->buildHomePage($user, $guardian, $childId),
        );
    }

    public function children(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);

        return Inertia::render(
            'portals/parent/children',
            $this->dataService->buildChildrenPage($user, $guardian, $childId),
        );
    }

    public function attendance(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);
        $month = $request->string('month')->toString() ?: null;

        return Inertia::render(
            'portals/parent/attendance',
            $this->dataService->buildAttendancePage($user, $guardian, $childId, $month),
        );
    }

    public function timetable(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);

        return Inertia::render(
            'portals/parent/timetable',
            $this->dataService->buildTimetablePage($user, $guardian, $childId),
        );
    }

    public function homework(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);
        $status = $request->string('status')->toString() ?: 'all';

        return Inertia::render(
            'portals/parent/homework',
            $this->dataService->buildHomeworkPage($user, $guardian, $childId, $status),
        );
    }

    public function onlineExams(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);

        return Inertia::render(
            'portals/parent/online-exams',
            $this->dataService->buildOnlineExamsPage($user, $guardian, $childId),
        );
    }

    public function examSchedule(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);

        return Inertia::render(
            'portals/parent/exam-schedule',
            $this->dataService->buildExamSchedulePage($user, $guardian, $childId),
        );
    }

    public function results(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);

        return Inertia::render(
            'portals/parent/results',
            $this->dataService->buildResultsPage($user, $guardian, $childId),
        );
    }

    public function fees(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);

        return Inertia::render(
            'portals/parent/fees',
            $this->dataService->buildFeesPage($user, $guardian, $childId),
        );
    }

    public function payments(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);
        $scope = $request->string('scope')->toString() ?: 'child';

        return Inertia::render(
            'portals/parent/payments',
            $this->dataService->buildPaymentsPage($user, $guardian, $childId, $scope),
        );
    }

    public function requests(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);

        return Inertia::render(
            'portals/parent/requests',
            $this->dataService->buildRequestsPage($user, $guardian, $childId),
        );
    }

    public function transfers(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);

        return Inertia::render(
            'portals/parent/transfers',
            $this->dataService->buildTransfersPage($user, $guardian, $childId),
        );
    }

    public function storeTransfer(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'requested_school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'attachment_path' => ['nullable', 'string', 'max:500'],
        ]);

        $link = $this->accessService->assertGuardianCanAccessStudent($guardian, (int) $validated['student_id']);
        /** @var Student $student */
        $student = $link->student;
        $enrollment = $this->accessService->resolveActiveEnrollment($student);

        if ($enrollment === null || $enrollment->school_class_id === null) {
            return back()->withErrors(['requested_school_class_id' => 'No active class enrollment found for this child.']);
        }

        $requestedClassId = (int) $validated['requested_school_class_id'];

        if ($requestedClassId === $enrollment->school_class_id) {
            return back()->withErrors(['requested_school_class_id' => 'Please select a different class than the current class.']);
        }

        $targetClass = SchoolClass::query()
            ->where('id', $requestedClassId)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('grade_level_id', $enrollment->grade_level_id)
            ->where('branch_id', $enrollment->branch_id)
            ->first();

        if ($targetClass === null) {
            return back()->withErrors(['requested_school_class_id' => 'Selected class is not eligible for transfer in the current grade level.']);
        }

        $hasPending = StudentTransferRequest::query()
            ->where('student_id', $student->id)
            ->where('status', StudentTransferRequest::STATUS_PENDING)
            ->exists();

        if ($hasPending) {
            return back()->withErrors(['requested_school_class_id' => 'This child already has a pending class transfer request.']);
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

        return back()->with('success', 'Class transfer request submitted for Student Affairs review.');
    }

    public function summons(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);

        return Inertia::render(
            'portals/parent/summons',
            $this->dataService->buildSummonsPage($user, $guardian, $childId),
        );
    }

    public function acknowledgeSummons(Request $request, ParentSummons $summons): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $this->accessService->assertGuardianCanAccessStudent($guardian, $summons->student_id);

        $this->summonsWorkflow->transition(
            $summons,
            SummonsStatus::Acknowledged,
            $user,
            'Guardian confirmed receipt of summons',
        );

        return back()->with('success', 'Receipt of summons confirmed.');
    }

    public function rescheduleSummons(Request $request, ParentSummons $summons): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $this->accessService->assertGuardianCanAccessStudent($guardian, $summons->student_id);

        if (! StudentAffairsSetting::current()->guardian_reschedule_allowed) {
            abort(403, 'Reschedule requests are currently disabled.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $this->summonsWorkflow->transition(
            $summons,
            SummonsStatus::Rescheduled,
            $user,
            'Guardian reschedule request: '.(string) $validated['reason'],
        );

        return back()->with('success', 'Reschedule request submitted to Student Affairs.');
    }

    public function lostAndFound(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);

        return Inertia::render(
            'portals/parent/lost-and-found',
            $this->dataService->buildLostAndFoundPage($user, $guardian, $childId),
        );
    }

    public function notifications(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);

        return Inertia::render(
            'portals/parent/notifications',
            $this->dataService->buildNotificationsPage($user, $guardian, $childId),
        );
    }

    public function markNotificationRead(Request $request, string $notificationId): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->accessService->resolveGuardianForUser($user);

        /** @var DatabaseNotification|null $notification */
        $notification = $user->notifications()->where('id', $notificationId)->first();
        if ($notification !== null && $notification->read_at === null) {
            $notification->markAsRead();
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllNotificationsRead(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->accessService->resolveGuardianForUser($user);

        $user->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function profile(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);

        return Inertia::render(
            'portals/parent/profile',
            $this->dataService->buildProfilePage($user, $guardian, $childId),
        );
    }

    public function downloadDocument(Request $request, IssuedAcademicDocument $document): HttpResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $this->accessService->assertGuardianCanAccessStudent($guardian, $document->student_id);

        if ($document->status !== IssuedDocumentStatus::Issued) {
            abort(403, 'This document is not available for download.');
        }

        $this->accessService->logDocumentDownload(
            user: $user,
            studentId: $document->student_id,
            documentType: $document->document_type->value,
            documentId: $document->id,
            ipAddress: $request->ip(),
        );

        return $this->pdfService->downloadDocumentPdf($document, inline: false);
    }

    public function downloadFinancialDocument(Request $request, FinancialDocument $document): HttpResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);

        $studentId = $this->financeDataService->assertGuardianCanDownloadFinancialDocument($guardian, $document);

        if ($studentId > 0) {
            $this->accessService->logDocumentDownload(
                user: $user,
                studentId: $studentId,
                documentType: 'finance_'.$document->document_type->value,
                documentId: $document->id,
                ipAddress: $request->ip(),
            );
        }

        return $this->financialDocumentPdfService->downloadDocument($document, inline: false);
    }

    public function storeRequest(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);

        $base = $request->validate([
            'type' => ['required', 'string', 'in:student_request,excuse,early_departure,grade_appeal'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
        ]);

        $link = $this->accessService->assertGuardianCanAccessStudent($guardian, (int) $base['student_id']);
        /** @var Student $student */
        $student = $link->student;

        match ($base['type']) {
            'student_request' => $this->handleStudentRequest($request, $user, $student),
            'excuse' => $this->handleExcuse($request, $user, $student),
            'early_departure' => $this->handleEarlyDeparture($request, $user, $student),
            'grade_appeal' => $this->handleGradeAppeal($request, $user, $student),
            default => abort(422, 'Unsupported request type.'),
        };

        return back()->with('success', 'Request submitted successfully.');
    }

    public function replyToRequest(Request $request, StudentRequest $studentRequest): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $this->accessService->assertGuardianCanAccessStudent($guardian, $studentRequest->student_id);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:2000'],
        ]);

        $this->requestService->replyToStudentRequest($user, $studentRequest, (string) $validated['body']);

        return back()->with('success', 'Reply posted.');
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->accessService->resolveGuardianForUser($user);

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

    private function resolveRequestedChildId(Request $request): ?int
    {
        return $request->filled('child_id') ? $request->integer('child_id') : null;
    }

    private function handleStudentRequest(Request $request, User $user, Student $student): void
    {
        $validated = $request->validate([
            'request_type_id' => ['required', 'integer', 'exists:student_request_types,id'],
            'description' => ['required', 'string', 'min:3', 'max:2000'],
            'priority' => ['nullable', 'string', 'in:low,normal,high,urgent'],
        ]);

        $this->requestService->createStudentRequest(
            user: $user,
            student: $student,
            requestTypeId: (int) $validated['request_type_id'],
            description: (string) $validated['description'],
            priority: (string) ($validated['priority'] ?? 'normal'),
        );
    }

    private function handleExcuse(Request $request, User $user, Student $student): void
    {
        $validated = $request->validate([
            'attendance_record_id' => ['required', 'integer', 'exists:attendance_records,id'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $this->requestService->createAttendanceExcuse(
            user: $user,
            student: $student,
            attendanceRecordId: (int) $validated['attendance_record_id'],
            reason: (string) $validated['reason'],
            attachment: $request->file('attachment'),
        );
    }

    private function handleEarlyDeparture(Request $request, User $user, Student $student): void
    {
        $validated = $request->validate([
            'request_date' => ['required', 'date'],
            'expected_exit_time' => ['required', 'date_format:H:i'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $this->requestService->createEarlyDeparture(
            user: $user,
            student: $student,
            requestDate: (string) $validated['request_date'],
            expectedExitTime: (string) $validated['expected_exit_time'],
            reason: (string) $validated['reason'],
        );
    }

    private function handleGradeAppeal(Request $request, User $user, Student $student): void
    {
        $validated = $request->validate([
            'subject_result_id' => ['required', 'integer', 'exists:subject_results,id'],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
            'exam_score_id' => ['nullable', 'integer', 'exists:exam_scores,id'],
        ]);

        $this->requestService->createGradeAppeal(
            user: $user,
            student: $student,
            subjectResultId: (int) $validated['subject_result_id'],
            reason: (string) $validated['reason'],
            examScoreId: isset($validated['exam_score_id']) ? (int) $validated['exam_score_id'] : null,
        );
    }
}
