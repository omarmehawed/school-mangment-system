<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SchoolSetup\Enums\AttendanceMode;
use App\Modules\SchoolSetup\Models\AttendancePolicy;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AttendancePolicyController extends Controller
{
    public function __construct(
        private readonly SchoolSetupService $setupService,
    ) {}

    public function index(): Response
    {
        $school = $this->setupService->getOrInitializeSchool();

        return Inertia::render('school-setup/attendance', [
            'policies' => AttendancePolicy::query()
                ->where('school_profile_id', $school->id)
                ->with('branch:id,name_en,name_ar')
                ->latest('effective_from')
                ->get(),
            'branches' => $school->branches()->where('status', 'active')->get(['id', 'name_en', 'name_ar']),
            'modes' => AttendanceMode::values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $school = $this->setupService->getOrInitializeSchool();

        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:191'],
            'name_ar' => ['required', 'string', 'max:191'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'mode' => ['required', Rule::in(AttendanceMode::values())],
            'grace_period_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'late_threshold_minutes' => ['required', 'integer', 'gte:grace_period_minutes', 'max:180'],
            'repeated_late_alert_count' => ['required', 'integer', 'min:1', 'max:30'],
            'excuse_required' => ['boolean'],
            'parent_excuse_allowed' => ['boolean'],
            'approval_required' => ['boolean'],
            'repeated_absence_threshold' => ['required', 'integer', 'min:1', 'max:60'],
            'guardian_notification_enabled' => ['boolean'],
            'floor_supervisor_handover_required' => ['boolean'],
            'effective_from' => ['required', 'date'],
        ]);

        AttendancePolicy::query()->create([
            ...$validated,
            'school_profile_id' => $school->id,
            'status' => 'active',
        ]);

        return back()->with('success', __('Attendance policy saved successfully.'));
    }
}
