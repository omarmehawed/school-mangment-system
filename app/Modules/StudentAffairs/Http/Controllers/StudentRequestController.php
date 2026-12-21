<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\StudentAffairs\Enums\RequestStatus;
use App\Modules\StudentAffairs\Models\StudentRequest;
use App\Modules\StudentAffairs\Models\StudentRequestType;
use App\Modules\StudentAffairs\Services\StudentAffairsService;
use App\Modules\Students\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class StudentRequestController extends Controller
{
    public function __construct(
        private readonly StudentAffairsService $affairs,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');

        $requests = StudentRequest::query()
            ->whereIn('student_id', $visibleStudentIds)
            ->with([
                'student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar',
                'requestType:id,name_en,name_ar',
                'assignedStaff:id,first_name_en,last_name_en,first_name_ar,last_name_ar',
                'statusHistories',
            ])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('student-affairs/requests', [
            'requests' => $requests,
            'requestTypes' => StudentRequestType::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'students' => Student::query()->visibleTo($actor)->orderByDesc('id')->limit(200)->get(['id', 'student_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'staffList' => StaffProfile::query()->where('status', 'active')->orderBy('first_name_en')->limit(200)->get(['id', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'statuses' => RequestStatus::values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'request_type_id' => ['required', 'integer', 'exists:student_request_types,id'],
            'requester_type' => ['required', Rule::in(['guardian', 'student', 'staff'])],
            'requester_reference' => ['nullable', 'string', 'max:191'],
            'description' => ['required', 'string', 'max:3000'],
            'assigned_to_staff_id' => ['nullable', 'integer', 'exists:staff_profiles,id'],
            'priority' => ['required', Rule::in(['low', 'normal', 'high', 'urgent'])],
        ]);

        $req = StudentRequest::query()->create([
            ...$validated,
            'request_number' => $this->affairs->nextRequestNumber(),
            'request_date' => now()->toDateString(),
            'status' => RequestStatus::Submitted,
            'created_by' => $actor->id,
        ]);

        $req->statusHistories()->create([
            'old_status' => null,
            'new_status' => RequestStatus::Submitted->value,
            'changed_by' => $actor->id,
            'reason' => 'Request submitted',
            'changed_at' => now(),
        ]);

        return back()->with('success', __('Student request created successfully.'));
    }

    public function transition(Request $request, StudentRequest $studentRequest): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'status' => ['required', Rule::in(RequestStatus::values())],
            'reason' => ['nullable', 'string', 'max:1000'],
            'resolution' => ['nullable', 'string', 'max:2000'],
        ]);

        $target = RequestStatus::from($validated['status']);
        if ($target === RequestStatus::Rejected && trim((string) ($validated['reason'] ?? '')) === '') {
            return back()->withErrors(['reason' => __('A rejection reason is required when rejecting a student request.')]);
        }

        $old = $studentRequest->status->value;
        $updates = ['status' => $target];
        if (! empty($validated['resolution'])) {
            $updates['resolution'] = $validated['resolution'];
        }
        if ($target === RequestStatus::Completed) {
            $updates['completed_at'] = now();
        }

        $studentRequest->update($updates);
        $studentRequest->statusHistories()->create([
            'old_status' => $old,
            'new_status' => $target->value,
            'changed_by' => $actor->id,
            'reason' => $validated['reason'] ?? null,
            'changed_at' => now(),
        ]);

        return back()->with('success', __('Student request status updated.'));
    }
}
