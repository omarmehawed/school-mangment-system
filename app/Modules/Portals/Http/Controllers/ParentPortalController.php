<?php

declare(strict_types=1);

namespace App\Modules\Portals\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Portals\Services\ParentPortalDataService;
use App\Modules\Portals\Services\PortalAccessService;
use App\Modules\Portals\Services\PortalUnifiedRequestService;
use App\Modules\Results\Enums\IssuedDocumentStatus;
use App\Modules\Results\Models\IssuedAcademicDocument;
use App\Modules\Results\Services\ReportCardPdfService;
use App\Modules\StudentAffairs\Models\StudentRequest;
use App\Modules\Students\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class ParentPortalController extends Controller
{
    private const ALLOWED_TABS = ['overview', 'learning', 'attendance', 'results', 'requests', 'more'];

    public function __construct(
        private readonly PortalAccessService $accessService,
        private readonly ParentPortalDataService $dataService,
        private readonly PortalUnifiedRequestService $requestService,
        private readonly ReportCardPdfService $pdfService,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->accessService->resolveGuardianForUser($user);

        $tab = $request->string('tab')->toString();
        if (! in_array($tab, self::ALLOWED_TABS, true)) {
            $tab = 'overview';
        }

        $childId = $request->filled('child_id') ? $request->integer('child_id') : null;
        $month = $request->string('month')->toString() ?: null;

        $dashboard = $this->dataService->buildDashboard($user, $guardian, $childId, $month);

        return Inertia::render('portals/parent/index', [
            'tab' => $tab,
            'month' => $month ?? now()->format('Y-m'),
            'guardian' => $dashboard['guardian'],
            'children' => $dashboard['children'],
            'selected_child_id' => $dashboard['selected_child_id'],
            'selected_child' => $dashboard['selected_child'],
            'requests' => $dashboard['requests'],
            'request_types' => $dashboard['request_types'],
            'preferences' => $dashboard['preferences'],
            'notifications' => $dashboard['notifications'],
        ]);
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
