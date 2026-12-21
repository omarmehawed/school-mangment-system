<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Staff\Models\ClassTeacherAssignment;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Staff\Services\TeachingAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class TeachingAssignmentController extends Controller
{
    public function __construct(
        private readonly TeachingAssignmentService $service,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStaffIds = StaffProfile::query()->visibleTo($actor)->pluck('id');
        $visibleTeacherIds = TeacherProfile::query()->whereIn('staff_profile_id', $visibleStaffIds)->pluck('id');

        $assignments = TeachingAssignment::query()
            ->with([
                'teacherProfile.staffProfile:id,employee_number,first_name_en,last_name_en,first_name_ar,last_name_ar,branch_id',
                'subject:id,name_en,name_ar,code',
                'schoolClass:id,name_en,name_ar,code,branch_id,grade_level_id',
                'academicYear:id,name_en,name_ar',
            ])
            ->whereIn('teacher_profile_id', $visibleTeacherIds)
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->paginate(20);

        $classTeachers = ClassTeacherAssignment::query()
            ->with([
                'schoolClass:id,name_en,name_ar,code',
                'teacherProfile.staffProfile:id,first_name_en,last_name_en,first_name_ar,last_name_ar',
                'academicYear:id,name_en,name_ar',
            ])
            ->where('is_active', true)
            ->whereIn('teacher_profile_id', $visibleTeacherIds)
            ->get();

        return Inertia::render('staff/teaching-assignments', [
            'assignments' => $assignments,
            'classTeachers' => $classTeachers,
            'teachers' => TeacherProfile::query()
                ->with(['staffProfile:id,employee_number,first_name_en,last_name_en,first_name_ar,last_name_ar,branch_id', 'teachableSubjects:id'])
                ->whereIn('id', $visibleTeacherIds)
                ->get(),
            'subjects' => Subject::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code']),
            'classes' => SchoolClass::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code', 'branch_id', 'academic_year_id']),
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar', 'is_current']),
            'academicTerms' => AcademicTerm::query()->orderBy('start_date')->get(['id', 'academic_year_id', 'name_en', 'name_ar']),
            'canOverrideSubjectRule' => $actor->can('teaching_assignments.override_subject_rule'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'teacher_profile_id' => ['required', 'integer', 'exists:teacher_profiles,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'weekly_periods' => ['nullable', 'integer', 'min:1', 'max:40'],
            'is_co_teacher' => ['boolean'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'notes' => ['nullable', 'string', 'max:500'],
            'override_subject_rule' => ['boolean'],
        ]);

        $this->service->assign([
            'teacher_profile_id' => (int) $validated['teacher_profile_id'],
            'subject_id' => (int) $validated['subject_id'],
            'school_class_id' => (int) $validated['school_class_id'],
            'academic_year_id' => (int) $validated['academic_year_id'],
            'academic_term_id' => isset($validated['academic_term_id']) ? (int) $validated['academic_term_id'] : null,
            'weekly_periods' => isset($validated['weekly_periods']) ? (int) $validated['weekly_periods'] : null,
            'is_co_teacher' => (bool) ($validated['is_co_teacher'] ?? false),
            'effective_from' => (string) $validated['effective_from'],
            'effective_to' => $validated['effective_to'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'override_subject_rule' => (bool) ($validated['override_subject_rule'] ?? false),
        ], $actor);

        return back()->with('success', __('Teaching assignment created successfully.'));
    }

    public function close(Request $request, TeachingAssignment $assignment): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validate([
            'effective_to' => ['nullable', 'date'],
        ]);

        $this->service->close($assignment, $validated['effective_to'] ?? null, $actor);

        return back()->with('success', __('Teaching assignment closed.'));
    }

    public function assignClassTeacher(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'teacher_profile_id' => ['required', 'integer', 'exists:teacher_profiles,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'effective_from' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->service->assignClassTeacher(
            (int) $validated['school_class_id'],
            (int) $validated['teacher_profile_id'],
            (int) $validated['academic_year_id'],
            (string) $validated['effective_from'],
            $actor,
            $validated['notes'] ?? null,
        );

        return back()->with('success', __('Class teacher assigned successfully.'));
    }
}
