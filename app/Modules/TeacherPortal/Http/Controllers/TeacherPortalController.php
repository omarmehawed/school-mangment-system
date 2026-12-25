<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Students\Models\Student;
use App\Modules\TeacherPortal\Enums\RequestPriority;
use App\Modules\TeacherPortal\Enums\StudentReferralTarget;
use App\Modules\TeacherPortal\Enums\TeacherNoteCategory;
use App\Modules\TeacherPortal\Enums\TeacherNoteVisibility;
use App\Modules\TeacherPortal\Enums\TeacherRequestCategory;
use App\Modules\TeacherPortal\Models\TeacherNote;
use App\Modules\TeacherPortal\Models\TeacherRequest;
use App\Modules\TeacherPortal\Models\TeacherRequestAttachment;
use App\Modules\TeacherPortal\Services\TeacherScopeService;
use App\Modules\TeacherPortal\Services\TeacherWorkspaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class TeacherPortalController extends Controller
{
    public function __construct(
        private readonly TeacherWorkspaceService $workspaceService,
        private readonly TeacherScopeService $scopeService,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        $user = $this->authenticatedUser($request);
        $payload = $this->workspaceService->buildWorkspacePayload($user, $request);

        return Inertia::render('teacher/index', $payload);
    }

    public function showStudent(Request $request, Student $student): JsonResponse|InertiaResponse
    {
        $user = $this->authenticatedUser($request);
        $profile = $this->workspaceService->buildScopedStudentProfile($user, $student);

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json($profile);
        }

        $payload = $this->workspaceService->buildWorkspacePayload($user, $request);
        $payload['active_tab'] = 'students';
        $payload['selected_student_profile'] = $profile;

        return Inertia::render('teacher/index', $payload);
    }

    public function storeNote(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        /** @var array{student_id: int, subject_id?: int|null, school_class_id?: int|null, category: string, content: string, visibility: string, note_date?: string|null} $validated */
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'category' => ['required', 'string', Rule::in(array_map(static fn (TeacherNoteCategory $c): string => $c->value, TeacherNoteCategory::cases()))],
            'content' => ['required', 'string', 'max:5000'],
            'visibility' => ['required', 'string', Rule::in(array_map(static fn (TeacherNoteVisibility $v): string => $v->value, TeacherNoteVisibility::cases()))],
            'note_date' => ['nullable', 'date'],
        ]);

        $this->workspaceService->createNote($user, $validated);

        return back()->with('success', 'Teacher note recorded.');
    }

    public function destroyNote(Request $request, TeacherNote $teacherNote): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $this->workspaceService->deleteNote($user, $teacherNote);

        return back()->with('success', 'Teacher note deleted.');
    }

    public function storeReferral(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        /** @var array{student_id: int, subject_id?: int|null, school_class_id?: int|null, target_department: string, reason: string, priority: string} $validated */
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'target_department' => ['required', 'string', Rule::in(array_map(static fn (StudentReferralTarget $t): string => $t->value, StudentReferralTarget::cases()))],
            'reason' => ['required', 'string', 'max:5000'],
            'priority' => ['required', 'string', Rule::in(array_map(static fn (RequestPriority $p): string => $p->value, RequestPriority::cases()))],
        ]);

        $this->workspaceService->createReferral($user, $validated);

        return back()->with('success', 'Student referral submitted.');
    }

    public function storeRequest(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        /** @var array{branch_id?: int|null, category: string, title: string, description: string, priority: string, requested_date?: string|null} $validated */
        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'category' => ['required', 'string', Rule::in(array_map(static fn (TeacherRequestCategory $c): string => $c->value, TeacherRequestCategory::cases()))],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'priority' => ['required', 'string', Rule::in(array_map(static fn (RequestPriority $p): string => $p->value, RequestPriority::cases()))],
            'requested_date' => ['nullable', 'date'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,txt'],
        ]);

        $rawFiles = $request->file('attachments', []);
        /** @var list<UploadedFile> $files */
        $files = [];
        if (is_array($rawFiles)) {
            foreach ($rawFiles as $file) {
                $files[] = $file;
            }
        } elseif ($rawFiles !== null) {
            $files[] = $rawFiles;
        }

        $this->workspaceService->createRequest($user, $validated, $files);

        return back()->with('success', 'Teacher request submitted.');
    }

    public function cancelRequest(Request $request, TeacherRequest $teacherRequest): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        /** @var array{comment?: string|null} $validated */
        $validated = $request->validate([
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->workspaceService->cancelRequest($user, $teacherRequest, $validated['comment'] ?? null);

        return back()->with('success', 'Teacher request cancelled.');
    }

    public function downloadAttachment(Request $request, TeacherRequestAttachment $attachment): StreamedResponse
    {
        $user = $this->authenticatedUser($request);
        $teacherRequest = $attachment->teacherRequest;

        if ($teacherRequest === null) {
            abort(404);
        }

        $this->scopeService->assertOwnsRequest($user, $teacherRequest);

        if (! Storage::disk('local')->exists($attachment->file_path)) {
            abort(404, 'Attachment file not found.');
        }

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        /** @var array{default_branch_id?: int|null, calendar_view: string, notification_digest: bool} $validated */
        $validated = $request->validate([
            'default_branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'calendar_view' => ['required', 'string', Rule::in(['day', 'week'])],
            'notification_digest' => ['required', 'boolean'],
        ]);

        $this->workspaceService->updatePreferences($user, $validated);

        return back()->with('success', 'Teacher portal preferences updated.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }
}
