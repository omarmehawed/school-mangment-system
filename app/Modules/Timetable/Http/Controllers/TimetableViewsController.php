<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\TimetableVersion;
use App\Modules\Timetable\Services\TimetableQueryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class TimetableViewsController extends Controller
{
    public function __construct(
        private readonly TimetableQueryService $queryService,
    ) {}

    /**
     * Workspace Section 6: Unified Timetable Views (Class, Teacher, Classroom Availability, Daily, Branch).
     */
    public function index(Request $request): Response
    {
        $versions = TimetableVersion::query()
            ->with(['branch:id,name_en,name_ar', 'academicYear:id,name_en,name_ar', 'academicTerm:id,name_en,name_ar'])
            ->orderByRaw("CASE WHEN status = 'published' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get();

        $selectedVersionId = $request->integer('version_id') ?: ($versions->first()?->id ?? 0);
        $version = $versions->firstWhere('id', $selectedVersionId);
        $viewMode = $request->string('mode')->toString() ?: 'class';

        $classes = $version
            ? SchoolClass::query()
                ->with(['gradeLevel:id,name_en,name_ar', 'classroom:id,name,code'])
                ->where('branch_id', $version->branch_id)
                ->where('academic_year_id', $version->academic_year_id)
                ->where('status', RecordStatus::Active->value)
                ->orderBy('grade_level_id')
                ->orderBy('name_en')
                ->get()
            : collect();

        $teachers = TeacherProfile::query()
            ->with(['staffProfile', 'academicDepartment:id,name_en,name_ar'])
            ->where('profile_status', 'active')
            ->get()
            ->map(fn (TeacherProfile $t): array => [
                'id' => $t->id,
                'name_en' => $t->staffProfile?->full_name_en ?? '',
                'name_ar' => $t->staffProfile?->full_name_ar ?? '',
                'department_en' => $t->academicDepartment?->name_en ?? '',
                'department_ar' => $t->academicDepartment?->name_ar ?? '',
            ]);

        $classrooms = $version
            ? Classroom::query()
                ->where('branch_id', $version->branch_id)
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'room_type', 'capacity', 'building', 'floor'])
            : collect();

        $selectedClassId = $request->integer('school_class_id') ?: ($classes->first()?->id ?? 0);
        $selectedTeacherId = $request->integer('teacher_profile_id') ?: ($teachers->first()['id'] ?? 0);
        $selectedClassroomId = $request->integer('classroom_id') ?: ($classrooms->first()?->id ?? 0);
        $workingDays = $version ? $this->queryService->workingDaysForBranch($version->branch_id) : [0, 1, 2, 3, 4];
        $selectedDay = $request->has('day_of_week') ? $request->integer('day_of_week') : ($workingDays[0] ?? 0);

        $payload = null;
        if ($version) {
            $payload = match ($viewMode) {
                'teacher' => $selectedTeacherId ? $this->queryService->forTeacher($version, $selectedTeacherId) : null,
                'classroom' => $selectedClassroomId ? $this->queryService->forClassroom($version, $selectedClassroomId) : null,
                'availability' => $this->queryService->classroomAvailability($version, $selectedDay),
                'daily' => $this->queryService->forDaily($version, $selectedDay),
                default => $selectedClassId ? $this->queryService->forClass($version, $selectedClassId) : null,
            };
        }

        return Inertia::render('timetable/views', [
            'mode' => $viewMode,
            'versions' => $versions,
            'selectedVersion' => $version,
            'classes' => $classes,
            'teachers' => $teachers,
            'classrooms' => $classrooms,
            'workingDays' => $workingDays,
            'filters' => [
                'version_id' => $selectedVersionId ?: null,
                'school_class_id' => $selectedClassId ?: null,
                'teacher_profile_id' => $selectedTeacherId ?: null,
                'classroom_id' => $selectedClassroomId ?: null,
                'day_of_week' => $selectedDay,
            ],
            'schedule' => $payload,
        ]);
    }

    /**
     * Teacher Personal Portal ("My Timetable") — derived from published timetable_entries.
     */
    public function myTimetable(Request $request): Response
    {
        $user = $request->user();
        $staff = $user ? StaffProfile::query()->where('user_id', $user->id)->first() : null;
        $teacher = $staff ? TeacherProfile::query()->with(['staffProfile', 'academicDepartment'])->where('staff_profile_id', $staff->id)->first() : null;

        $publishedVersion = TimetableVersion::query()
            ->with(['branch:id,name_en,name_ar', 'academicYear:id,name_en,name_ar', 'academicTerm:id,name_en,name_ar'])
            ->where('status', TimetableVersionStatus::Published->value)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();

        $schedule = ($teacher && $publishedVersion)
            ? $this->queryService->forTeacher($publishedVersion, $teacher->id)
            : null;

        return Inertia::render('timetable/my-timetable', [
            'teacher' => $teacher ? [
                'id' => $teacher->id,
                'name_en' => $teacher->staffProfile?->full_name_en ?? $user?->name ?? '',
                'name_ar' => $teacher->staffProfile?->full_name_ar ?? $user?->name ?? '',
                'department_en' => $teacher->academicDepartment?->name_en ?? '',
                'department_ar' => $teacher->academicDepartment?->name_ar ?? '',
                'teacher_code' => $teacher->teacher_code,
            ] : null,
            'version' => $publishedVersion,
            'schedule' => $schedule,
            'todayDayOfWeek' => (int) now()->dayOfWeek,
        ]);
    }

    /**
     * Student Portal ("Class Timetable") — STRICTLY queries only PUBLISHED versions.
     */
    public function studentTimetable(Request $request): Response
    {
        $user = $request->user();
        $student = $user ? Student::query()->where('user_id', $user->id)->first() : null;

        $enrollment = $student
            ? StudentEnrollment::query()
                ->with(['schoolClass.gradeLevel', 'schoolClass.classroom', 'branch', 'academicYear'])
                ->where('student_id', $student->id)
                ->where('enrollment_status', 'active')
                ->orderByDesc('id')
                ->first()
            : null;

        // Strictly published only — students NEVER see draft/validated/unapproved versions
        $publishedVersion = ($enrollment && $enrollment->school_class_id)
            ? $this->queryService->latestPublishedForBranch($enrollment->branch_id, $enrollment->academic_year_id)
            : null;

        $schedule = ($publishedVersion && $enrollment?->school_class_id)
            ? $this->queryService->forClass($publishedVersion, $enrollment->school_class_id)
            : null;

        return Inertia::render('timetable/student-timetable', [
            'student' => $student ? [
                'id' => $student->id,
                'student_number' => $student->student_number,
                'name_en' => trim(($student->first_name_en ?? '').' '.($student->last_name_en ?? '')) ?: ($user?->name ?? ''),
                'name_ar' => trim(($student->first_name_ar ?? '').' '.($student->last_name_ar ?? '')) ?: ($user?->name ?? ''),
            ] : null,
            'placement' => $enrollment ? [
                'branch_en' => $enrollment->branch?->name_en ?? '',
                'branch_ar' => $enrollment->branch?->name_ar ?? '',
                'year_en' => $enrollment->academicYear?->name_en ?? '',
                'year_ar' => $enrollment->academicYear?->name_ar ?? '',
                'grade_en' => $enrollment->schoolClass?->gradeLevel?->name_en ?? '',
                'grade_ar' => $enrollment->schoolClass?->gradeLevel?->name_ar ?? '',
                'class_en' => $enrollment->schoolClass?->name_en ?? '',
                'class_ar' => $enrollment->schoolClass?->name_ar ?? '',
                'section' => $enrollment->schoolClass?->section_name ?? '',
                'classroom_name' => $enrollment->schoolClass?->classroom?->name ?? '',
            ] : null,
            'version' => $publishedVersion,
            'schedule' => $schedule,
            'todayDayOfWeek' => (int) now()->dayOfWeek,
        ]);
    }
}
