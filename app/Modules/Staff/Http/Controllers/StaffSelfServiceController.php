<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Staff\Models\LeaveType;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Services\LeaveService;
use App\Modules\Staff\Services\StaffAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class StaffSelfServiceController extends Controller
{
    public function __construct(
        private readonly LeaveService $leaveService,
        private readonly StaffAuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $staff = StaffProfile::query()
            ->with([
                'branch:id,name_en,name_ar',
                'department:id,name_en,name_ar',
                'teacherProfile.teachingAssignments.subject:id,name_en,name_ar,code',
                'teacherProfile.teachingAssignments.schoolClass:id,name_en,name_ar,code',
                'contracts',
                'leaveBalances.leaveType:id,code,name_en,name_ar',
                'leaveRequests.leaveType:id,code,name_en,name_ar',
            ])
            ->where('user_id', $actor->id)
            ->first();

        return Inertia::render('staff/self-service', [
            'staff' => $staff,
            'leaveTypes' => LeaveType::query()->where('status', 'active')->orderBy('name_en')->get(),
        ]);
    }

    /**
     * Staff self-service may ONLY update allowed contact fields — never status, branch, job title, contracts, or assignments.
     */
    public function updateContact(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $staff = StaffProfile::query()->where('user_id', $actor->id)->firstOrFail();

        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:40'],
            'alternative_phone' => ['nullable', 'string', 'max:40'],
            'personal_email' => ['nullable', 'email', 'max:191'],
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:80'],
        ]);

        $staff->update($validated);
        $this->audit->log($staff, 'self_service_contact_updated', 'Staff updated own contact details', $actor);

        return back()->with('success', __('Contact details updated successfully.'));
    }

    public function submitLeave(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $staff = StaffProfile::query()->where('user_id', $actor->id)->firstOrFail();

        $validated = $request->validate([
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_half_day' => ['boolean'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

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
}
