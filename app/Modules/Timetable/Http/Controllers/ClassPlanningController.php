<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\ClassroomType;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectOffering;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Timetable\Enums\DeliveryMode;
use App\Modules\Timetable\Enums\TeachingAssignmentRole;
use App\Modules\Timetable\Models\ClassSubjectRequirement;
use App\Modules\Timetable\Models\TeacherWorkloadRule;
use App\Modules\Timetable\Services\DepartmentOwnershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class ClassPlanningController extends Controller
{
    public function __construct(
        private readonly DepartmentOwnershipService $ownership,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isSupervisory = $user ? $this->ownership->isSupervisoryAdmin($user) : false;
        $managedDeptIds = $user ? $this->ownership->managedDepartmentIds($user) : [];

        $branches = Branch::query()->where('status', 'active')->orderByDesc('is_default')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'is_default']);
        $academicYears = AcademicYear::query()->orderByDesc('is_current')->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar', 'is_current']);
        $departments = AcademicDepartment::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code']);

        $selectedBranchId = $request->integer('branch_id') ?: ($branches->first()?->id ?? 0);
        $selectedYearId = $request->integer('academic_year_id') ?: ($academicYears->first()?->id ?? 0);
        $selectedDeptId = $request->integer('academic_department_id') ?: ($managedDeptIds[0] ?? ($departments->first()?->id ?? 0));
        $selectedGradeId = $request->integer('grade_level_id') ?: null;
        $tab = $request->string('tab')->toString() ?: 'subject-load';

        $terms = AcademicTerm::query()
            ->when($selectedYearId > 0, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->orderBy('start_date')
            ->get(['id', 'academic_year_id', 'name_en', 'name_ar']);

        $gradeLevels = GradeLevel::query()
            ->with('stage:id,name_en,name_ar')
            ->where('status', 'active')
            ->orderBy('display_order')
            ->get(['id', 'educational_stage_id', 'name_en', 'name_ar', 'code']);

        $classes = SchoolClass::query()
            ->with('gradeLevel:id,name_en,name_ar,display_order')
            ->when($selectedBranchId > 0, fn ($q) => $q->where('branch_id', $selectedBranchId))
            ->when($selectedYearId > 0, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->when($selectedGradeId !== null, fn ($q) => $q->where('grade_level_id', $selectedGradeId))
            ->where('status', RecordStatus::Active->value)
            ->orderBy('grade_level_id')
            ->orderBy('name_en')
            ->get(['id', 'branch_id', 'academic_year_id', 'grade_level_id', 'name_en', 'name_ar', 'code', 'section_name']);

        $subjectOfferings = SubjectOffering::query()
            ->with(['subject:id,name_en,name_ar,code,academic_department_id,display_color', 'gradeLevel:id,name_en,name_ar'])
            ->when($selectedBranchId > 0, fn ($q) => $q->where('branch_id', $selectedBranchId))
            ->when($selectedYearId > 0, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->where('status', RecordStatus::Active->value)
            ->get();

        $requirements = ClassSubjectRequirement::query()
            ->with(['schoolClass.gradeLevel', 'subjectOffering.subject.academicDepartment', 'teachingAssignments.teacherProfile.staffProfile'])
            ->whereIn('school_class_id', $classes->pluck('id'))
            ->where('status', 'active')
            ->orderBy('school_class_id')
            ->get();

        $departmentSubjects = Subject::query()
            ->where('status', 'active')
            ->when($selectedDeptId > 0, fn ($q) => $q->where('academic_department_id', $selectedDeptId))
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_ar', 'code', 'academic_department_id', 'display_color']);

        $teachers = TeacherProfile::query()
            ->with(['staffProfile', 'academicDepartment:id,name_en,name_ar', 'teachableSubjects:id'])
            ->where('profile_status', 'active')
            ->get()
            ->map(fn (TeacherProfile $tp): array => [
                'id' => $tp->id,
                'teacher_code' => $tp->teacher_code,
                'academic_department_id' => $tp->academic_department_id,
                'department_name_en' => $tp->academicDepartment?->name_en ?? '',
                'department_name_ar' => $tp->academicDepartment?->name_ar ?? '',
                'name_en' => $tp->staffProfile?->full_name_en ?? '',
                'name_ar' => $tp->staffProfile?->full_name_ar ?? '',
                'teachable_subject_ids' => $tp->teachableSubjects->pluck('id')->all(),
            ]);

        $assignments = TeachingAssignment::query()
            ->with(['teacherProfile.staffProfile', 'subject.academicDepartment', 'schoolClass.gradeLevel'])
            ->when($selectedYearId > 0, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->whereIn('school_class_id', $classes->pluck('id'))
            ->where('is_active', true)
            ->get();

        $workloadRules = TeacherWorkloadRule::query()
            ->with('teacherProfile.staffProfile')
            ->when($selectedYearId > 0, fn ($q) => $q->where(fn ($sq) => $sq->where('academic_year_id', $selectedYearId)->orWhereNull('academic_year_id')))
            ->get();

        return Inertia::render('timetable/class-planning', [
            'tab' => $tab,
            'branches' => $branches,
            'academicYears' => $academicYears,
            'terms' => $terms,
            'departments' => $departments,
            'gradeLevels' => $gradeLevels,
            'classes' => $classes,
            'subjectOfferings' => $subjectOfferings,
            'requirements' => $requirements,
            'departmentSubjects' => $departmentSubjects,
            'teachers' => $teachers,
            'assignments' => $assignments,
            'workloadRules' => $workloadRules,
            'deliveryModes' => array_map(static fn (DeliveryMode $m): string => $m->value, DeliveryMode::cases()),
            'classroomTypes' => array_map(static fn (ClassroomType $c): string => $c->value, ClassroomType::cases()),
            'assignmentRoles' => array_map(static fn (TeachingAssignmentRole $r): string => $r->value, TeachingAssignmentRole::cases()),
            'ownership' => [
                'is_supervisory' => $isSupervisory,
                'managed_department_ids' => $managedDeptIds,
            ],
            'filters' => [
                'branch_id' => $selectedBranchId ?: null,
                'academic_year_id' => $selectedYearId ?: null,
                'academic_department_id' => $selectedDeptId ?: null,
                'grade_level_id' => $selectedGradeId,
            ],
        ]);
    }

    public function storeRequirement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'subject_offering_id' => ['required', 'integer', 'exists:subject_offerings,id'],
            'weekly_periods_required' => ['required', 'integer', 'min:1', 'max:25'],
            'max_periods_per_day' => ['nullable', 'integer', 'min:1', 'max:10'],
            'consecutive_periods_preferred' => ['boolean'],
            'required_classroom_type' => ['nullable', 'string', 'max:48'],
            'requires_physical_classroom' => ['boolean'],
            'delivery_mode' => ['required', Rule::enum(DeliveryMode::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        ClassSubjectRequirement::query()->updateOrCreate(
            [
                'school_class_id' => $validated['school_class_id'],
                'subject_offering_id' => $validated['subject_offering_id'],
            ],
            array_merge($validated, ['status' => 'active']),
        );

        return back()->with('success', 'Class subject requirement saved.');
    }

    public function destroyRequirement(ClassSubjectRequirement $requirement): RedirectResponse
    {
        $requirement->delete();

        return back()->with('success', 'Class subject requirement removed.');
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'teacher_profile_id' => ['required', 'integer', 'exists:teacher_profiles,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'weekly_periods' => ['nullable', 'integer', 'min:1', 'max:25'],
            'assignment_role' => ['required', Rule::enum(TeachingAssignmentRole::class)],
            'effective_from' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $subject = Subject::query()->findOrFail((int) $validated['subject_id']);
        $user = $request->user();
        if (! $user || ! $this->ownership->canManageSubject($user, $subject)) {
            abort(403, 'You can only assign teachers for subjects belonging to your managed academic department.');
        }

        // Link to ClassSubjectRequirement if one exists
        $req = ClassSubjectRequirement::query()
            ->where('school_class_id', $validated['school_class_id'])
            ->whereHas('subjectOffering', fn ($q) => $q->where('subject_id', $subject->id))
            ->first();

        TeachingAssignment::query()->updateOrCreate(
            [
                'school_class_id' => $validated['school_class_id'],
                'subject_id' => $validated['subject_id'],
                'academic_year_id' => $validated['academic_year_id'],
                'teacher_profile_id' => $validated['teacher_profile_id'],
            ],
            [
                'academic_term_id' => $validated['academic_term_id'] ?? null,
                'class_subject_requirement_id' => $req?->id,
                'weekly_periods' => $validated['weekly_periods'] ?? $req?->weekly_periods_required,
                'is_co_teacher' => $validated['assignment_role'] !== TeachingAssignmentRole::Primary->value,
                'assignment_role' => $validated['assignment_role'],
                'is_active' => true,
                'status' => 'active',
                'effective_from' => $validated['effective_from'],
                'assigned_by' => $user->id,
                'notes' => $validated['notes'] ?? null,
            ],
        );

        return back()->with('success', 'Teacher allocated to class & subject.');
    }

    public function destroyAssignment(Request $request, TeachingAssignment $assignment): RedirectResponse
    {
        $user = $request->user();
        $subject = $assignment->subject;
        if (! $user || ($subject && ! $this->ownership->canManageSubject($user, $subject))) {
            abort(403, 'You can only remove teacher allocations belonging to your managed academic department.');
        }

        $assignment->update([
            'is_active' => false,
            'status' => 'ended',
            'effective_to' => now()->toDateString(),
        ]);

        return back()->with('success', 'Teacher allocation removed.');
    }

    public function storeWorkloadRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'teacher_profile_id' => ['required', 'integer', 'exists:teacher_profiles,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'max_periods_per_day' => ['required', 'integer', 'min:1', 'max:15'],
            'max_periods_per_week' => ['required', 'integer', 'min:1', 'max:60'],
            'max_consecutive_periods' => ['required', 'integer', 'min:1', 'max:10'],
            'min_break_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'min_branch_travel_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        TeacherWorkloadRule::query()->updateOrCreate(
            [
                'teacher_profile_id' => $validated['teacher_profile_id'],
                'academic_year_id' => $validated['academic_year_id'] ?? null,
            ],
            $validated,
        );

        return back()->with('success', 'Teacher workload rule saved.');
    }
}
