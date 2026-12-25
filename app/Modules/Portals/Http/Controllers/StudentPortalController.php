<?php

declare(strict_types=1);

namespace App\Modules\Portals\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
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
    private const ALLOWED_TABS = ['home', 'learning', 'attendance', 'results', 'more'];

    public function __construct(
        private readonly PortalAccessService $accessService,
        private readonly StudentPortalDataService $dataService,
        private readonly ReportCardPdfService $pdfService,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->accessService->resolveStudentForUser($user);

        $tab = $request->string('tab')->toString();
        if (! in_array($tab, self::ALLOWED_TABS, true)) {
            $tab = 'home';
        }

        $month = $request->string('month')->toString() ?: null;
        $dashboard = $this->dataService->buildDashboard($user, $student, $month);

        return Inertia::render('portals/student/index', [
            'tab' => $tab,
            'month' => $dashboard['attendance']['month'],
            'student' => $dashboard['student'],
            'home' => $dashboard['home'],
            'learning' => $dashboard['learning'],
            'attendance' => $dashboard['attendance'],
            'results' => $dashboard['results'],
            'more' => $dashboard['more'],
        ]);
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
