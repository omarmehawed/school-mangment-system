<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Services\ReferenceDataCacheService;
use App\Modules\Finance\Support\FinanceBranchScope;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Students\Services\MinistryReportService;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class MinistryReportController extends Controller
{
    public function __construct(
        private readonly MinistryReportService $reportService,
        private readonly ChromiumPdfService $pdfService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, $request->filled('branch_id') ? $request->integer('branch_id') : null);

        $years = AcademicYear::query()->orderByDesc('is_current')->orderByDesc('id')->get(['id', 'name_en', 'name_ar', 'start_date', 'is_current']);
        $activeYear = $request->filled('academic_year_id')
            ? $years->firstWhere('id', $request->integer('academic_year_id'))
            : ($years->firstWhere('is_current', true) ?? $years->first());

        $stageId = $request->filled('stage_id') ? $request->integer('stage_id') : null;
        $gradeId = $request->filled('grade_level_id') ? $request->integer('grade_level_id') : null;
        $activeTab = in_array($request->query('report'), ['registry', 'density', 'movements', 'roster_12d'], true)
            ? (string) $request->query('report')
            : 'registry';

        $readiness = $this->reportService->dataReadinessCheck($activeYear?->id, $branchIds, $stageId, $gradeId);
        $registry = $this->reportService->studentRegistry($activeYear, $branchIds, $stageId, $gradeId);
        $density = $this->reportService->enrollmentDensity($activeYear?->id, $branchIds, $stageId, $gradeId);
        $movements = $this->reportService->studentMovements($activeYear?->id, $branchIds);
        $roster12d = $this->reportService->exam12DRoster($activeYear?->id, $branchIds, $gradeId);

        $refCache = app(ReferenceDataCacheService::class);

        return Inertia::render('reports/ministry', [
            'activeReport' => $activeTab,
            'readiness' => $readiness,
            'reports' => [
                'registry' => array_slice($registry, 0, 100),
                'registry_total' => count($registry),
                'density' => $density,
                'movements' => $movements,
                'roster_12d' => $roster12d,
            ],
            'filters' => [
                'academic_year_id' => $activeYear ? (string) $activeYear->id : '',
                'branch_id' => $request->filled('branch_id') ? (string) $request->integer('branch_id') : '',
                'stage_id' => $stageId ? (string) $stageId : '',
                'grade_level_id' => $gradeId ? (string) $gradeId : '',
            ],
            'lookups' => [
                'academic_years' => $years,
                'branches' => $refCache->activeBranches(),
                'stages' => EducationalStage::query()->orderBy('id')->get(['id', 'name_en', 'name_ar']),
                'grade_levels' => $refCache->gradeLevels(),
            ],
        ]);
    }

    public function export(Request $request, string $reportKey, string $format): StreamedResponse|HttpResponse
    {
        if (! in_array($reportKey, ['registry', 'density', 'movements', 'roster_12d'], true)) {
            abort(404);
        }
        if (! in_array($format, ['xlsx', 'csv', 'pdf'], true)) {
            abort(404);
        }

        /** @var User $user */
        $user = $request->user();
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, $request->filled('branch_id') ? $request->integer('branch_id') : null);
        $year = $request->filled('academic_year_id')
            ? AcademicYear::query()->find($request->integer('academic_year_id'))
            : AcademicYear::query()->orderByDesc('is_current')->orderByDesc('id')->first();
        $stageId = $request->filled('stage_id') ? $request->integer('stage_id') : null;
        $gradeId = $request->filled('grade_level_id') ? $request->integer('grade_level_id') : null;

        $isAr = app()->getLocale() === 'ar';
        [$titleAr, $titleEn, $headers, $rows, $stringCols] = $this->buildReportMatrix($reportKey, $year, $branchIds, $stageId, $gradeId, $isAr);

        if ($format === 'xlsx') {
            $spreadsheet = $this->reportService->buildSpreadsheet($headers, $rows, $stringCols, $isAr);
            $filename = "ministry-{$reportKey}-".now()->format('Ymd').'.xlsx';

            return response()->streamDownload(static function () use ($spreadsheet): void {
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
            }, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }

        if ($format === 'csv') {
            $filename = "ministry-{$reportKey}-".now()->format('Ymd').'.csv';

            return response()->streamDownload(static function () use ($headers, $rows): void {
                $out = fopen('php://output', 'wb');
                if ($out === false) {
                    return;
                }
                // UTF-8 BOM for Arabic Excel compatibility
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, $headers);
                foreach ($rows as $row) {
                    fputcsv($out, $row);
                }
                fclose($out);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        // Official Printable PDF
        return $this->pdfService->downloadView(
            'pdf.reports.ministry-report',
            [
                'locale' => $isAr ? 'ar' : 'en',
                'dir' => $isAr ? 'rtl' : 'ltr',
                'title' => $isAr ? $titleAr : $titleEn,
                'academicYearName' => $year ? ($isAr ? $year->name_ar : $year->name_en) : '—',
                'headers' => $headers,
                'rows' => $rows,
            ],
            "ministry-{$reportKey}-".now()->format('Ymd').'.pdf',
            true,
        );
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array{0: string, 1: string, 2: list<string>, 3: list<list<string|int|float>>, 4: list<int>}
     */
    private function buildReportMatrix(
        string $reportKey,
        ?AcademicYear $year,
        ?array $branchIds,
        ?int $stageId,
        ?int $gradeId,
        bool $isAr,
    ): array {
        if ($reportKey === 'registry') {
            $data = $this->reportService->studentRegistry($year, $branchIds, $stageId, $gradeId);
            $headers = $isAr
                ? ['م', 'كود الطالب', 'الرقم القومي', 'الاسم الرباعي', 'النوع', 'تاريخ الميلاد', 'السن في 1 أكتوبر', 'الحالة', 'الصف', 'الفصل', 'ولي الأمر', 'هاتف ولي الأمر']
                : ['#', 'Student Code', 'National ID', 'Full Name', 'Gender', 'DOB', 'Age on Oct 1', 'Status', 'Grade', 'Class', 'Guardian', 'Guardian Phone'];

            $rows = array_map(static fn (array $r): array => [
                $r['serial'],
                $r['student_number'],
                $r['national_id'],
                $isAr ? $r['name_ar'] : $r['name_en'],
                $isAr ? $r['gender_ar'] : $r['gender'],
                $r['date_of_birth'],
                $isAr ? $r['age_oct1_ar'] : $r['age_oct1_en'],
                $r['enrollment_status'],
                $isAr ? $r['grade_ar'] : $r['grade_en'],
                $r['class_name'],
                $isAr ? $r['guardian_name_ar'] : $r['guardian_name_en'],
                $r['guardian_phone'],
            ], $data);

            return ['سجل قيد الطلاب الشامل', 'Comprehensive Student Registry', $headers, $rows, [3, 12]];
        }

        if ($reportKey === 'density') {
            $data = $this->reportService->enrollmentDensity($year?->id, $branchIds, $stageId, $gradeId);
            $headers = $isAr
                ? ['المرحلة', 'الصف الدراسي', 'عدد الفصول', 'بنين', 'بنات', 'الإجمالي', 'متوسط الكثافة']
                : ['Stage', 'Grade Level', 'Classes', 'Male', 'Female', 'Total', 'Avg Density'];

            $rows = array_map(static fn (array $r): array => [
                $isAr ? $r['stage_ar'] : $r['stage_en'],
                $isAr ? $r['grade_ar'] : $r['grade_en'],
                $r['classes_count'],
                $r['male_count'],
                $r['female_count'],
                $r['total_students'],
                $r['avg_density'],
            ], $data['rows']);

            $g = $data['grand_total'];
            $rows[] = [$isAr ? 'الإجمالي العام' : 'Grand Total', '', $g['classes_count'], $g['male_count'], $g['female_count'], $g['total_students'], $g['avg_density']];

            return ['الإحصاء العددي للمدرسة والكثافات', 'School Enrollment & Class Density Statistics', $headers, $rows, []];
        }

        if ($reportKey === 'movements') {
            $data = $this->reportService->studentMovements($year?->id, $branchIds);
            $headers = $isAr
                ? ['كود الطالب', 'اسم الطالب', 'الصف', 'نوع الحركة', 'التاريخ', 'السبب']
                : ['Student Code', 'Student Name', 'Grade', 'Movement Type', 'Effective Date', 'Reason'];

            $rows = array_map(static fn (array $r): array => [
                $r['student_number'],
                $isAr ? $r['name_ar'] : $r['name_en'],
                $isAr ? $r['grade_ar'] : $r['grade_en'],
                $r['movement_type'],
                $r['effective_date'],
                $r['reason'],
            ], $data);

            return ['كشف حركة الطلاب', 'Student Movement Register', $headers, $rows, []];
        }

        $data = $this->reportService->exam12DRoster($year?->id, $branchIds, $gradeId);
        $headers = $isAr
            ? ['م', 'اسم الطالب', 'الرقم القومي', 'الصف', 'رقم الجلوس', 'اللجنة']
            : ['#', 'Student Name', 'National ID', 'Grade', 'Seat Number', 'Committee'];

        $rows = array_map(static fn (array $r): array => [
            $r['serial'],
            $isAr ? $r['name_ar'] : $r['name_en'],
            $r['national_id'],
            $isAr ? $r['grade_ar'] : $r['grade_en'],
            $r['seat_number'],
            $r['committee'],
        ], $data);

        return ['كشف 12 د — أرقام الجلوس واللجان', 'Official 12-D Exam Seating Roster', $headers, $rows, [3]];
    }
}
