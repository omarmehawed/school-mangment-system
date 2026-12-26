<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Portals\Models\StudentTransferRequest;
use App\Modules\StudentAffairs\Services\UnifiedTransferWorkflowService;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PortalTransferRequestController extends Controller
{
    public function __construct(
        private readonly UnifiedTransferWorkflowService $workflowService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');

        $baseQuery = StudentTransferRequest::query()
            ->with([
                'student:id,student_number,first_name,father_full_name,first_name_en,last_name_en',
                'fromSchoolClass:id,name_en,name_ar',
                'requestedSchoolClass:id,name_en,name_ar',
                'requester:id,name,email',
                'reviewer:id,name',
            ])
            ->whereIn('student_id', $visibleStudentIds);

        $kpis = [
            'total' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', StudentTransferRequest::STATUS_PENDING)->count(),
            'executed' => (clone $baseQuery)->where('status', StudentTransferRequest::STATUS_EXECUTED)->count(),
            'rejected' => (clone $baseQuery)->where('status', StudentTransferRequest::STATUS_REJECTED)->count(),
        ];

        $requests = (clone $baseQuery)
            ->when($request->filled('status'), static fn (Builder $q) => $q->where('status', (string) $request->string('status')))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('student-affairs/transfer-requests', [
            'kpis' => $kpis,
            'requests' => $requests,
            'filters' => [
                'status' => $request->filled('status') ? (string) $request->string('status') : '',
            ],
            'can' => [
                'review' => $actor->can('student_transfers.manage') || $actor->can('student_affairs.cases.manage') || $actor->isSchoolAdministrator(),
            ],
        ]);
    }

    public function approve(Request $request, StudentTransferRequest $transferRequest): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless(Student::query()->visibleTo($actor)->whereKey($transferRequest->student_id)->exists(), 403);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->workflowService->approveAndExecute($transferRequest, $actor, $validated['review_note'] ?? null);

        return back()->with('success', __('Transfer request approved and executed via EnrollmentService.'));
    }

    public function reject(Request $request, StudentTransferRequest $transferRequest): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless(Student::query()->visibleTo($actor)->whereKey($transferRequest->student_id)->exists(), 403);

        $validated = $request->validate([
            'review_note' => ['required', 'string', 'max:1000'],
        ]);

        $this->workflowService->reject($transferRequest, $actor, $validated['review_note']);

        return back()->with('success', __('Transfer request rejected.'));
    }
}
