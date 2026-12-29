<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Core\Enums\FileCategory;
use App\Modules\Core\Models\StoredFile;
use App\Modules\Finance\Models\SchoolExpensePayment;
use App\Modules\Students\Models\AdmissionApplicationDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * FS-4: Idempotently registers existing legacy file paths into stored_files without moving bytes.
 */
final class BackfillStoredFilesCommand extends Command
{
    protected $signature = 'files:backfill-stored-files';

    protected $description = 'Register legacy file references into stored_files metadata table without moving bytes.';

    public function handle(): int
    {
        $registered = 0;

        // 1. Admission application documents
        DB::table('admission_application_documents')
            ->whereNotNull('storage_path')
            ->orderBy('id')
            ->chunkById(200, static function ($rows) use (&$registered): void {
                foreach ($rows as $row) {
                    $disk = (string) ($row->storage_disk ?: 'private');
                    $path = (string) $row->storage_path;
                    if ($path === '' || StoredFile::query()->where('disk', $disk)->where('path', $path)->exists()) {
                        continue;
                    }
                    StoredFile::query()->create([
                        'uuid' => (string) Str::uuid(),
                        'disk' => $disk,
                        'path' => $path,
                        'category' => FileCategory::AdmissionDocument->value,
                        'original_name' => (string) ($row->original_filename ?: basename($path)),
                        'mime_type' => (string) ($row->mime_type ?: 'application/octet-stream'),
                        'size_bytes' => (int) ($row->file_size_bytes ?? 0),
                        'owner_type' => AdmissionApplicationDocument::class,
                        'owner_id' => (int) $row->id,
                    ]);
                    $registered++;
                }
            });

        // 2. School expense receipts
        DB::table('school_expense_payments')
            ->whereNotNull('receipt_path')
            ->orderBy('id')
            ->chunkById(200, static function ($rows) use (&$registered): void {
                foreach ($rows as $row) {
                    $path = (string) $row->receipt_path;
                    if ($path === '' || StoredFile::query()->where('disk', 'local')->where('path', $path)->exists()) {
                        continue;
                    }
                    StoredFile::query()->create([
                        'uuid' => (string) Str::uuid(),
                        'disk' => 'local',
                        'path' => $path,
                        'category' => FileCategory::ExpenseReceipt->value,
                        'original_name' => basename($path),
                        'mime_type' => 'image/webp',
                        'size_bytes' => 0,
                        'owner_type' => SchoolExpensePayment::class,
                        'owner_id' => (int) $row->id,
                        'branch_id' => $row->branch_id !== null ? (int) $row->branch_id : null,
                    ]);
                    $registered++;
                }
            });

        $this->info("Registered {$registered} legacy file(s) into stored_files.");

        return self::SUCCESS;
    }
}
