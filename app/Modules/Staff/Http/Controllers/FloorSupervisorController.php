<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Staff\Enums\FloorSupervisorScopeType;
use App\Modules\Staff\Models\FloorSupervisorAssignment;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Services\StaffAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class FloorSupervisorController extends Controller
{
    public function __construct(
        private readonly StaffAuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStaffIds = StaffProfile::query()->visibleTo($actor)->pluck('id');

        return Inertia::render('staff/floor-supervisors', [
            'assignments' => FloorSupervisorAssignment::query()
                ->with([
                    'staffProfile:id,employee_number,first_name_en,last_name_en,first_name_ar,last_name_ar,user_id',
                    'branch:id,name_en,name_ar',
                    'academicYear:id,name_en,name_ar',
                    'classes:id,name_en,name_ar,code',
                ])
                ->whereIn('staff_profile_id', $visibleStaffIds)
                ->orderByDesc('is_active')
                ->orderByDesc('id')
                ->get(),
            'staffOptions' => StaffProfile::query()
                ->whereIn('id', $visibleStaffIds)
                ->whereNotNull('user_id')
                ->orderBy('first_name_en')
                ->get(['id', 'employee_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'branch_id']),
            'branches' => Branch::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar']),
            'classes' => SchoolClass::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code', 'branch_id']),
            'scopeTypes' => FloorSupervisorScopeType::values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'staff_profile_id' => ['required', 'integer', 'exists:staff_profiles,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'scope_type' => ['required', Rule::in(FloorSupervisorScopeType::values())],
            'floor_label' => ['nullable', 'string', 'max:120'],
            'class_ids' => ['array'],
            'class_ids.*' => ['integer', 'exists:school_classes,id'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $staff = StaffProfile::query()->with('user')->findOrFail((int) $validated['staff_profile_id']);
        if ($staff->user === null) {
            throw ValidationException::withMessages([
                'staff_profile_id' => __('Floor Supervisor must be linked to a user account first.'),
            ]);
        }

        if ($validated['scope_type'] === FloorSupervisorScopeType::Floor->value && trim((string) ($validated['floor_label'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'floor_label' => __('Floor label is required when scope type is floor.'),
            ]);
        }

        if ($validated['scope_type'] === FloorSupervisorScopeType::Classes->value && ($validated['class_ids'] ?? []) === []) {
            throw ValidationException::withMessages([
                'class_ids' => __('Select at least one class when scope type is classes.'),
            ]);
        }

        DB::transaction(function () use ($validated, $staff, $actor): void {
            $assignment = FloorSupervisorAssignment::query()->create([
                'staff_profile_id' => $staff->id,
                'branch_id' => (int) $validated['branch_id'],
                'academic_year_id' => (int) $validated['academic_year_id'],
                'scope_type' => $validated['scope_type'],
                'floor_label' => $validated['floor_label'] ?? null,
                'effective_from' => $validated['effective_from'],
                'effective_to' => $validated['effective_to'] ?? null,
                'is_active' => true,
                'assigned_by' => $actor->id,
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($validated['scope_type'] === FloorSupervisorScopeType::Classes->value) {
                $assignment->classes()->sync($validated['class_ids'] ?? []);
            }

            $this->audit->log($staff, 'floor_supervisor_assigned', 'Assigned as Floor Supervisor', $actor, [
                'assignment_id' => $assignment->id,
                'scope_type' => $validated['scope_type'],
            ]);
        });

        return back()->with('success', __('Floor Supervisor assignment created successfully.'));
    }

    public function end(Request $request, FloorSupervisorAssignment $assignment): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $assignment->update([
            'is_active' => false,
            'effective_to' => now()->toDateString(),
        ]);

        if ($assignment->staffProfile !== null) {
            $this->audit->log($assignment->staffProfile, 'floor_supervisor_ended', 'Ended Floor Supervisor assignment', $actor, [
                'assignment_id' => $assignment->id,
            ]);
        }

        return back()->with('success', __('Floor Supervisor assignment ended.'));
    }
}
