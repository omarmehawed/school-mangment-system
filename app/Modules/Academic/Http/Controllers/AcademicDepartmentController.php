<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\AcademicDepartmentHead;
use App\Modules\Academic\Models\AcademicDepartmentResponsibility;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\TeachingPlan;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class AcademicDepartmentController extends Controller
{
    public function __construct(
        private readonly AcademicYearContext $yearContext,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $hasHead = trim((string) $request->query('has_head', ''));

        $baseQuery = AcademicDepartment::query()->visibleTo($actor);

        $departments = (clone $baseQuery)
            ->with([
                'activeHead.teacherProfile.staffProfile:id,first_name,last_name,first_name_en,last_name_en,employee_number',
            ])
            ->withCount(['teachers', 'subjects', 'responsibilities'])
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->where('name_en', 'like', "%{$search}%")
                        ->orWhere('name_ar', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', static fn ($q) => $q->where('status', $status))
            ->when($hasHead === 'yes', static fn ($q) => $q->whereHas('activeHead'))
            ->when($hasHead === 'no', static fn ($q) => $q->whereDoesntHave('activeHead'))
            ->orderBy('display_order')
            ->orderBy('name_en')
            ->paginate(15)
            ->withQueryString();

        $visibleIds = (clone $baseQuery)->pluck('id');

        return Inertia::render('academic/departments', [
            'departments' => $departments,
            'stats' => [
                'total' => $visibleIds->count(),
                'active' => (clone $baseQuery)->where('status', RecordStatus::Active->value)->count(),
                'assigned_teachers' => TeacherProfile::query()->whereIn('academic_department_id', $visibleIds)->count(),
                'without_head' => (clone $baseQuery)->whereDoesntHave('activeHead')->count(),
                'assigned_subjects' => Subject::query()->whereIn('academic_department_id', $visibleIds)->count(),
            ],
            'statuses' => RecordStatus::values(),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'has_head' => $hasHead,
            ],
        ]);
    }

    public function show(Request $request, AcademicDepartment $academicDepartment): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $isVisible = AcademicDepartment::query()->visibleTo($actor)->where('id', $academicDepartment->id)->exists();
        abort_unless($isVisible, 403);

        $yearId = $request->filled('academic_year_id')
            ? (int) $request->query('academic_year_id')
            : $this->yearContext->selectedYearId();

        $academicDepartment->load([
            'activeHead.teacherProfile.staffProfile.user:id,name,username,email,status',
            'activeHead.assignedBy:id,name',
            'headAssignments.teacherProfile.staffProfile:id,first_name,last_name,first_name_en,last_name_en,employee_number',
            'headAssignments.assignedBy:id,name',
            'teachers.staffProfile.branch:id,name_en,name_ar',
            'teachers.staffProfile.user:id,username,status',
            'teachers.teachableSubjects:id,name_en,name_ar,code',
            'subjects' => static function ($q) use ($yearId): void {
                $q->withCount(['offerings' => static fn ($o) => $yearId !== null ? $o->where('academic_year_id', $yearId) : $o])
                    ->orderBy('display_order');
            },
            'responsibilities.assignedTeacher.staffProfile:id,first_name,last_name,first_name_en,last_name_en',
            'responsibilities.creator:id,name',
        ]);

        // Eligible teachers to become Department Head: active staff, active user account, belongs to this department
        $eligibleHeads = TeacherProfile::query()
            ->where('academic_department_id', $academicDepartment->id)
            ->whereHas('staffProfile', static function ($q): void {
                $q->where('status', StaffStatus::Active->value)
                    ->whereHas('user', static fn ($u) => $u->where('status', AccountStatus::Active->value));
            })
            ->with('staffProfile:id,first_name,last_name,first_name_en,last_name_en,employee_number')
            ->get();

        // Available teachers not yet in this department (for adding/reassigning)
        $otherTeachers = TeacherProfile::query()
            ->where(static fn ($q) => $q->whereNull('academic_department_id')->orWhere('academic_department_id', '!=', $academicDepartment->id))
            ->whereHas('staffProfile', static fn ($q) => $q->where('status', StaffStatus::Active->value))
            ->with(['staffProfile:id,first_name,last_name,first_name_en,last_name_en,employee_number', 'academicDepartment:id,name_en,name_ar'])
            ->get();

        // Real DB-backed department report metrics
        $subjectIds = $academicDepartment->subjects->pluck('id');
        $teacherIds = $academicDepartment->teachers->pluck('id');

        $teachingAssignmentsCount = $teacherIds->isNotEmpty()
            ? TeachingAssignment::query()
                ->whereIn('teacher_profile_id', $teacherIds)
                ->when($yearId !== null, static fn ($q) => $q->where('academic_year_id', $yearId))
                ->where('is_active', true)
                ->count()
            : 0;

        $curriculaCount = $subjectIds->isNotEmpty()
            ? Curriculum::query()->whereIn('subject_id', $subjectIds)->count()
            : 0;

        $teachingPlansCount = $subjectIds->isNotEmpty()
            ? TeachingPlan::query()
                ->when($yearId !== null, static fn ($q) => $q->where('academic_year_id', $yearId))
                ->whereHas('subjectOffering', static fn ($q) => $q->whereIn('subject_id', $subjectIds))
                ->count()
            : 0;

        $respCollection = $academicDepartment->responsibilities;

        return Inertia::render('academic/department-show', [
            'department' => $academicDepartment,
            'eligibleHeads' => $eligibleHeads,
            'otherTeachers' => $otherTeachers,
            'academicYears' => AcademicYear::query()->orderByDesc('is_current')->orderByDesc('start_date')->get(['id', 'code', 'name_en', 'name_ar', 'is_current']),
            'selectedYearId' => $yearId ? (string) $yearId : '',
            'reports' => [
                'teachers_count' => $academicDepartment->teachers->count(),
                'subjects_count' => $academicDepartment->subjects->count(),
                'teaching_assignments_count' => $teachingAssignmentsCount,
                'curricula_count' => $curriculaCount,
                'teaching_plans_count' => $teachingPlansCount,
                'responsibilities_total' => $respCollection->count(),
                'responsibilities_completed' => $respCollection->where('status', 'completed')->count(),
                'responsibilities_pending' => $respCollection->whereIn('status', ['pending', 'in_progress'])->count(),
                'responsibilities_overdue' => $respCollection
                    ->whereIn('status', ['pending', 'in_progress'])
                    ->filter(static fn (AcademicDepartmentResponsibility $r): bool => $r->due_date !== null && $r->due_date->isPast())
                    ->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', 'unique:academic_departments,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'display_order' => ['required', 'integer', 'min:1', 'max:999'],
            'status' => ['sometimes', Rule::in(RecordStatus::values())],
        ]);

        AcademicDepartment::query()->create([
            ...$validated,
            'status' => $validated['status'] ?? RecordStatus::Active->value,
        ]);

        return back()->with('success', __('Academic department created successfully.'));
    }

    public function update(Request $request, AcademicDepartment $academicDepartment): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', Rule::unique('academic_departments', 'code')->ignore($academicDepartment->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'display_order' => ['required', 'integer', 'min:1', 'max:999'],
            'status' => ['sometimes', Rule::in(RecordStatus::values())],
        ]);

        $academicDepartment->update($validated);

        return back()->with('success', __('Academic department updated successfully.'));
    }

    /**
     * Assign or change the Department Head in a single transaction,
     * preserving historical appointment records and enforcing all business rules.
     */
    public function assignHead(Request $request, AcademicDepartment $academicDepartment): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'teacher_profile_id' => ['required', 'integer', 'exists:teacher_profiles,id'],
            'started_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $teacher = TeacherProfile::query()->with('staffProfile.user')->findOrFail((int) $validated['teacher_profile_id']);

        if ((int) $teacher->academic_department_id !== (int) $academicDepartment->id) {
            return back()->withErrors(['teacher_profile_id' => __('The selected teacher must belong to this academic department.')]);
        }

        if ($teacher->staffProfile === null || $teacher->staffProfile->status !== StaffStatus::Active) {
            return back()->withErrors(['teacher_profile_id' => __('Only an active teacher can be assigned as Department Head.')]);
        }

        if ($teacher->staffProfile->user === null || $teacher->staffProfile->user->status !== AccountStatus::Active) {
            return back()->withErrors(['teacher_profile_id' => __('The Department Head must have an active user account.')]);
        }

        DB::transaction(function () use ($academicDepartment, $teacher, $validated, $actor): void {
            // End any currently active head appointment (preserving history)
            AcademicDepartmentHead::query()
                ->where('academic_department_id', $academicDepartment->id)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'ended_at' => now()->toDateString(),
                ]);

            AcademicDepartmentHead::query()->create([
                'academic_department_id' => $academicDepartment->id,
                'teacher_profile_id' => $teacher->id,
                'started_at' => $validated['started_at'] ?? now()->toDateString(),
                'is_active' => true,
                'assigned_by' => $actor->id,
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        return back()->with('success', __('Department head assigned successfully.'));
    }

    public function addTeacher(Request $request, AcademicDepartment $academicDepartment): RedirectResponse
    {
        $validated = $request->validate([
            'teacher_profile_id' => ['required', 'integer', 'exists:teacher_profiles,id'],
        ]);

        TeacherProfile::query()
            ->where('id', (int) $validated['teacher_profile_id'])
            ->update(['academic_department_id' => $academicDepartment->id]);

        return back()->with('success', __('Teacher assigned to academic department.'));
    }

    public function removeTeacher(AcademicDepartment $academicDepartment, TeacherProfile $teacherProfile): RedirectResponse
    {
        if ((int) $teacherProfile->academic_department_id === (int) $academicDepartment->id) {
            $isCurrentHead = $academicDepartment->activeHead()->where('teacher_profile_id', $teacherProfile->id)->exists();
            if ($isCurrentHead) {
                return back()->withErrors(['teacher' => __('Change the Department Head before removing this teacher from the department.')]);
            }

            $teacherProfile->update(['academic_department_id' => null]);
        }

        return back()->with('success', __('Teacher removed from academic department.'));
    }

    public function storeResponsibility(Request $request, AcademicDepartment $academicDepartment): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:2000'],
            'assigned_teacher_id' => ['nullable', 'integer', 'exists:teacher_profiles,id'],
            'due_date' => ['nullable', 'date'],
            'priority' => ['required', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        AcademicDepartmentResponsibility::query()->create([
            ...$validated,
            'academic_department_id' => $academicDepartment->id,
            'created_by' => $actor->id,
            'status' => 'pending',
        ]);

        return back()->with('success', __('Department responsibility created.'));
    }

    public function updateResponsibilityStatus(Request $request, AcademicDepartmentResponsibility $responsibility): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending', 'in_progress', 'completed', 'cancelled'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $responsibility->update([
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'completed' ? now() : null,
            'notes' => $validated['notes'] ?? $responsibility->notes,
        ]);

        return back()->with('success', __('Responsibility status updated.'));
    }
}
