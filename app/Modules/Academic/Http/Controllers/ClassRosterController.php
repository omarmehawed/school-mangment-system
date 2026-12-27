<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ClassRosterController extends Controller
{
    public function __construct(
        private readonly ChromiumPdfService $pdfService,
    ) {}

    public function show(Request $request, SchoolClass $schoolClass): Response
    {
        $perPage = max(1, min((int) $request->integer('per_page', 30), 100));
        $search = trim((string) $request->query('search', ''));

        $schoolClass->load([
            'academicYear:id,name_en,name_ar',
            'branch:id,name_en,name_ar',
            'gradeLevel:id,name_en,name_ar',
            'classroom:id,name,code,building,floor,room_number,capacity',
        ]);

        $enrolledQuery = StudentEnrollment::query()
            ->with([
                'student' => static fn ($q) => $q
                    ->select(['id', 'student_number', 'first_name', 'father_full_name', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'gender', 'photo_path', 'user_id'])
                    ->with(['guardians' => static fn ($gq) => $gq->select(['guardians.id', 'guardians.first_name_en', 'guardians.last_name_en', 'guardians.first_name_ar', 'guardians.last_name_ar', 'guardians.primary_phone'])]),
            ])
            ->where('school_class_id', $schoolClass->id)
            ->where('enrollment_status', EnrollmentStatus::Active->value);

        $occupiedCount = (clone $enrolledQuery)->count();

        if ($search !== '') {
            $enrolledQuery->whereHas('student', static function (Builder $sq) use ($search): void {
                $like = "%{$search}%";
                $sq->where('student_number', 'like', $like)
                    ->orWhere('first_name', 'like', $like)
                    ->orWhere('father_full_name', 'like', $like)
                    ->orWhere('first_name_en', 'like', $like)
                    ->orWhere('last_name_en', 'like', $like)
                    ->orWhere('first_name_ar', 'like', $like)
                    ->orWhere('last_name_ar', 'like', $like);
            });
        }

        $paginator = $enrolledQuery
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->through(static function (StudentEnrollment $enr): array {
            $s = $enr->student;
            $g = $s?->guardians?->first();
            $gender = is_object($s?->gender) ? $s->gender->value : (string) ($s?->gender ?? '');

            return [
                'enrollment_id' => $enr->id,
                'student_id' => $enr->student_id,
                'student_number' => $s?->student_number ?? '—',
                'name_en' => $s?->fullName('en') ?? '—',
                'name_ar' => $s?->fullName('ar') ?? '—',
                'avatar_url' => $s?->avatar_thumb_url ?? $s?->avatar_url,
                'gender' => $gender,
                'guardian_name_en' => $g?->fullName('en') ?? '—',
                'guardian_name_ar' => $g?->fullName('ar') ?? '—',
                'guardian_phone' => $g?->primary_phone ?? '—',
            ];
        });

        $unassigned = $this->unassignedEnrollmentsQuery($schoolClass)
            ->limit(200)
            ->get()
            ->map(static fn (StudentEnrollment $enr): array => [
                'enrollment_id' => $enr->id,
                'student_id' => $enr->student_id,
                'student_number' => $enr->student?->student_number ?? '—',
                'name_en' => $enr->student?->fullName('en') ?? '—',
                'name_ar' => $enr->student?->fullName('ar') ?? '—',
            ])
            ->values()
            ->all();

        $capacity = (int) ($schoolClass->capacity ?? $schoolClass->classroom?->capacity ?? 30);

        return Inertia::render('academic/class-show', [
            'schoolClass' => [
                'id' => $schoolClass->id,
                'name_en' => $schoolClass->name_en,
                'name_ar' => $schoolClass->name_ar,
                'code' => $schoolClass->code,
                'section_name' => $schoolClass->section_name,
                'capacity' => $capacity,
                'occupied_count' => $occupiedCount,
                'remaining_capacity' => max(0, $capacity - $occupiedCount),
                'academic_year_en' => $schoolClass->academicYear?->name_en ?? '—',
                'academic_year_ar' => $schoolClass->academicYear?->name_ar ?? '—',
                'branch_en' => $schoolClass->branch?->name_en ?? '—',
                'branch_ar' => $schoolClass->branch?->name_ar ?? '—',
                'grade_en' => $schoolClass->gradeLevel?->name_en ?? '—',
                'grade_ar' => $schoolClass->gradeLevel?->name_ar ?? '—',
                'classroom' => $schoolClass->classroom !== null ? [
                    'id' => $schoolClass->classroom->id,
                    'name' => $schoolClass->classroom->name,
                    'code' => $schoolClass->classroom->code,
                    'building' => $schoolClass->classroom->building,
                    'floor' => $schoolClass->classroom->floor,
                    'room_number' => $schoolClass->classroom->room_number ?? $schoolClass->classroom->code,
                ] : null,
            ],
            'students' => $paginator,
            'unassignedStudents' => $unassigned,
            'filters' => ['search' => $search],
        ]);
    }

    public function unassignedStudents(Request $request, SchoolClass $schoolClass): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $rows = $this->unassignedEnrollmentsQuery($schoolClass, $search)
            ->limit(200)
            ->get()
            ->map(static fn (StudentEnrollment $enr): array => [
                'enrollment_id' => $enr->id,
                'student_id' => $enr->student_id,
                'student_number' => $enr->student?->student_number ?? '—',
                'name_en' => $enr->student?->fullName('en') ?? '—',
                'name_ar' => $enr->student?->fullName('ar') ?? '—',
            ])
            ->values();

        return response()->json(['data' => $rows]);
    }

    public function assignStudents(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $validated = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ]);

        $studentIds = array_values(array_unique(array_map('intval', $validated['student_ids'])));
        $capacity = (int) ($schoolClass->capacity ?? 30);

        DB::transaction(static function () use ($schoolClass, $studentIds, $capacity): void {
            $currentCount = StudentEnrollment::query()
                ->where('school_class_id', $schoolClass->id)
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->count();

            $eligible = StudentEnrollment::query()
                ->whereIn('student_id', $studentIds)
                ->where('academic_year_id', $schoolClass->academic_year_id)
                ->where('grade_level_id', $schoolClass->grade_level_id)
                ->whereNull('school_class_id')
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->get();

            if ($currentCount + $eligible->count() > $capacity) {
                abort(422, __('Selected students exceed the remaining class capacity.'));
            }

            StudentEnrollment::query()
                ->whereIn('id', $eligible->pluck('id'))
                ->update(['school_class_id' => $schoolClass->id]);
        });

        return back()->with('success', __('Selected students assigned to class successfully.'));
    }

    public function removeStudent(SchoolClass $schoolClass, Student $student): RedirectResponse
    {
        StudentEnrollment::query()
            ->where('school_class_id', $schoolClass->id)
            ->where('student_id', $student->id)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->update(['school_class_id' => null]);

        return back()->with('success', __('Student removed from class roster.'));
    }

    public function export(SchoolClass $schoolClass, string $format): StreamedResponse|HttpResponse
    {
        if (! in_array($format, ['xlsx', 'pdf'], true)) {
            abort(404);
        }

        $schoolClass->load(['academicYear:id,name_en,name_ar', 'gradeLevel:id,name_en,name_ar', 'classroom:id,name,code,building,floor,room_number']);

        $enrollments = StudentEnrollment::query()
            ->with([
                'student' => static fn ($q) => $q
                    ->select(['id', 'student_number', 'first_name', 'father_full_name', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'gender'])
                    ->with(['guardians' => static fn ($gq) => $gq->select(['guardians.id', 'guardians.primary_phone'])]),
            ])
            ->where('school_class_id', $schoolClass->id)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->orderBy('id')
            ->get();

        $isAr = app()->getLocale() === 'ar';
        $headers = $isAr
            ? ['م', 'كود الطالب', 'اسم الطالب', 'النوع', 'هاتف ولي الأمر']
            : ['#', 'Student Code', 'Full Name', 'Gender', 'Guardian Phone'];

        $rows = [];
        foreach ($enrollments as $idx => $enr) {
            $s = $enr->student;
            $gender = is_object($s?->gender) ? $s->gender->value : (string) ($s?->gender ?? '');
            $rows[] = [
                $idx + 1,
                $s?->student_number ?? '',
                $isAr ? ($s?->fullName('ar') ?? '') : ($s?->fullName('en') ?? ''),
                $isAr ? ($gender === 'female' ? 'أنثى' : ($gender === 'male' ? 'ذكر' : '—')) : $gender,
                $s?->guardians?->first()?->primary_phone ?? '',
            ];
        }

        if ($format === 'xlsx') {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setRightToLeft($isAr);
            $sheet->fromArray([$headers], null, 'A1');
            $sheet->getStyle('A1:E1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $rNum = 2;
            foreach ($rows as $row) {
                $sheet->setCellValue("A{$rNum}", $row[0]);
                $sheet->setCellValueExplicit("B{$rNum}", (string) $row[1], DataType::TYPE_STRING);
                $sheet->setCellValue("C{$rNum}", $row[2]);
                $sheet->setCellValue("D{$rNum}", $row[3]);
                $sheet->setCellValueExplicit("E{$rNum}", (string) $row[4], DataType::TYPE_STRING);
                $rNum++;
            }
            foreach (['A', 'B', 'C', 'D', 'E'] as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            return response()->streamDownload(static function () use ($spreadsheet): void {
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
            }, "class-roster-{$schoolClass->code}.xlsx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }

        return $this->pdfService->downloadView(
            'pdf.academic.class-roster',
            [
                'locale' => $isAr ? 'ar' : 'en',
                'dir' => $isAr ? 'rtl' : 'ltr',
                'title' => ($isAr ? 'كشف طلاب الفصل — ' : 'Class Student Roster — ').($isAr ? $schoolClass->name_ar : $schoolClass->name_en),
                'schoolClass' => $schoolClass,
                'headers' => $headers,
                'rows' => $rows,
            ],
            "class-roster-{$schoolClass->code}.pdf",
            true,
        );
    }

    /**
     * Strictly students in the SAME grade_level_id and academic_year_id who are NOT assigned to ANY class.
     *
     * @return Builder<StudentEnrollment>
     */
    private function unassignedEnrollmentsQuery(SchoolClass $schoolClass, string $search = ''): Builder
    {
        return StudentEnrollment::query()
            ->with('student:id,student_number,first_name,father_full_name,first_name_en,last_name_en,first_name_ar,last_name_ar')
            ->where('academic_year_id', $schoolClass->academic_year_id)
            ->where('grade_level_id', $schoolClass->grade_level_id)
            ->whereNull('school_class_id')
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->when($search !== '', static function (Builder $q) use ($search): void {
                $q->whereHas('student', static function (Builder $sq) use ($search): void {
                    $like = "%{$search}%";
                    $sq->where('student_number', 'like', $like)
                        ->orWhere('first_name', 'like', $like)
                        ->orWhere('father_full_name', 'like', $like)
                        ->orWhere('first_name_en', 'like', $like)
                        ->orWhere('first_name_ar', 'like', $like);
                });
            })
            ->orderBy('id');
    }
}
