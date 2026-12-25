<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentGuardian;
use App\Modules\Students\Models\StudentImportBatch;
use App\Modules\Students\Services\StudentNumberService;
use App\Support\Exports\XlsxExporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class StudentImportExportController extends Controller
{
    public function __construct(
        private readonly StudentNumberService $numbers,
    ) {}

    public function index(): Response
    {
        return Inertia::render('students/import', [
            'batches' => StudentImportBatch::query()
                ->with('uploader:id,name,username')
                ->orderByDesc('id')
                ->limit(15)
                ->get(),
        ]);
    }

    public function template(): StreamedResponse
    {
        $headers = [
            'first_name_en',
            'last_name_en',
            'first_name_ar',
            'last_name_ar',
            'date_of_birth',
            'gender',
            'nationality',
            'guardian_name_en',
            'guardian_name_ar',
            'guardian_phone',
            'relationship',
        ];

        return response()->streamDownload(static function () use ($headers): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }
            // UTF-8 BOM for Excel Arabic compatibility
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            fclose($out);
        }, 'students_import_template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $file = $request->file('file');
        if ($file === null) {
            return response()->json(['rows' => [], 'valid_count' => 0, 'duplicate_count' => 0, 'error_count' => 0]);
        }

        $handle = fopen($file->getRealPath(), 'rb');
        if ($handle === false) {
            return response()->json(['rows' => [], 'valid_count' => 0, 'duplicate_count' => 0, 'error_count' => 0]);
        }

        $rawHeaders = fgetcsv($handle);
        if (! is_array($rawHeaders)) {
            fclose($handle);

            return response()->json(['rows' => [], 'valid_count' => 0, 'duplicate_count' => 0, 'error_count' => 0]);
        }

        $headers = array_map(static fn (mixed $h): string => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h)), $rawHeaders);

        $rows = [];
        $validCount = 0;
        $duplicateCount = 0;
        $errorCount = 0;
        $lineNum = 1;

        while (($line = fgetcsv($handle)) !== false) {
            $lineNum++;
            $assoc = [];
            foreach ($headers as $idx => $key) {
                $assoc[$key] = trim((string) ($line[$idx] ?? ''));
            }

            $errors = [];
            if (($assoc['first_name_en'] ?? '') === '' && ($assoc['first_name_ar'] ?? '') === '') {
                $errors[] = __('Either English or Arabic first name is required.');
            }
            if (($assoc['date_of_birth'] ?? '') !== '' && strtotime($assoc['date_of_birth']) === false) {
                $errors[] = __('Invalid date_of_birth format (use YYYY-MM-DD).');
            }

            $duplicates = $this->numbers->findPotentialDuplicates([
                'first_name_en' => $assoc['first_name_en'] ?? null,
                'last_name_en' => $assoc['last_name_en'] ?? null,
                'first_name_ar' => $assoc['first_name_ar'] ?? null,
                'last_name_ar' => $assoc['last_name_ar'] ?? null,
                'date_of_birth' => $assoc['date_of_birth'] ?? null,
            ]);

            $isDuplicate = $duplicates->isNotEmpty();
            if ($errors !== []) {
                $errorCount++;
            } elseif ($isDuplicate) {
                $duplicateCount++;
            } else {
                $validCount++;
            }

            $rows[] = [
                'row_number' => $lineNum,
                'data' => $assoc,
                'is_duplicate' => $isDuplicate,
                'errors' => $errors,
            ];
        }

        fclose($handle);

        return response()->json([
            'filename' => $file->getClientOriginalName(),
            'rows' => $rows,
            'valid_count' => $validCount,
            'duplicate_count' => $duplicateCount,
            'error_count' => $errorCount,
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'filename' => ['required', 'string', 'max:255'],
            'skip_duplicates' => ['boolean'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.data' => ['required', 'array'],
        ]);

        $skipDuplicates = (bool) ($validated['skip_duplicates'] ?? true);
        $imported = 0;
        $skipped = 0;
        $failed = 0;

        DB::transaction(function () use ($validated, $skipDuplicates, $actor, &$imported, &$skipped, &$failed): void {
            foreach ($validated['rows'] as $row) {
                $d = $row['data'];
                $firstEn = trim((string) ($d['first_name_en'] ?? ''));
                $firstAr = trim((string) ($d['first_name_ar'] ?? ''));

                if ($firstEn === '' && $firstAr === '') {
                    $failed++;

                    continue;
                }

                $dups = $this->numbers->findPotentialDuplicates([
                    'first_name_en' => $firstEn,
                    'last_name_en' => trim((string) ($d['last_name_en'] ?? '')),
                    'first_name_ar' => $firstAr,
                    'last_name_ar' => trim((string) ($d['last_name_ar'] ?? '')),
                    'date_of_birth' => trim((string) ($d['date_of_birth'] ?? '')),
                ]);

                if ($skipDuplicates && $dups->isNotEmpty()) {
                    $skipped++;

                    continue;
                }

                $student = Student::query()->create([
                    'first_name_en' => $firstEn !== '' ? $firstEn : null,
                    'last_name_en' => trim((string) ($d['last_name_en'] ?? '')) ?: null,
                    'first_name_ar' => $firstAr !== '' ? $firstAr : null,
                    'last_name_ar' => trim((string) ($d['last_name_ar'] ?? '')) ?: null,
                    'date_of_birth' => trim((string) ($d['date_of_birth'] ?? '')) ?: null,
                    'gender' => in_array(strtolower((string) ($d['gender'] ?? '')), ['male', 'female'], true)
                        ? strtolower((string) $d['gender'])
                        : null,
                    'nationality' => trim((string) ($d['nationality'] ?? '')) ?: null,
                    'status' => StudentStatus::Prospective,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);

                $gPhone = trim((string) ($d['guardian_phone'] ?? ''));
                if ($gPhone !== '') {
                    $guardian = Guardian::query()->firstOrCreate(
                        ['primary_phone' => $gPhone],
                        [
                            'first_name_en' => trim((string) ($d['guardian_name_en'] ?? '')) ?: null,
                            'first_name_ar' => trim((string) ($d['guardian_name_ar'] ?? '')) ?: null,
                        ],
                    );

                    StudentGuardian::query()->create([
                        'student_id' => $student->id,
                        'guardian_id' => $guardian->id,
                        'relationship_type' => trim((string) ($d['relationship'] ?? '')) ?: 'guardian',
                        'is_primary_contact' => true,
                        'effective_from' => now()->toDateString(),
                    ]);
                }

                $imported++;
            }

            StudentImportBatch::query()->create([
                'uploaded_by' => $actor->id,
                'original_filename' => $validated['filename'],
                'total_rows' => count($validated['rows']),
                'imported_rows' => $imported,
                'skipped_rows' => $skipped,
                'failed_rows' => $failed,
                'status' => 'completed',
                'report_json' => [
                    'imported' => $imported,
                    'skipped' => $skipped,
                    'failed' => $failed,
                ],
            ]);
        });

        return back()->with('success', __('Import completed: :imported imported, :skipped skipped, :failed failed.', [
            'imported' => $imported,
            'skipped' => $skipped,
            'failed' => $failed,
        ]));
    }

    public function export(Request $request): StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $status = $request->query('status');

        $students = Student::query()
            ->visibleTo($actor)
            ->when($status !== null && $status !== '', static fn ($q) => $q->where('status', (string) $status))
            ->orderBy('id')
            ->get(['student_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'date_of_birth', 'gender', 'status']);

        return response()->streamDownload(static function () use ($students): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['student_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'date_of_birth', 'gender', 'status']);
            foreach ($students as $s) {
                fputcsv($out, [
                    XlsxExporter::neutralizeFormula($s->student_number ?? ''),
                    XlsxExporter::neutralizeFormula($s->first_name_en ?? ''),
                    XlsxExporter::neutralizeFormula($s->last_name_en ?? ''),
                    XlsxExporter::neutralizeFormula($s->first_name_ar ?? ''),
                    XlsxExporter::neutralizeFormula($s->last_name_ar ?? ''),
                    $s->date_of_birth !== null ? $s->date_of_birth->toDateString() : '',
                    $s->gender ?? '',
                    $s->status->value,
                ]);
            }
            fclose($out);
        }, 'students_export_'.now()->format('Ymd_His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
