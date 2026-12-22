<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Enums\ClassroomType;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\SubjectOffering;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Models\EmployeeBranchAssignment;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Timetable\Enums\DeliveryMode;
use App\Modules\Timetable\Enums\TeachingAssignmentRole;
use App\Modules\Timetable\Models\ClassSubjectRequirement;
use App\Modules\Timetable\Models\TeacherWorkloadRule;
use App\Modules\Timetable\Models\TimetableSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class ClassRequirementController extends Controller
{
    public function indexRequirements(Request $request): Response
    {
        $requirements = ClassSubjectRequirement::query()
            ->with([
                'schoolClass:id,name_en,name_ar,code,branch_id,academic_year_id,grade_level_id',
                'schoolClass.branch:id,name_en,name_ar',
                'subjectOffering:id,subject_id,grade_level_id,branch_id,academic_year_id',
                'subjectOffering.subject:id,name_en,name_ar,code',
            ])
            ->withCount(['teachingAssignments' => static fn ($q) => $q->where('is_active', true)->where('status', 'active')])
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('timetable/requirements', [
            'requirements' => $requirements,
            'classes' => SchoolClass::query()
                ->with(['branch:id,name_en,name_ar', 'academicYear:id,name_en,name_ar'])
                ->orderBy('name_en')
                ->limit(200)
                ->get(['id', 'name_en', 'name_ar', 'code', 'branch_id', 'academic_year_id', 'grade_level_id']),
            'offerings' => SubjectOffering::query()
                ->with('subject:id,name_en,name_ar,code')
                ->orderByDesc('id')
                ->limit(300)
                ->get(['id', 'subject_id', 'branch_id', 'academic_year_id', 'grade_level_id']),
            'classroomTypes' => ClassroomType::values(),
            'deliveryModes' => DeliveryMode::values(),
        ]);
    }

    public function storeRequirement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'subject_offering_id' => ['required', 'integer', 'exists:subject_offerings,id'],
            'weekly_periods_required' => ['required', 'integer', 'min:1', 'max:20'],
            'max_periods_per_day' => ['nullable', 'integer', 'min:1', 'max:10'],
            'preferred_days' => ['nullable', 'array'],
            'preferred_days.*' => ['integer', 'min:0', 'max:6'],
            'consecutive_periods_preferred' => ['boolean'],
            'minimum_separation_days' => ['nullable', 'integer', 'min:0', 'max:6'],
            'required_classroom_type' => ['nullable', 'string', 'max:48'],
            'required_facilities' => ['nullable', 'array'],
            'required_facilities.*' => ['string', 'max:64'],
            'requires_physical_classroom' => ['boolean'],
            'delivery_mode' => ['required', Rule::in(DeliveryMode::values())],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $schoolClass = SchoolClass::query()->findOrFail((int) $validated['school_class_id']);
        $offering = SubjectOffering::query()->findOrFail((int) $validated['subject_offering_id']);

        if ($schoolClass->academic_year_id !== $offering->academic_year_id
            || $schoolClass->branch_id !== $offering->branch_id
            || $schoolClass->grade_level_id !== $offering->grade_level_id) {
            return back()->withErrors([
                'subject_offering_id' => __('Subject offering must match the academic class year, branch, and grade level.'),
            ]);
        }

        $exists = ClassSubjectRequirement::query()
            ->where('school_class_id', $schoolClass->id)
            ->where('subject_offering_id', $offering->id)
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'subject_offering_id' => __('A requirement already exists for this academic class and subject offering.'),
            ]);
        }

        ClassSubjectRequirement::query()->create([
            ...$validated,
            'consecutive_periods_preferred' => (bool) ($validated['consecutive_periods_preferred'] ?? false),
            'requires_physical_classroom' => (bool) ($validated['requires_physical_classroom'] ?? true),
            'status' => 'active',
        ]);

        return back()->with('success', __('Class subject requirement created successfully.'));
    }

    public function archiveRequirement(ClassSubjectRequirement $requirement): RedirectResponse
    {
        $requirement->update(['status' => 'archived']);

        return back()->with('success', __('Class subject requirement archived.'));
    }

    public function indexAssignments(Request $request): Response
    {
        $assignments = TeachingAssignment::query()
            ->with([
                'teacherProfile.staffProfile:id,first_name_en,last_name_en,first_name_ar,last_name_ar,branch_id,status',
                'schoolClass:id,name_en,name_ar,code',
                'subject:id,name_en,name_ar,code',
                'academicYear:id,name_en,name_ar',
                'classSubjectRequirement:id,weekly_periods_required',
            ])
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $teachers = TeacherProfile::query()
            ->with(['staffProfile:id,first_name_en,last_name_en,first_name_ar,last_name_ar,branch_id,status', 'availabilityRules'])
            ->orderBy('id')
            ->limit(200)
            ->get();

        $workloadRules = TeacherWorkloadRule::query()
            ->with(['teacherProfile.staffProfile:id,first_name_en,last_name_en,first_name_ar,last_name_ar', 'academicYear:id,name_en,name_ar'])
            ->orderByDesc('id')
            ->get();

        $requirements = ClassSubjectRequirement::query()
            ->where('status', 'active')
            ->with(['schoolClass:id,name_en,name_ar,code,branch_id,academic_year_id,grade_level_id', 'subjectOffering.subject:id,name_en,name_ar'])
            ->orderByDesc('id')
            ->limit(250)
            ->get();

        $settings = TimetableSetting::current();
        $activeAssignments = TeachingAssignment::query()
            ->where('is_active', true)
            ->where('status', 'active')
            ->with(['teacherProfile.staffProfile:id,first_name_en,last_name_en,first_name_ar,last_name_ar'])
            ->get();

        $workloadMap = [];
        foreach ($workloadRules as $wr) {
            $workloadMap[$wr->teacher_profile_id] = $wr->max_periods_per_week;
        }

        $assignedPeriodsByTeacher = [];
        foreach ($activeAssignments as $ta) {
            $assignedPeriodsByTeacher[$ta->teacher_profile_id] = ($assignedPeriodsByTeacher[$ta->teacher_profile_id] ?? 0) + (int) ($ta->weekly_periods ?? 0);
        }

        $teacherLoads = $teachers->map(static function (TeacherProfile $tp) use ($assignedPeriodsByTeacher, $workloadMap, $settings): array {
            return [
                'teacher_profile_id' => $tp->id,
                'assigned_weekly_periods' => $assignedPeriodsByTeacher[$tp->id] ?? 0,
                'max_weekly_periods' => $workloadMap[$tp->id] ?? $settings->max_periods_per_week_default,
            ];
        })->values()->all();

        $matrixClasses = SchoolClass::query()
            ->with(['branch:id,name_en,name_ar', 'gradeLevel:id,name_en,name_ar'])
            ->orderBy('grade_level_id')
            ->orderBy('name_en')
            ->limit(150)
            ->get(['id', 'name_en', 'name_ar', 'code', 'branch_id', 'academic_year_id', 'grade_level_id']);

        $matrixOfferings = SubjectOffering::query()
            ->with(['subject:id,name_en,name_ar,code,academic_department_id'])
            ->orderBy('display_order')
            ->limit(300)
            ->get(['id', 'academic_year_id', 'branch_id', 'grade_level_id', 'subject_id']);

        $matrixCells = [];
        foreach ($requirements as $req) {
            $cellAssignments = $activeAssignments->where('class_subject_requirement_id', $req->id)->values();
            $primary = $cellAssignments->first();
            $matrixCells[] = [
                'requirement_id' => $req->id,
                'school_class_id' => $req->school_class_id,
                'subject_offering_id' => $req->subject_offering_id,
                'subject_id' => $req->subjectOffering !== null ? $req->subjectOffering->subject_id : null,
                'weekly_periods_required' => $req->weekly_periods_required,
                'assignment_id' => $primary !== null ? $primary->id : null,
                'teacher_profile_id' => $primary !== null ? $primary->teacher_profile_id : null,
                'assignment_role' => $primary !== null ? $primary->assignment_role->value : 'primary',
                'teachers_count' => $cellAssignments->count(),
            ];
        }

        return Inertia::render('timetable/assignments', [
            'assignments' => $assignments,
            'teachers' => $teachers,
            'teacherLoads' => $teacherLoads,
            'workloadRules' => $workloadRules,
            'requirements' => $requirements,
            'matrixClasses' => $matrixClasses,
            'matrixOfferings' => $matrixOfferings,
            'matrixCells' => $matrixCells,
            'academicYears' => AcademicYear::query()->orderByDesc('is_current')->get(['id', 'name_en', 'name_ar']),
            'assignmentRoles' => TeachingAssignmentRole::values(),
            'settings' => $settings,
        ]);
    }

    /**
     * Unified Matrix Cell Upsert: atomically creates/updates ClassSubjectRequirement (weekly periods)
     * and its Primary/Co-Teacher TeachingAssignment for a (school_class_id, subject_offering_id) pair.
     */
    public function upsertMatrixCell(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'subject_offering_id' => ['required', 'integer', 'exists:subject_offerings,id'],
            'weekly_periods_required' => ['required', 'integer', 'min:1', 'max:20'],
            'teacher_profile_id' => ['nullable', 'integer', 'exists:teacher_profiles,id'],
            'assignment_role' => ['nullable', Rule::in(TeachingAssignmentRole::values())],
        ]);

        $schoolClass = SchoolClass::query()->findOrFail((int) $validated['school_class_id']);
        $offering = SubjectOffering::query()->findOrFail((int) $validated['subject_offering_id']);

        if ($schoolClass->academic_year_id !== $offering->academic_year_id
            || $schoolClass->branch_id !== $offering->branch_id
            || $schoolClass->grade_level_id !== $offering->grade_level_id) {
            return back()->withErrors([
                'subject_offering_id' => __('Subject offering must match the academic class year, branch, and grade level.'),
            ]);
        }

        $requirement = ClassSubjectRequirement::query()->updateOrCreate(
            [
                'school_class_id' => $schoolClass->id,
                'subject_offering_id' => $offering->id,
            ],
            [
                'weekly_periods_required' => (int) $validated['weekly_periods_required'],
                'requires_physical_classroom' => true,
                'delivery_mode' => DeliveryMode::InPerson,
                'status' => 'active',
            ],
        );

        if (isset($validated['teacher_profile_id'])) {
            $teacher = TeacherProfile::query()->with(['staffProfile', 'teachableSubjects', 'subjectSpecializations'])->findOrFail((int) $validated['teacher_profile_id']);
            $staff = $teacher->staffProfile;
            if ($staff === null || $staff->status !== StaffStatus::Active) {
                return back()->withErrors(['teacher_profile_id' => __('Selected teacher does not have an active employment status.')]);
            }

            $hasBranch = $staff->branch_id === $schoolClass->branch_id
                || EmployeeBranchAssignment::query()
                    ->where('staff_profile_id', $staff->id)
                    ->where('branch_id', $schoolClass->branch_id)
                    ->where('status', 'active')
                    ->exists();

            if (! $hasBranch) {
                return back()->withErrors(['teacher_profile_id' => __('Selected teacher is not assigned to the class branch.')]);
            }

            $role = isset($validated['assignment_role'])
                ? TeachingAssignmentRole::from($validated['assignment_role'])
                : TeachingAssignmentRole::Primary;

            // Replace existing active primary assignment for this cell if changing teacher
            TeachingAssignment::query()
                ->where('class_subject_requirement_id', $requirement->id)
                ->where('assignment_role', $role->value)
                ->where('teacher_profile_id', '!=', $teacher->id)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'status' => 'ended',
                    'effective_to' => now()->toDateString(),
                ]);

            TeachingAssignment::query()->updateOrCreate(
                [
                    'class_subject_requirement_id' => $requirement->id,
                    'teacher_profile_id' => $teacher->id,
                    'is_active' => true,
                ],
                [
                    'school_class_id' => $schoolClass->id,
                    'subject_id' => $offering->subject_id,
                    'academic_year_id' => $schoolClass->academic_year_id,
                    'weekly_periods' => $requirement->weekly_periods_required,
                    'is_co_teacher' => $role === TeachingAssignmentRole::CoTeacher,
                    'assignment_role' => $role,
                    'status' => 'active',
                    'effective_from' => now()->toDateString(),
                    'assigned_by' => $actor->id,
                ],
            );
        }

        return back()->with('success', __('Teacher-class assignment matrix updated successfully.'));
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'class_subject_requirement_id' => ['required', 'integer', 'exists:class_subject_requirements,id'],
            'teacher_profile_id' => ['required', 'integer', 'exists:teacher_profiles,id'],
            'assignment_role' => ['required', Rule::in(TeachingAssignmentRole::values())],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $req = ClassSubjectRequirement::query()->with(['schoolClass', 'subjectOffering'])->findOrFail((int) $validated['class_subject_requirement_id']);
        $teacher = TeacherProfile::query()->with(['staffProfile', 'teachableSubjects', 'subjectSpecializations'])->findOrFail((int) $validated['teacher_profile_id']);

        if ($req->schoolClass === null || $req->subjectOffering === null) {
            return back()->withErrors(['class_subject_requirement_id' => __('Invalid class subject requirement.')]);
        }

        $staff = $teacher->staffProfile;
        if ($staff === null || $staff->status !== StaffStatus::Active) {
            return back()->withErrors(['teacher_profile_id' => __('Selected teacher does not have an active employment status.')]);
        }

        $hasBranch = $staff->branch_id === $req->schoolClass->branch_id
            || EmployeeBranchAssignment::query()
                ->where('staff_profile_id', $staff->id)
                ->where('branch_id', $req->schoolClass->branch_id)
                ->where('status', 'active')
                ->exists();

        if (! $hasBranch) {
            return back()->withErrors(['teacher_profile_id' => __('Selected teacher is not assigned to the class branch.')]);
        }

        $settings = TimetableSetting::current();
        if ($settings->require_specialization_match) {
            $subjectId = $req->subjectOffering->subject_id;
            $specialized = $teacher->teachableSubjects->contains('id', $subjectId)
                || $teacher->subjectSpecializations->contains('subject_id', $subjectId);
            if (! $specialized) {
                return back()->withErrors(['teacher_profile_id' => __('School policy requires the teacher to specialize in this subject.')]);
            }
        }

        $duplicate = TeachingAssignment::query()
            ->where('class_subject_requirement_id', $req->id)
            ->where('teacher_profile_id', $teacher->id)
            ->where('is_active', true)
            ->where('status', 'active')
            ->exists();

        if ($duplicate) {
            return back()->withErrors(['teacher_profile_id' => __('This teacher is already actively assigned to this class subject requirement.')]);
        }

        $role = TeachingAssignmentRole::from($validated['assignment_role']);

        // Authoritatively derive school_class_id, subject_id, academic_year_id from the requirement (single source of truth)
        TeachingAssignment::query()->create([
            'class_subject_requirement_id' => $req->id,
            'teacher_profile_id' => $teacher->id,
            'school_class_id' => $req->school_class_id,
            'subject_id' => $req->subjectOffering->subject_id,
            'academic_year_id' => $req->schoolClass->academic_year_id,
            'weekly_periods' => $req->weekly_periods_required,
            'is_co_teacher' => $role === TeachingAssignmentRole::CoTeacher,
            'assignment_role' => $role,
            'is_active' => true,
            'status' => 'active',
            'effective_from' => $validated['effective_from'],
            'effective_to' => $validated['effective_to'] ?? null,
            'assigned_by' => $actor->id,
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', __('Teaching assignment created successfully.'));
    }

    public function archiveAssignment(TeachingAssignment $assignment): RedirectResponse
    {
        $assignment->update([
            'is_active' => false,
            'status' => 'archived',
            'effective_to' => $assignment->effective_to ?? now()->toDateString(),
        ]);

        return back()->with('success', __('Teaching assignment archived.'));
    }

    public function storeWorkloadRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'teacher_profile_id' => ['required', 'integer', 'exists:teacher_profiles,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'max_periods_per_day' => ['required', 'integer', 'min:1', 'max:14'],
            'max_periods_per_week' => ['required', 'integer', 'min:1', 'max:60'],
            'max_consecutive_periods' => ['required', 'integer', 'min:1', 'max:10'],
            'max_daily_teaching_minutes' => ['nullable', 'integer', 'min:30', 'max:720'],
            'min_break_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'min_branch_travel_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        TeacherWorkloadRule::query()->updateOrCreate(
            [
                'teacher_profile_id' => (int) $validated['teacher_profile_id'],
                'academic_year_id' => $validated['academic_year_id'] ?? null,
            ],
            $validated,
        );

        return back()->with('success', __('Teacher workload rule saved successfully.'));
    }
}
