<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\SchoolBranding;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Timetable\Models\TimetableVersion;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class TimetableViewController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        $versions = TimetableVersion::query()
            ->visibleTo($actor)
            ->with(['branch:id,name_en,name_ar', 'academicYear:id,name_en,name_ar', 'template:id,name_en,name_ar,code'])
            ->orderByRaw("CASE WHEN status = 'published' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get();

        $firstVersion = $versions->first();
        $selectedVersionId = $request->integer('version_id') ?: ($firstVersion !== null ? $firstVersion->id : 0);
        $selectedVersion = $versions->firstWhere('id', $selectedVersionId);

        $viewMode = (string) $request->query('view', 'class'); // class | teacher | classroom | branch | daily
        $selectedDay = $request->integer('day', 0);

        $periods = $selectedVersion !== null && $selectedVersion->template !== null
            ? $selectedVersion->template->periods()->where('status', 'active')->get()
            : collect();

        $schedule = $selectedVersion !== null
            ? (SchoolSchedule::query()->where('branch_id', $selectedVersion->branch_id)->first()
                ?? SchoolSchedule::query()->whereNull('branch_id')->first())
            : null;

        $entries = $selectedVersion !== null
            ? $selectedVersion->entries()
                ->with([
                    'schoolClass:id,name_en,name_ar,code,grade_level_id',
                    'period',
                    'requirement.subjectOffering.subject:id,name_en,name_ar,code',
                    'classroom:id,name,code,room_type',
                    'entryTeachers.teacherProfile.staffProfile:id,first_name_en,last_name_en,first_name_ar,last_name_ar',
                ])
                ->get()
            : collect();

        $classes = $selectedVersion !== null
            ? SchoolClass::query()
                ->where('branch_id', $selectedVersion->branch_id)
                ->where('academic_year_id', $selectedVersion->academic_year_id)
                ->orderBy('name_en')
                ->get(['id', 'name_en', 'name_ar', 'code'])
            : collect();

        $teachers = TeacherProfile::query()
            ->with('staffProfile:id,first_name_en,last_name_en,first_name_ar,last_name_ar')
            ->orderBy('id')
            ->limit(200)
            ->get();

        $classrooms = $selectedVersion !== null
            ? Classroom::query()
                ->where('branch_id', $selectedVersion->branch_id)
                ->where('status', RecordStatus::Active)
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'room_type'])
            : collect();

        $schoolProfile = SchoolProfile::query()->first(['name_en', 'name_ar', 'code']);
        $branding = SchoolBranding::query()->first(['primary_logo_path', 'primary_color']);

        return Inertia::render('timetable/views', [
            'versions' => $versions,
            'selectedVersion' => $selectedVersion,
            'viewMode' => $viewMode,
            'selectedDay' => $selectedDay,
            'workingDays' => $schedule !== null ? $schedule->working_days : [0, 1, 2, 3, 4],
            'periods' => $periods,
            'entries' => $entries,
            'classes' => $classes,
            'teachers' => $teachers,
            'classrooms' => $classrooms,
            'schoolProfile' => $schoolProfile,
            'branding' => $branding,
        ]);
    }
}
