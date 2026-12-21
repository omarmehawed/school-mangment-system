<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Students\Enums\StudentDocumentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentDocument;
use App\Modules\Students\Models\StudentDocumentType;
use App\Shared\Support\StoragePaths;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class StudentDocumentController extends Controller
{
    public function store(Request $request, Student $student): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $student);

        $validated = $request->validate([
            'document_type_id' => ['required', 'integer', 'exists:student_document_types,id'],
            'admission_application_id' => ['nullable', 'integer', 'exists:admission_applications,id'],
            'title' => ['required', 'string', 'max:191'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'issue_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var StudentDocumentType $docType */
        $docType = StudentDocumentType::query()->findOrFail((int) $validated['document_type_id']);
        if ($docType->requires_expiry_date && empty($validated['expiry_date'])) {
            return back()->withErrors(['expiry_date' => __('This document type requires an expiry date.')]);
        }

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();
        $safeName = Str::uuid()->toString().($extension !== '' ? '.'.strtolower($extension) : '');
        $storedPath = $file->storeAs("students/documents/{$student->id}", $safeName, StoragePaths::DISK_PRIVATE);

        if ($storedPath === false) {
            return back()->with('error', __('Unable to store document safely.'));
        }

        StudentDocument::query()->create([
            'student_id' => $student->id,
            'admission_application_id' => $validated['admission_application_id'] ?? null,
            'document_type_id' => $docType->id,
            'title' => $validated['title'],
            'reference_number' => $validated['reference_number'] ?? null,
            'issue_date' => $validated['issue_date'] ?? null,
            'expiry_date' => $validated['expiry_date'] ?? null,
            'storage_disk' => StoragePaths::DISK_PRIVATE,
            'storage_path' => $storedPath,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'file_size' => (int) $file->getSize(),
            'verification_status' => StudentDocumentStatus::Uploaded,
            'uploaded_by' => $actor->id,
            'uploaded_at' => now(),
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', __('Student document uploaded securely.'));
    }

    public function download(Request $request, StudentDocument $document): StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var Student $student */
        $student = $document->student()->firstOrFail();

        if (! $actor->can('student_documents.view')) {
            abort(403);
        }

        $docType = $document->documentType;
        if ($docType !== null && $docType->is_sensitive && ! $actor->can('student_documents.view_sensitive')) {
            abort(403);
        }

        $this->authorize('view', $student);

        if (! Storage::disk(StoragePaths::DISK_PRIVATE)->exists($document->storage_path)) {
            abort(404);
        }

        return Storage::disk(StoragePaths::DISK_PRIVATE)->download($document->storage_path, $document->original_filename);
    }

    public function verify(Request $request, StudentDocument $document): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var Student $student */
        $student = $document->student()->firstOrFail();
        $this->authorize('view', $student);

        $validated = $request->validate([
            'verification_status' => ['required', Rule::in(StudentDocumentStatus::values())],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $document->update([
            'verification_status' => StudentDocumentStatus::from($validated['verification_status']),
            'verified_by' => $actor->id,
            'verified_at' => now(),
            'notes' => $validated['notes'] ?? $document->notes,
        ]);

        return back()->with('success', __('Student document status updated.'));
    }

    public function replace(Request $request, StudentDocument $document): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var Student $student */
        $student = $document->student()->firstOrFail();
        $this->authorize('view', $student);

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();
        $safeName = Str::uuid()->toString().($extension !== '' ? '.'.strtolower($extension) : '');
        $newPath = $file->storeAs("students/documents/{$student->id}", $safeName, StoragePaths::DISK_PRIVATE);

        if ($newPath === false) {
            return back()->with('error', __('Unable to store replacement document safely.'));
        }

        $oldPath = $document->storage_path;

        $document->update([
            'storage_disk' => StoragePaths::DISK_PRIVATE,
            'storage_path' => $newPath,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'file_size' => (int) $file->getSize(),
            'verification_status' => StudentDocumentStatus::Uploaded,
            'uploaded_by' => $actor->id,
            'uploaded_at' => now(),
        ]);

        // Delete previous file only AFTER replacement is safely saved
        if ($oldPath !== '' && $oldPath !== $newPath && Storage::disk(StoragePaths::DISK_PRIVATE)->exists($oldPath)) {
            Storage::disk(StoragePaths::DISK_PRIVATE)->delete($oldPath);
        }

        return back()->with('success', __('Student document replaced securely.'));
    }

    public function destroy(Request $request, StudentDocument $document): RedirectResponse
    {
        /** @var Student $student */
        $student = $document->student()->firstOrFail();
        $this->authorize('view', $student);

        $document->delete();

        return back()->with('success', __('Student document archived.'));
    }
}
