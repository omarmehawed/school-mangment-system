<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Staff\Models\LeaveBalance;
use App\Modules\Staff\Models\LeaveRequest;
use App\Modules\Staff\Models\LeaveType;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class LeaveController extends Controller
{
    public function __construct(
        private readonly LeaveService $leaveService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStaffIds = StaffProfile::query()->visibleTo($actor)->pluck('id');
        $year = (int) $request->query('year', (int) now()->year);

        return Inertia::render('staff/leave', [
            'leaveTypes' => LeaveType::query()->orderBy('name_en')->get(),
            'requests' => LeaveRequest::query()
                ->with([
                    'staffProfile:id,employee_number,first_name_en,last_name_en,first_name_ar,last_name_ar,branch_id',
                    'leaveType:id,code,name_en,name_ar',
                    'reviewer:id,name',
                ])
                ->whereIn('staff_profile_id', $visibleStaffIds)
                ->orderByDesc('id')
                ->paginate(20),
            'balances' => LeaveBalance::query()
                ->with([
                    'staffProfile:id,employee_number,first_name_en,last_name_en,first_name_ar,last_name_ar',
                    'leaveType:id,code,name_en,name_ar',
                ])
                ->whereIn('staff_profile_id', $visibleStaffIds)
                ->where('year', $year)
                ->orderByDesc('id')
                ->limit(100)
                ->get(),
            'staffOptions' => StaffProfile::query()
                ->whereIn('id', $visibleStaffIds)
                ->orderBy('first_name_en')
                ->get(['id', 'employee_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'year' => $year,
            'canApprove' => $actor->can('leave_requests.approve'),
            'canManageTypes' => $actor->can('leave_types.manage'),
            'canManageBalances' => $actor->can('leave_balances.manage'),
        ]);
    }

    public function storeType(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64', 'unique:leave_types,code'],
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'is_paid' => ['boolean'],
            'requires_approval' => ['boolean'],
            'requires_attachment' => ['boolean'],
            'allow_negative_balance' => ['boolean'],
            'max_days_per_request' => ['nullable', 'integer', 'min:1', 'max:365'],
            'annual_allowance_days' => ['required', 'numeric', 'min:0', 'max:365'],
            'carry_over_days' => ['nullable', 'numeric', 'min:0', 'max:365'],
        ]);

        LeaveType::query()->create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'status' => 'active',
        ]);

        return back()->with('success', __('Leave type created successfully.'));
    }

    public function updateBalance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'staff_profile_id' => ['required', 'integer', 'exists:staff_profiles,id'],
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'allocated_days' => ['required', 'numeric', 'min:0', 'max:365'],
            'carried_over_days' => ['nullable', 'numeric', 'min:0', 'max:365'],
        ]);

        LeaveBalance::query()->updateOrCreate(
            [
                'staff_profile_id' => (int) $validated['staff_profile_id'],
                'leave_type_id' => (int) $validated['leave_type_id'],
                'year' => (int) $validated['year'],
            ],
            [
                'allocated_days' => (float) $validated['allocated_days'],
                'carried_over_days' => (float) ($validated['carried_over_days'] ?? 0),
            ],
        );

        return back()->with('success', __('Leave balance updated successfully.'));
    }

    public function storeRequest(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'staff_profile_id' => ['required', 'integer', 'exists:staff_profiles,id'],
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_half_day' => ['boolean'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $staff = StaffProfile::query()->findOrFail((int) $validated['staff_profile_id']);
        $this->authorize('view', $staff);
        $leaveType = LeaveType::query()->findOrFail((int) $validated['leave_type_id']);

        $this->leaveService->submit(
            $staff,
            $leaveType,
            (string) $validated['start_date'],
            (string) $validated['end_date'],
            (bool) ($validated['is_half_day'] ?? false),
            (string) $validated['reason'],
            $actor,
        );

        return back()->with('success', __('Leave request submitted successfully.'));
    }

    public function approve(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var StaffProfile $staff */
        $staff = $leaveRequest->staffProfile()->firstOrFail();
        $this->authorize('view', $staff);

        $validated = $request->validate(['review_note' => ['nullable', 'string', 'max:500']]);
        $this->leaveService->approve($leaveRequest, $actor, $validated['review_note'] ?? null);

        return back()->with('success', __('Leave request approved.'));
    }

    public function reject(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var StaffProfile $staff */
        $staff = $leaveRequest->staffProfile()->firstOrFail();
        $this->authorize('view', $staff);

        $validated = $request->validate(['review_note' => ['required', 'string', 'min:3', 'max:500']]);
        $this->leaveService->reject($leaveRequest, $actor, (string) $validated['review_note']);

        return back()->with('success', __('Leave request rejected.'));
    }

    public function cancel(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var StaffProfile $staff */
        $staff = $leaveRequest->staffProfile()->firstOrFail();
        $this->authorize('view', $staff);

        $validated = $request->validate(['review_note' => ['nullable', 'string', 'max:500']]);
        $this->leaveService->cancel($leaveRequest, $actor, $validated['review_note'] ?? null);

        return back()->with('success', __('Leave request cancelled.'));
    }
}
