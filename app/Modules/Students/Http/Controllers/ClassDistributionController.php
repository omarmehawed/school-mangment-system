<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\EducationalSystem;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

final class ClassDistributionController extends Controller
{
    public function index(Request $request): Response
    {
        $academicYears = AcademicYear::query()->orderByDesc('is_current')->orderByDesc('start_date')->get(['id', 'code', 'name_en', 'name_ar', 'is_current']);
        $yearId = (int) ($request->query('academic_year_id') ?: ($academicYears->first()?->id ?? 0));
        $gradeId = $request->query('grade_level_id');
        $systemId = $request->query('educational_system_id');
        $classId = $request->query('school_class_id');
        $search = trim((string) $request->query('search', ''));

        $baseQuery = StudentEnrollment::query()
            ->where('academic_year_id', $yearId)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->when($gradeId !== null && $gradeId !== '', static fn ($q) => $q->where('grade_level_id', (int) $gradeId))
            ->when($systemId !== null && $systemId !== '', static function ($q) use ($systemId): void {
                $q->whereHas('gradeLevel', static fn ($g) => $g->where('educational_system_id', (int) $systemId));
            });

        $enrollments = (clone $baseQuery)
            ->with([
                'student:id,student_number,first_name,last_name,father_full_name,first_name_en,last_name_en,first_name_ar,last_name_ar,gender',
                'gradeLevel:id,name_en,name_ar,code,educational_system_id',
                'schoolClass:id,name_en,name_ar,code,section_name,classroom_id',
                'schoolClass.classroom:id,name,building,floor,room_number',
                'branch:id,name_en,name_ar',
            ])
            ->when($classId === 'unassigned', static fn ($q) => $q->whereNull('school_class_id'))
            ->when($classId !== null && $classId !== '' && $classId !== 'unassigned', static fn ($q) => $q->where('school_class_id', (int) $classId))
            ->when($search !== '', static function ($q) use ($search): void {
                $q->whereHas('student', static function ($s) use ($search): void {
                    $s->where('student_number', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('father_full_name', 'like', "%{$search}%")
                        ->orWhere('first_name_en', 'like', "%{$search}%")
                        ->orWhere('first_name_ar', 'like', "%{$search}%");
                });
            })
            ->orderBy('school_class_id')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        // Only classes matching the selected grade (if filtered)
        $classes = SchoolClass::query()
            ->with(['gradeLevel:id,name_en,name_ar,code', 'classroom:id,name,building,floor,room_number', 'educationalSystem:id,name_en,name_ar'])
            ->withCount(['gradeLevel'])
            ->where('academic_year_id', $yearId)
            ->where('status', 'active')
            ->when($gradeId !== null && $gradeId !== '', static fn ($q) => $q->where('grade_level_id', (int) $gradeId))
            ->when($systemId !== null && $systemId !== '', static fn ($q) => $q->where('educational_system_id', (int) $systemId))
            ->orderBy('grade_level_id')
            ->orderBy('section_name')
            ->get()
            ->map(static function (SchoolClass $cls) use ($yearId): array {
                $enrolledCount = StudentEnrollment::query()
                    ->where('academic_year_id', $yearId)
                    ->where('school_class_id', $cls->id)
                    ->where('enrollment_status', EnrollmentStatus::Active->value)
                    ->count();

                return [
                    'id' => $cls->id,
                    'code' => $cls->code,
                    'name_en' => $cls->name_en,
                    'name_ar' => $cls->name_ar,
                    'section_name' => $cls->section_name,
                    'capacity' => $cls->capacity,
                    'enrolled_count' => $enrolledCount,
                    'grade_level_id' => $cls->grade_level_id,
                    'grade_level' => $cls->gradeLevel,
                    'classroom' => $cls->classroom,
                    'educational_system' => $cls->educationalSystem,
                ];
            });

        return Inertia::render('students/class-distribution', [
            'enrollments' => $enrollments,
            'classes' => $classes,
            'stats' => [
                'total_accepted' => (clone $baseQuery)->count(),
                'assigned' => (clone $baseQuery)->whereNotNull('school_class_id')->count(),
                'unassigned' => (clone $baseQuery)->whereNull('school_class_id')->count(),
                'classes_count' => $classes->count(),
            ],
            'academicYears' => $academicYears,
            'branches' => Branch::query()->where('status', 'active')->orderByDesc('is_default')->get(['id', 'name_en', 'name_ar']),
            'educationalSystems' => EducationalSystem::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'name_en', 'name_ar']),
            'grades' => GradeLevel::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'name_en', 'name_ar', 'code', 'educational_system_id']),
            'classrooms' => Classroom::query()->where('status', 'active')->orderBy('building')->orderBy('floor')->orderBy('room_number')->get(['id', 'name', 'code', 'building', 'floor', 'room_number', 'capacity', 'branch_id']),
            'filters' => [
                'academic_year_id' => (string) $yearId,
                'grade_level_id' => (string) ($gradeId ?? ''),
                'educational_system_id' => (string) ($systemId ?? ''),
                'school_class_id' => (string) ($classId ?? ''),
                'search' => $search,
            ],
        ]);
    }

    public function createClasses(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'educational_system_id' => ['nullable', 'integer', 'exists:educational_systems,id'],
            'sections' => ['required', 'array', 'min:1'],
            'sections.*.section_name' => ['required', 'string', 'max:40'],
            'sections.*.classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'sections.*.capacity' => ['required', 'integer', 'min:1', 'max:200'],
        ]);

        $grade = GradeLevel::query()->findOrFail((int) $validated['grade_level_id']);
        $branchId = $validated['branch_id'] ?? Branch::query()->where('status', 'active')->orderByDesc('is_default')->value('id');

        foreach ($validated['sections'] as $sec) {
            $sectionName = trim((string) $sec['section_name']);
            $code = strtoupper($grade->code.'-'.$sectionName);

            SchoolClass::query()->updateOrCreate(
                [
                    'academic_year_id' => (int) $validated['academic_year_id'],
                    'branch_id' => (int) $branchId,
                    'code' => $code,
                ],
                [
                    'grade_level_id' => $grade->id,
                    'educational_system_id' => $validated['educational_system_id'] ?? $grade->educational_system_id,
                    'classroom_id' => $sec['classroom_id'] ?? null,
                    'name_en' => "{$grade->name_en} - Class {$sectionName}",
                    'name_ar' => "{$grade->name_ar} — فصل {$sectionName}",
                    'section_name' => $sectionName,
                    'capacity' => (int) $sec['capacity'],
                    'status' => RecordStatus::Active,
                ],
            );
        }

        return back()->with('success', __('Classes created and linked to classrooms successfully.'));
    }

    public function assignStudents(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'enrollment_ids' => ['required', 'array', 'min:1'],
            'enrollment_ids.*' => ['integer', 'exists:student_enrollments,id'],
        ]);

        $schoolClass = SchoolClass::query()->findOrFail((int) $validated['school_class_id']);

        StudentEnrollment::query()
            ->whereIn('id', $validated['enrollment_ids'])
            ->where('grade_level_id', $schoolClass->grade_level_id)
            ->update(['school_class_id' => $schoolClass->id]);

        return back()->with('success', __('Selected students assigned to class successfully.'));
    }

    /**
     * Excel-compatible HTML/SpreadsheetML (.xls) export:
     * - mode=class_distribution: large class heading + Student Name & Student ID only
     * - mode=all_students: full roster for a specific grade or all students
     */
    public function exportExcel(Request $request): HttpResponse
    {
        $mode = (string) $request->query('mode', 'class_distribution');
        $yearId = (int) ($request->query('academic_year_id') ?: AcademicYear::query()->where('is_current', true)->value('id'));
        $gradeId = $request->query('grade_level_id');
        $classId = $request->query('school_class_id');

        $query = StudentEnrollment::query()
            ->with(['student', 'gradeLevel', 'schoolClass.classroom', 'branch'])
            ->where('academic_year_id', $yearId)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->when($gradeId !== null && $gradeId !== '', static fn ($q) => $q->where('grade_level_id', (int) $gradeId))
            ->when($classId !== null && $classId !== '' && $classId !== 'unassigned', static fn ($q) => $q->where('school_class_id', (int) $classId))
            ->orderBy('school_class_id')
            ->orderBy('id');

        $rows = $query->get();

        $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"><style>table{border-collapse:collapse;width:100%;}th,td{border:1px solid #cbd5e1;padding:8px;text-align:left;}th{background:#f1f5f9;font-weight:bold;}h1{font-size:22pt;margin:16px 0 8px 0;}</style></head><body>';

        if ($mode === 'class_distribution') {
            $grouped = $rows->groupBy(static fn (StudentEnrollment $e): string => $e->schoolClass?->name_en ?? 'Unassigned Students');
            foreach ($grouped as $className => $items) {
                $html .= '<h1>'.e($className).'</h1>';
                $html .= '<table><thead><tr><th>#</th><th>Student Name</th><th>Student ID</th></tr></thead><tbody>';
                foreach ($items->values() as $idx => $enr) {
                    $name = $enr->student?->fullName() ?? '—';
                    $num = $enr->student?->student_number ?? '—';
                    $html .= '<tr><td>'.($idx + 1).'</td><td>'.e($name).'</td><td>'.e($num).'</td></tr>';
                }
                $html .= '</tbody></table><br/>';
            }
            $filename = 'class-distribution-'.now()->format('Y-m-d').'.xls';
        } else {
            $html .= '<h1>Students Export</h1>';
            $html .= '<table><thead><tr><th>#</th><th>Student ID</th><th>Student Name</th><th>Grade</th><th>Class</th><th>Branch</th><th>Phone</th></tr></thead><tbody>';
            foreach ($rows->values() as $idx => $enr) {
                $html .= '<tr>'
                    .'<td>'.($idx + 1).'</td>'
                    .'<td>'.e($enr->student?->student_number ?? '—').'</td>'
                    .'<td>'.e($enr->student?->fullName() ?? '—').'</td>'
                    .'<td>'.e($enr->gradeLevel?->name_en ?? '—').'</td>'
                    .'<td>'.e($enr->schoolClass?->name_en ?? 'Unassigned').'</td>'
                    .'<td>'.e($enr->branch?->name_en ?? '—').'</td>'
                    .'<td>'.e($enr->student?->primary_phone ?? '—').'</td>'
                    .'</tr>';
            }
            $html .= '</tbody></table>';
            $filename = 'students-roster-'.now()->format('Y-m-d').'.xls';
        }

        $html .= '</body></html>';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
