<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Contracts\BranchContext;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Services\TeacherWorkloadService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class TeacherManagementController extends Controller
{
    public function __construct(
        private readonly TeacherWorkloadService $workloadService,
        private readonly BranchContext $branchContext,
        private readonly AcademicYearContext $yearContext,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $academicYears = AcademicYear::query()
            ->orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->get(['id', 'name_en', 'name_ar', 'code', 'status', 'is_current']);

        $contextYearId = $this->yearContext->selectedYearId();
        $defaultYearId = $academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id;
        $selectedYearId = $request->filled('academic_year_id')
            ? $request->integer('academic_year_id')
            : ($contextYearId ?? ($defaultYearId !== null ? (int) $defaultYearId : null));

        $activeBranchId = $this->branchContext->activeBranchId();
        $effectiveBranchId = $request->filled('branch_id')
            ? $request->integer('branch_id')
            : $activeBranchId;

        $selectedYear = $selectedYearId !== null ? $academicYears->firstWhere('id', $selectedYearId) : null;
        $currentYear = $academicYears->firstWhere('is_current', true);
        $isViewingHistorical = $selectedYear !== null && $currentYear !== null && $selectedYear->id !== $currentYear->id;

        $baseQuery = StaffProfile::query()
            ->visibleTo($user)
            ->where(static function (Builder $q): void {
                $q->where('staff_type', 'teacher')
                    ->orWhereHas('teacherProfile');
            })
            ->when($effectiveBranchId !== null, static fn (Builder $q) => $q->where('branch_id', $effectiveBranchId))
            ->when($isViewingHistorical && $selectedYearId !== null, static function (Builder $q) use ($selectedYearId): void {
                // Strictly isolate historical/empty academic years: only teachers assigned in that year
                $q->whereHas('teacherProfile.teachingAssignments', static fn (Builder $ta) => $ta->where('academic_year_id', $selectedYearId));
            })
            ->with([
                'branch:id,name_en,name_ar',
                'user:id,name,email,username,avatar_path',
                'teacherProfile.academicDepartment:id,name_en,name_ar',
                'creator:id,name,avatar_path',
                'updater:id,name,avatar_path',
            ]);

        // KPI counts across visible teachers (before table search/status filter)
        $allVisibleTeachers = (clone $baseQuery)->with('teacherProfile')->get();
        $allTeacherProfileIds = $allVisibleTeachers
            ->map(static fn (StaffProfile $s): ?int => $s->teacherProfile?->id)
            ->filter()
            ->values()
            ->all();

        $allWorkloads = $this->workloadService->summarizeForTeachers($allTeacherProfileIds, $selectedYearId);

        $kpis = [
            'total_teachers' => $allVisibleTeachers->count(),
            'active_teachers' => $allVisibleTeachers->filter(static fn (StaffProfile $s) => ($s->status?->value ?? (string) $s->status) === 'active')->count(),
            'assigned_this_year' => collect($allWorkloads)->filter(static fn (array $w) => $w['assignments_count'] > 0)->count(),
            'unassigned_this_year' => max(0, $allVisibleTeachers->count() - collect($allWorkloads)->filter(static fn (array $w) => $w['assignments_count'] > 0)->count()),
            'overloaded_teachers' => collect($allWorkloads)->filter(static fn (array $w) => $w['workload_status'] === 'overloaded')->count(),
            'total_weekly_periods' => collect($allWorkloads)->sum('weekly_periods'),
        ];

        // Apply filters
        if ($request->filled('search')) {
            $term = trim((string) $request->string('search'));
            $baseQuery->where(static function (Builder $q) use ($term): void {
                $q->where('first_name_en', 'like', "%{$term}%")
                    ->orWhere('last_name_en', 'like', "%{$term}%")
                    ->orWhere('first_name_ar', 'like', "%{$term}%")
                    ->orWhere('last_name_ar', 'like', "%{$term}%")
                    ->orWhere('employee_number', 'like', "%{$term}%")
                    ->orWhereHas('user', static fn (Builder $u) => $u->where('email', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%"));
            });
        }

        if ($request->filled('branch_id')) {
            $baseQuery->where('branch_id', $request->integer('branch_id'));
        }

        if ($request->filled('status')) {
            $baseQuery->where('status', (string) $request->string('status'));
        }

        if ($request->filled('department_id')) {
            $deptId = $request->integer('department_id');
            $baseQuery->whereHas('teacherProfile', static fn (Builder $tp) => $tp->where('academic_department_id', $deptId));
        }

        if ($request->filled('subject_id')) {
            $subjectId = $request->integer('subject_id');
            $baseQuery->whereHas('teacherProfile.teachingAssignments', static function (Builder $ta) use ($subjectId, $selectedYearId): void {
                $ta->where('subject_id', $subjectId)->where('is_active', true);
                if ($selectedYearId !== null) {
                    $ta->where('academic_year_id', $selectedYearId);
                }
            });
        }

        if ($request->filled('grade_level_id')) {
            $gradeId = $request->integer('grade_level_id');
            $baseQuery->whereHas('teacherProfile.teachingAssignments', static function (Builder $ta) use ($gradeId, $selectedYearId): void {
                $ta->where('is_active', true)
                    ->whereHas('schoolClass', static fn (Builder $c) => $c->where('grade_level_id', $gradeId));
                if ($selectedYearId !== null) {
                    $ta->where('academic_year_id', $selectedYearId);
                }
            });
        }

        if ($request->filled('school_class_id')) {
            $classId = $request->integer('school_class_id');
            $baseQuery->whereHas('teacherProfile.teachingAssignments', static function (Builder $ta) use ($classId, $selectedYearId): void {
                $ta->where('school_class_id', $classId)->where('is_active', true);
                if ($selectedYearId !== null) {
                    $ta->where('academic_year_id', $selectedYearId);
                }
            });
        }

        if ($request->filled('has_account')) {
            if ($request->string('has_account')->toString() === 'yes') {
                $baseQuery->whereNotNull('user_id');
            } elseif ($request->string('has_account')->toString() === 'no') {
                $baseQuery->whereNull('user_id');
            }
        }

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));
        $paginated = $baseQuery
            ->orderBy('first_name_en')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        $teachers = $paginated->through(static function (StaffProfile $staff) use ($allWorkloads): array {
            $tid = $staff->teacherProfile?->id;
            $workload = $tid !== null && isset($allWorkloads[$tid])
                ? $allWorkloads[$tid]
                : [
                    'weekly_periods' => 0,
                    'max_weekly_periods' => TeacherWorkloadService::DEFAULT_MAX_WEEKLY_PERIODS,
                    'workload_status' => 'unassigned',
                    'conflict_count' => 0,
                    'subjects' => [],
                    'grades' => [],
                    'classes' => [],
                    'assignments_count' => 0,
                ];

            return [
                'id' => $staff->id,
                'employee_number' => $staff->employee_number,
                'first_name_en' => $staff->first_name_en,
                'last_name_en' => $staff->last_name_en,
                'first_name_ar' => $staff->first_name_ar,
                'last_name_ar' => $staff->last_name_ar,
                'full_name_en' => trim(($staff->first_name_en ?? '').' '.($staff->last_name_en ?? '')),
                'full_name_ar' => trim(($staff->first_name_ar ?? '').' '.($staff->last_name_ar ?? '')),
                'job_title_en' => $staff->job_title_en,
                'job_title_ar' => $staff->job_title_ar,
                'status' => $staff->status?->value ?? (string) $staff->status,
                'branch' => $staff->branch !== null ? [
                    'id' => $staff->branch->id,
                    'name_en' => $staff->branch->name_en,
                    'name_ar' => $staff->branch->name_ar,
                ] : null,
                'department' => $staff->teacherProfile?->academicDepartment !== null ? [
                    'id' => $staff->teacherProfile->academicDepartment->id,
                    'name_en' => $staff->teacherProfile->academicDepartment->name_en,
                    'name_ar' => $staff->teacherProfile->academicDepartment->name_ar,
                ] : null,
                'user' => $staff->user !== null ? [
                    'id' => $staff->user->id,
                    'name' => $staff->user->name,
                    'email' => $staff->user->email,
                    'username' => $staff->user->username,
                    'avatar_url' => $staff->user->avatar_thumb_url ?? $staff->user->avatar_url,
                ] : null,
                'avatar_url' => $staff->user?->avatar_thumb_url ?? $staff->user?->avatar_url,
                'audit' => method_exists($staff, 'toAuditAttribution') ? $staff->toAuditAttribution() : null,
                'workload' => $workload,
            ];
        });

        return Inertia::render('staff/teachers/index', [
            'kpis' => $kpis,
            'teachers' => $teachers,
            'filters' => [
                'academic_year_id' => $selectedYearId,
                'branch_id' => $request->filled('branch_id') ? $request->integer('branch_id') : null,
                'department_id' => $request->filled('department_id') ? $request->integer('department_id') : null,
                'subject_id' => $request->filled('subject_id') ? $request->integer('subject_id') : null,
                'grade_level_id' => $request->filled('grade_level_id') ? $request->integer('grade_level_id') : null,
                'school_class_id' => $request->filled('school_class_id') ? $request->integer('school_class_id') : null,
                'status' => $request->filled('status') ? (string) $request->string('status') : null,
                'has_account' => $request->filled('has_account') ? (string) $request->string('has_account') : null,
                'search' => $request->filled('search') ? (string) $request->string('search') : '',
            ],
            'options' => [
                'academicYears' => $academicYears,
                'branches' => Branch::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
                'departments' => AcademicDepartment::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
                'subjects' => Subject::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
                'grades' => GradeLevel::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
                'classes' => SchoolClass::query()
                    ->when($selectedYearId !== null, static fn (Builder $q) => $q->where('academic_year_id', $selectedYearId))
                    ->orderBy('name_en')
                    ->get(['id', 'name_en', 'name_ar', 'grade_level_id', 'branch_id']),
            ],
            'can' => [
                'create' => $user->can('staff.create') || $user->can('teachers.manage'),
                'update' => $user->can('staff.update') || $user->can('teachers.manage'),
                'archive' => $user->can('staff.archive') || $user->can('teachers.manage'),
                'manage_assignments' => $user->can('teaching_assignments.manage') || $user->can('teachers.manage'),
            ],
        ]);
    }

    public function update(Request $request, StaffProfile $staffProfile): RedirectResponse
    {
        abort_unless(
            StaffProfile::query()->visibleTo($request->user())->whereKey($staffProfile->id)->exists(),
            403,
        );

        $validated = $request->validate([
            'first_name_en' => ['required', 'string', 'max:120'],
            'last_name_en' => ['required', 'string', 'max:120'],
            'first_name_ar' => ['nullable', 'string', 'max:120'],
            'last_name_ar' => ['nullable', 'string', 'max:120'],
            'job_title_en' => ['nullable', 'string', 'max:150'],
            'job_title_ar' => ['nullable', 'string', 'max:150'],
            'status' => ['required', 'string', 'in:active,on_leave,suspended,archived'],
        ]);

        $staffProfile->update($validated);

        return back()->with('success', __('Teacher profile updated successfully.'));
    }

    public function archive(Request $request, StaffProfile $staffProfile): RedirectResponse
    {
        abort_unless(
            StaffProfile::query()->visibleTo($request->user())->whereKey($staffProfile->id)->exists(),
            403,
        );

        $staffProfile->update([
            'status' => StaffStatus::Archived,
        ]);

        return back()->with('success', __('Teacher archived while preserving user account and academic history.'));
    }
}
