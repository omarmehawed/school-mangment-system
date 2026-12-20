<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\CurriculumVersion;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectOffering;
use Inertia\Inertia;
use Inertia\Response;

class AcademicDashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('academic/dashboard', [
            'stats' => [
                'educational_stages' => EducationalStage::query()->count(),
                'grade_levels' => GradeLevel::query()->count(),
                'academic_departments' => AcademicDepartment::query()->count(),
                'subjects' => Subject::query()->count(),
                'subject_offerings' => SubjectOffering::query()->count(),
                'curricula' => Curriculum::query()->count(),
                'curriculum_versions' => CurriculumVersion::query()->count(),
                'academic_classes' => SchoolClass::query()->count(),
                'classrooms' => Classroom::query()->count(),
            ],
        ]);
    }
}
