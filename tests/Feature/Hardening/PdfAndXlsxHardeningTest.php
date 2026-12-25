<?php

declare(strict_types=1);

use App\Jobs\GenerateBatchClassCardsPdfJob;
use App\Models\BatchPdfJob;
use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Auth\Models\Role;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolBranding;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Support\Exports\XlsxExporter;
use App\Support\Pdf\ChromiumPdfService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

test('chromium pdf engine generates genuine non-empty branded PDFs in English (LTR) and Arabic (RTL)', function (): void {
    $school = SchoolProfile::query()->create([
        'name_en' => 'Al-Noor International Academy',
        'name_ar' => 'أكاديمية النور الدولية',
        'code' => 'ALNOOR-PDF',
    ]);
    SchoolBranding::query()->create([
        'school_profile_id' => $school->id,
        'primary_color' => '#0f4c81',
    ]);

    $pdfService = app(ChromiumPdfService::class);

    // English (LTR) PDF
    app()->setLocale('en');
    $enPdf = $pdfService->renderViewToPdf('reports.attendance-pdf', [
        'title' => 'Daily Attendance Report',
        'date' => '2026-12-23',
        'headers' => ['Class', 'Present', 'Absent'],
        'rows' => [['Grade 4A', 28, 2]],
    ]);
    expect(strlen($enPdf))->toBeGreaterThan(2000)
        ->and(str_starts_with($enPdf, '%PDF-'))->toBeTrue();

    // Arabic (RTL) PDF
    app()->setLocale('ar');
    $arPdf = $pdfService->renderViewToPdf('reports.attendance-pdf', [
        'title' => 'تقرير الحضور اليومي',
        'date' => '2026-12-23',
        'headers' => ['الفصل', 'الحضور', 'الغياب'],
        'rows' => [['الصف الرابع أ', 28, 2]],
    ]);
    expect(strlen($arPdf))->toBeGreaterThan(2000)
        ->and(str_starts_with($arPdf, '%PDF-'))->toBeTrue();

    // If pdftotext is installed on the host, also verify extracted text contains expected EN and AR tokens
    $check = new Process(['which', 'pdftotext']);
    $check->run();
    if ($check->isSuccessful()) {
        $tmpEn = tempnam(sys_get_temp_dir(), 'pdf_en_').'.pdf';
        $tmpAr = tempnam(sys_get_temp_dir(), 'pdf_ar_').'.pdf';
        file_put_contents($tmpEn, $enPdf);
        file_put_contents($tmpAr, $arPdf);
        try {
            $pEn = new Process(['pdftotext', $tmpEn, '-']);
            $pEn->run();
            expect($pEn->getOutput())->toContain('Daily Attendance Report')->toContain('Grade 4A');

            $pAr = new Process(['pdftotext', $tmpAr, '-']);
            $pAr->run();
            expect($pAr->getOutput())->toContain('2026-12-23');
        } finally {
            @unlink($tmpEn);
            @unlink($tmpAr);
        }
    }
});

test('attendance PDF HTTP endpoint returns application/pdf binary', function (): void {
    (new RolesAndPermissionsSeeder)->run();
    SchoolProfile::query()->create(['name_en' => 'PDF School', 'name_ar' => 'مدرسة PDF', 'code' => 'PDFS']);
    $admin = User::factory()->create();
    $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $response = $this->actingAs($admin)->get('/attendance/reports/pdf?report_type=daily&date=2026-12-23');
    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    expect(str_starts_with((string) $response->getContent(), '%PDF-'))->toBeTrue();
});

