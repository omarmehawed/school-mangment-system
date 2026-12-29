<?php

declare(strict_types=1);

namespace App\Modules\Portals\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Core\Enums\FileCategory;
use App\Modules\Core\Services\FileStorageService;
use App\Modules\Examinations\Services\ExamTimetableService;
use App\Modules\Finance\Models\FinancialDocument;
use App\Modules\Finance\Services\FinancialDocumentPdfService;
use App\Modules\Portals\Enums\GuardianAbility;
use App\Modules\Portals\Models\StudentTransferRequest;
use App\Modules\Portals\Policies\GuardianAccessPolicy;
use App\Modules\Portals\Services\ParentFinanceDataService;
use App\Modules\Portals\Services\ParentFinanceOverviewService;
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
use App\Modules\Students\Enums\StudentDocumentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentDocument;
use App\Modules\Students\Models\StudentDocumentType;
use App\Notifications\SystemInAppNotification;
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
        private readonly GuardianAccessPolicy $guardianPolicy,
        private readonly ParentFinanceOverviewService $financeOverviewService,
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

        if ($childId !== null) {
            $this->guardianPolicy->assertCanAccess($user, $childId, GuardianAbility::Academic);
        }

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

        if ($childId !== null) {
            $this->guardianPolicy->assertCanAccess($user, $childId, GuardianAbility::Academic);
        }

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

        if ($childId !== null) {
            $this->guardianPolicy->assertCanAccess($user, $childId, GuardianAbility::Academic);
        }

        $props = $this->dataService->buildExamSchedulePage($user, $guardian, $childId);
        $timetableService = app(ExamTimetableService::class);
        $tz = $timetableService->schoolTimezone();

        $linkedStudents = Student::query()->visibleToGuardianUser($user)->get();
        $selectedStudent = $childId !== null
            ? $linkedStudents->firstWhere('id', $childId)
            : null;

        $props['exam_timetable'] = $selectedStudent !== null
            ? $timetableService->forStudent($selectedStudent)
            : $timetableService->forStudents($linkedStudents);
        $props['timezone'] = $tz;
        $props['serverTime'] = now($tz)->toIso8601String();

        return Inertia::render('portals/parent/exam-schedule', $props);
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
        $isAllChildren = $request->query('child_id') === 'all';
        $childId = $isAllChildren ? null : $this->resolveRequestedChildId($request);

        if ($childId !== null) {
            $this->guardianPolicy->assertCanAccess($user, $childId, GuardianAbility::Financial);
        }

        $academicYearId = $request->integer('academic_year_id') ?: null;

        $props = $this->dataService->buildFeesPage($user, $guardian, $childId, $academicYearId);
        $props['is_all_children'] = $isAllChildren;
        $props['selected_academic_year_id'] = $academicYearId;
        $props['all_children_overview'] = $this->financeOverviewService->buildAllChildrenOverview($user, $academicYearId);
        $props['all_children_installments'] = $isAllChildren
            ? $this->financeOverviewService->buildAllChildrenInstallments($user, $academicYearId)
            : [];

        return Inertia::render('portals/parent/fees', $props);
    }

    public function payments(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);
        $childId = $this->resolveRequestedChildId($request);
        $scope = $request->string('scope')->toString() ?: 'child';

        if ($childId !== null) {
            $this->guardianPolicy->assertCanAccess($user, $childId, GuardianAbility::Financial);
        }

        $props = $this->dataService->buildPaymentsPage($user, $guardian, $childId, $scope);
        $selectedChildId = is_numeric($props['selected_child_id'] ?? null)
            ? (int) $props['selected_child_id']
            : null;
        $attemptsAndRefunds = $selectedChildId !== null
            ? $this->financeOverviewService->buildChildAttemptsAndRefunds($selectedChildId)
            : ['attempts' => [], 'refunds' => []];

        $props['payment_attempts'] = $attemptsAndRefunds['attempts'];
        $props['manual_refunds'] = $attemptsAndRefunds['refunds'];

        return Inertia::render('portals/parent/payments', $props);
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
            'attachment' => ['nullable', 'file', 'max:5120'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:5120'],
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

        $transfer = StudentTransferRequest::query()->create([
            'student_id' => $student->id,
            'from_school_class_id' => $enrollment->school_class_id,
            'requested_school_class_id' => $targetClass->id,
            'reason' => (string) $validated['reason'],
            'attachment_path' => null,
            'requested_by_user_id' => $user->id,
            'status' => StudentTransferRequest::STATUS_PENDING,
        ]);

        // FS-3: Store uploaded transfer attachments strictly via FileStorageService (never accept user-supplied paths).
        $uploadedFiles = [];
        if ($request->hasFile('attachment')) {
            $uploadedFiles[] = $request->file('attachment');
        }
        if ($request->hasFile('attachments')) {
            foreach ((array) $request->file('attachments') as $f) {
                if ($f !== null) {
                    $uploadedFiles[] = $f;
                }
            }
        }
        $fileStorage = app(FileStorageService::class);
        foreach ($uploadedFiles as $idx => $uploadedFile) {
            $stored = $fileStorage->store(
                $uploadedFile,
                FileCategory::TransferAttachment,
                $transfer,
                $user->id,
                $enrollment->branch_id
            );
            if ($idx === 0) {
                $transfer->update(['attachment_path' => $stored->uuid]);
            }
        }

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

    public function requestUnblock(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);

        $validated = $request->validate([
            'student_id' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $link = $this->accessService->assertGuardianCanAccessStudent($guardian, (int) $validated['student_id']);
        $student = $link->student;

        if ($student === null || ! $student->is_platform_suspended) {
            return back()->with('error', __('This student is not currently suspended.'));
        }

        $student->forceFill([
            'unblock_requested_at' => now(),
            'unblock_request_note' => $validated['note'] ?? null,
        ])->save();

        // Notify authorized Admins & Student Affairs staff
        $recipients = User::query()
            ->whereHas('roles', static fn ($q) => $q->where('name', 'School Administrator'))
            ->orWhereHas('roles.permissions', static fn ($q) => $q->where('name', 'students.platform_access.manage'))
            ->orWhereHas('permissions', static fn ($q) => $q->where('name', 'students.platform_access.manage'))
            ->get()
            ->unique('id');

        $studentName = $student->fullName('en');
        $notification = new SystemInAppNotification(
            titleEn: 'Platform Unblock Request',
            titleAr: 'طلب فك إيقاف المنصة',
            bodyEn: "Guardian {$user->name} requested platform reactivation for {$studentName}.".(isset($validated['note']) && $validated['note'] !== '' ? " Note: {$validated['note']}" : ''),
            bodyAr: "قام ولي الأمر {$user->name} بطلب إعادة تفعيل المنصة للطالب {$studentName}.".(isset($validated['note']) && $validated['note'] !== '' ? " ملاحظة: {$validated['note']}" : ''),
            category: 'platform_suspension',
            priority: 'important',
            actionUrl: "/students/{$student->id}",
            meta: ['student_id' => $student->id, 'guardian_user_id' => $user->id],
        );

        foreach ($recipients as $recipient) {
            $recipient->notify($notification);
        }

        return back()->with('success', __('Unblock request sent to school administration for review.'));
    }

    public function uploadMissingDocument(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);

        $validated = $request->validate([
            'student_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $link = $this->accessService->assertGuardianCanAccessStudent($guardian, (int) $validated['student_id']);
        $student = $link->student;

        if ($student === null || ! $student->is_platform_suspended || $student->platform_suspension_type !== 'missing_documents') {
            abort(403, __('Missing document upload is only available for missing-document suspensions.'));
        }

        $file = $request->file('file');
        $path = $file->store("private/students/{$student->id}/documents", 'local');

        $docType = StudentDocumentType::query()->firstOrCreate(
            ['code' => 'MISSING_DOC'],
            ['name_en' => 'Missing Official Document', 'name_ar' => 'مستند رسمي مستكمل', 'status' => 'active'],
        );

        StudentDocument::query()->create([
            'student_id' => $student->id,
            'document_type_id' => $docType->id,
            'title' => $validated['title'],
            'storage_disk' => 'local',
            'storage_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'file_size' => (int) $file->getSize(),
            'verification_status' => StudentDocumentStatus::Uploaded,
            'uploaded_by' => $user->id,
            'uploaded_at' => now(),
            'notes' => 'Uploaded by guardian during missing-documents hold (originals to be delivered to school).',
        ]);

        $student->forceFill([
            'unblock_requested_at' => now(),
            'unblock_request_note' => 'Uploaded missing document: '.$validated['title'],
        ])->save();

        // Notify Student Affairs & Admins
        $recipients = User::query()
            ->whereHas('roles', static fn ($q) => $q->whereIn('name', ['School Administrator', 'Student Affairs Officer']))
            ->orWhereHas('roles.permissions', static fn ($q) => $q->where('name', 'students.platform_access.manage'))
            ->get()
            ->unique('id');

        $studentName = $student->fullName('en');
        $notification = new SystemInAppNotification(
            titleEn: 'Missing Document Uploaded by Guardian',
            titleAr: 'تم رفع مستند ناقص بواسطة ولي الأمر',
            bodyEn: "Guardian {$user->name} uploaded '{$validated['title']}' for {$studentName}. Please verify and reactivate platform access.",
            bodyAr: "قام ولي الأمر {$user->name} برفع '{$validated['title']}' للطالب {$studentName}. يرجى المراجعة وإعادة تفعيل المنصة.",
            category: 'missing_documents',
            priority: 'important',
            actionUrl: "/students/{$student->id}",
            meta: ['student_id' => $student->id],
        );

        foreach ($recipients as $recipient) {
            $recipient->notify($notification);
        }

        return back()->with('success', __('Document uploaded successfully. Please also deliver the original copy to Student Affairs for reactivation.'));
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
