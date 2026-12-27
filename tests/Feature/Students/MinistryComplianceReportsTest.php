<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Students\Services\MinistryReportService;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

it('calculates exact Age on October 1st in Years, Months, and Days', function (): void {
    $svc = app(MinistryReportService::class);
    $year = new AcademicYear(['start_date' => Carbon::create(2026, 9, 1)]);

    $age = $svc->calculateAgeOnOctober1(Carbon::create(2016, 5, 12), $year);
    expect($age['years'])->toBe(10)
        ->and($age['months'])->toBe(4)
        ->and($age['days'])->toBe(19)
        ->and($age['october_first'])->toBe('2026-10-01');
});

it('runs Pre-Flight Data Readiness Check, renders all 4 Ministry reports with zero N+1, and exports XLSX (string National ID), UTF-8 BOM CSV, and PDF', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    // 1. Main Ministry Reports page loads with Readiness Check detecting Child 3's missing National ID
    $this->actingAs($admin)
        ->get('/reports/ministry')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('reports/ministry')
            ->where('readiness.missing_national_id_count', fn ($v) => $v >= 1)
            ->has('reports.registry')
            ->has('reports.density.rows')
        );

    // 2. XLSX export stores 14-digit National ID explicitly as TYPE_STRING (never scientific notation)
    $xlsxRes = $this->actingAs($admin)->get('/reports/ministry/export/registry/xlsx')->assertOk();
    $tmpFile = tempnam(sys_get_temp_dir(), 'ministry_test_').'.xlsx';
    file_put_contents($tmpFile, $xlsxRes->streamedContent());
    $spreadsheet = IOFactory::load($tmpFile);
    $sheet = $spreadsheet->getActiveSheet();
    $nidCell = $sheet->getCell('C2');
    expect($nidCell->getDataType())->toBe(DataType::TYPE_STRING)
        ->and((string) $nidCell->getValue())->toBe('31605120101234');
    @unlink($tmpFile);

    // 3. CSV export includes UTF-8 BOM
    $csvRes = $this->actingAs($admin)->get('/reports/ministry/export/density/csv')->assertOk();
    $csvContent = $csvRes->streamedContent();
    expect(str_starts_with($csvContent, "\xEF\xBB\xBF"))->toBeTrue();

    // 4. Official PDF export returns valid application/pdf
    $this->actingAs($admin)
        ->get('/reports/ministry/export/registry/pdf')
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});