test('xlsx exporter stores formula-looking text and phone numbers as literal inlineStr without visible apostrophe prefix, preserves Arabic UTF-8, and streams large datasets', function (): void {
    $generator = (static function (): Generator {
        yield ['+201001234567', '=CMD|\' /C calc\'!A0', '-2+3', '@SUM(A1:A2)', 'أحمد محمد علي', 95];
        for ($i = 2; $i <= 5000; $i++) {
            yield ["STU-{$i}", "طالب رقم {$i}", 'Class 4A', 'Present', 'ممتاز', $i];
        }
    })();

    $path = XlsxExporter::writeToTempFile(
        'تقرير الحضور',
        ['Phone', 'FormulaText', 'MinusText', 'AtText', 'الاسم', 'Score'],
        $generator,
    );

    try {
        expect(is_file($path))->toBeTrue()
            ->and(filesize($path))->toBeGreaterThan(20000);

        $zip = new ZipArchive;
        expect($zip->open($path))->toBeTrue();
        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        // Phone numbers and formula-looking strings are stored as OOXML inlineStr with NO leading apostrophe
        expect($sheetXml)
            ->toContain('t="inlineStr"><is><t>+201001234567</t></is></c>')
            ->toContain('t="inlineStr"><is><t>=CMD|&apos; /C calc&apos;!A0</t></is></c>')
            ->toContain('t="inlineStr"><is><t>-2+3</t></is></c>')
            ->toContain('t="inlineStr"><is><t>@SUM(A1:A2)</t></is></c>')
            ->not->toContain('&apos;+201001234567')
            ->not->toContain('&apos;=CMD|')
            ->toContain('أحمد محمد علي')
            ->toContain('STU-5000')
            ->toContain('طالب رقم 5000');

        // CSV helper still neutralizes formula prefixes for plain CSV exports
        expect(XlsxExporter::neutralizeFormula('=SUM(A1)'))->toBe("'=SUM(A1)")
            ->and(XlsxExporter::neutralizeFormula('+201001234567'))->toBe("'+201001234567")
            ->and(XlsxExporter::neutralizeFormula('-5'))->toBe("'-5")
            ->and(XlsxExporter::neutralizeFormula('@foo'))->toBe("'@foo")
            ->and(XlsxExporter::neutralizeFormula('normal'))->toBe('normal');
    } finally {
        @unlink($path);
    }
});

test('queued batch class cards PDF job generates private PDF and enforces owner/admin download access', function (): void {
    (new RolesAndPermissionsSeeder)->run();
    Storage::fake('local');

    $school = SchoolProfile::query()->create(['name_en' => 'Batch School', 'name_ar' => 'مدرسة الدفعات', 'code' => 'BATCH']);
    $branch = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'BM1', 'status' => 'active', 'is_default' => true]);
    $year = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '2026-2027', 'code' => 'BAY26', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true]);
    $stage = EducationalStage::query()->create(['name_en' => 'Primary', 'name_ar' => 'ابتدائي', 'code' => 'BP1', 'display_order' => 1, 'status' => 'active']);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'Grade 4', 'name_ar' => 'الصف الرابع', 'code' => 'BG4', 'display_order' => 1, 'status' => 'active']);
    $class = SchoolClass::query()->create(['branch_id' => $branch->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'name_en' => '4A', 'name_ar' => '4أ', 'section_name' => 'A', 'code' => 'B4A', 'capacity' => 30, 'status' => 'active']);

    $student = Student::query()->create(['student_number' => 'STU-B1', 'first_name' => 'Ziad', 'father_full_name' => 'Tarek', 'gender' => 'male', 'status' => 'active']);
    StudentEnrollment::query()->create(['enrollment_number' => 'ENR-B1', 'student_id' => $student->id, 'academic_year_id' => $year->id, 'branch_id' => $branch->id, 'grade_level_id' => $grade->id, 'school_class_id' => $class->id, 'start_date' => '2026-09-01', 'enrollment_date' => '2026-09-01', 'enrollment_status' => 'active']);

    $owner = User::factory()->create();
    $owner->givePermissionTo('student_cards.print');
    $other = User::factory()->create();
    $other->givePermissionTo('student_cards.print');

    $batchJob = BatchPdfJob::query()->create([
        'user_id' => $owner->id,
        'job_type' => 'class_cards',
        'status' => 'pending',
        'title' => 'Class Cards: 4A',
        'target_id' => $class->id,
        'locale' => 'en',
    ]);

    (new GenerateBatchClassCardsPdfJob($batchJob->id))->handle(app(ChromiumPdfService::class));

    $batchJob->refresh();
    expect($batchJob->status)->toBe('completed')
        ->and($batchJob->disk_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists((string) $batchJob->disk_path))->toBeTrue();

    // Another user with student_cards.print cannot download someone else's batch job
    $this->actingAs($other)->get("/students/cards/batch-jobs/{$batchJob->id}/download")->assertForbidden();

    // Owner can download cleanly
    $this->actingAs($owner)->get("/students/cards/batch-jobs/{$batchJob->id}/download")->assertOk();
});
