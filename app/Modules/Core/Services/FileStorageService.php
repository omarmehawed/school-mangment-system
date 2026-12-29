<?php

declare(strict_types=1);

namespace App\Modules\Core\Services;

use App\Modules\Core\Enums\FileCategory;
use App\Modules\Core\Models\StoredFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * FS-1: Standardized file upload, validation, storage, and secure streaming service.
 *
 * - Disk selected strictly by config ('filesystems.uploads_disk': 'private' or 'r2').
 * - Server-generated UUID paths only: {category}/{yyyy}/{mm}/{uuid}.{ext}.
 * - Real MIME type sniffing (never trusts user-supplied filename/path).
 * - Atomic rollback: storage failure leaves zero DB rows; DB failure cleans up stored blob.
 */
final class FileStorageService
{
    private const MIME_TO_EXT = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'text/plain' => 'txt',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
    ];

    public function activeDisk(): string
    {
        $disk = (string) config('filesystems.uploads_disk', 'private');

        return in_array($disk, ['private', 'r2', 's3'], true) ? $disk : 'private';
    }

    public function store(
        UploadedFile $file,
        FileCategory $category,
        ?Model $owner = null,
        ?int $uploadedBy = null,
        ?int $branchId = null,
        ?string $diskOverride = null,
    ): StoredFile {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'file' => __('The uploaded file is invalid or corrupted.'),
            ]);
        }

        $size = (int) $file->getSize();
        if ($size <= 0 || $size > $category->maxBytes()) {
            $maxMb = (int) ceil($category->maxBytes() / (1024 * 1024));
            throw ValidationException::withMessages([
                'file' => __('File size must not exceed :max MB.', ['max' => $maxMb]),
            ]);
        }

        // Sniff actual MIME type from file contents (never trust client extension).
        $mime = strtolower((string) ($file->getMimeType() ?: 'application/octet-stream'));
        if (! in_array($mime, $category->allowedMimeTypes(), true)) {
            throw ValidationException::withMessages([
                'file' => __('File type [:mime] is not permitted for this upload.', ['mime' => $mime]),
            ]);
        }

        $disk = $diskOverride !== null && in_array($diskOverride, ['private', 'r2', 's3'], true)
            ? $diskOverride
            : $this->activeDisk();

        $uuid = (string) Str::uuid();
        $ext = self::MIME_TO_EXT[$mime] ?? 'bin';
        $path = sprintf('%s/%s/%s/%s.%s', $category->value, now()->format('Y'), now()->format('m'), $uuid, $ext);

        // Sanitize display filename only (never used for storage path).
        $rawOriginal = basename($file->getClientOriginalName());
        $safeOriginal = preg_replace('/[\x00-\x1F\x7F\/\\\\]+/', '_', $rawOriginal) ?: ($uuid.'.'.$ext);
        $safeOriginal = mb_substr($safeOriginal, 0, 250);

        $contents = file_get_contents($file->getRealPath());
        if ($contents === false) {
            throw new \RuntimeException('Unable to read uploaded file contents.');
        }

        $sha256 = hash('sha256', $contents);

        // Write blob first; if storage fails, nothing is inserted in DB.
        try {
            $written = Storage::disk($disk)->put($path, $contents, ['visibility' => 'private']);
        } catch (\Throwable $e) {
            Log::error('files.storage_write_failed', [
                'disk' => $disk,
                'category' => $category->value,
                'error' => $e->getMessage(),
            ]);
            throw new \RuntimeException('File storage write failed. Please try again.', 0, $e);
        }

        if ($written === false) {
            Log::error('files.storage_write_returned_false', [
                'disk' => $disk,
                'category' => $category->value,
                'path' => $path,
            ]);
            throw new \RuntimeException('File storage write failed. Please try again.');
        }

        try {
            return DB::transaction(static fn (): StoredFile => StoredFile::query()->create([
                'uuid' => $uuid,
                'disk' => $disk,
                'path' => $path,
                'category' => $category->value,
                'original_name' => $safeOriginal,
                'mime_type' => $mime,
                'size_bytes' => strlen($contents),
                'sha256' => $sha256,
                'owner_type' => $owner?->getMorphClass(),
                'owner_id' => $owner?->getKey(),
                'branch_id' => $branchId,
                'uploaded_by' => $uploadedBy,
            ]));
        } catch (\Throwable $e) {
            // Roll back the stored blob if DB persistence fails.
            try {
                Storage::disk($disk)->delete($path);
            } catch (\Throwable) {
                // Swallow cleanup error; orphan command will sweep if needed.
            }
            throw $e;
        }
    }

    public function stream(StoredFile $file, bool $inline = false): StreamedResponse
    {
        if (! Storage::disk($file->disk)->exists($file->path)) {
            abort(404, 'Requested file was not found in storage.');
        }

        $disposition = $inline ? 'inline' : 'attachment';
        $safeName = str_replace(['"', "\r", "\n"], '', $file->original_name);

        return Storage::disk($file->disk)->response($file->path, $safeName, [
            'Content-Type' => $file->mime_type,
            'Content-Disposition' => "{$disposition}; filename=\"{$safeName}\"",
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function temporaryUrl(StoredFile $file, int $ttlMinutes = 10): string
    {
        $driver = (string) config("filesystems.disks.{$file->disk}.driver", 'local');
        if ($driver === 's3') {
            return Storage::disk($file->disk)->temporaryUrl($file->path, now()->addMinutes($ttlMinutes));
        }

        return URL::temporarySignedRoute(
            'files.download',
            now()->addMinutes($ttlMinutes),
            ['storedFile' => $file->uuid]
        );
    }

    public function delete(StoredFile $file): void
    {
        if (Storage::disk($file->disk)->exists($file->path)) {
            Storage::disk($file->disk)->delete($file->path);
        }
        $file->delete();
    }
}
