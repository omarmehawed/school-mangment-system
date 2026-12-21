<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Staff\Enums\DocumentCategory;
use App\Modules\Staff\Enums\VerificationStatus;
use App\Modules\Staff\Models\EmployeeDocumentType;
use App\Modules\Staff\Models\StaffDocument;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Services\StaffAuditService;
use App\Shared\Support\StoragePaths;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class StaffDocumentController extends Controller
{
    public function __construct(
        private readonly StaffAuditService $audit,
    ) {}

    public function store(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'document_type_id' => ['nullable', 'integer', 'exists:employee_document_types,id'],
            'category' => ['required', Rule::in(DocumentCategory::values())],
            'title' => ['required', 'string', 'max:191'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'issue_date' => ['nullable', 'date'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (isset($validated['document_type_id'])) {
            $docType = EmployeeDocumentType::query()->find((int) $validated['document_type_id']);
            if ($docType !== null && $docType->requires_expiry_date && empty($validated['expires_at'])) {
                return back()->withErrors(['expires_at' => __('This document type requires an expiry date.')]);
            }
        }

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();
        $safeName = Str::uuid()->toString().($extension !== '' ? '.'.strtolower($extension) : '');
        $storedPath = $file->storeAs("staff/documents/{$staff->id}", $safeName, StoragePaths::DISK_PRIVATE);

        if ($storedPath === false) {
            return back()->with('error', __('Unable to store document safely.'));
        }

        $doc = StaffDocument::query()->create([
            'staff_profile_id' => $staff->id,
            'document_type_id' => $validated['document_type_id'] ?? null,
            'category' => $validated['category'],
            'title' => $validated['title'],
            'reference_number' => $validated['reference_number'] ?? null,
            'issue_date' => $validated['issue_date'] ?? null,
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $storedPath,
            'storage_disk' => StoragePaths::DISK_PRIVATE,
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'size_bytes' => (int) $file->getSize(),
            'expires_at' => $validated['expires_at'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'verification_status' => VerificationStatus::Pending,
            'uploaded_by' => $actor->id,
            'uploaded_at' => now(),
        ]);

        $this->audit->log($staff, 'document_uploaded', "Uploaded private document: {$doc->title}", $actor, [
            'document_id' => $doc->id,
            'category' => $doc->category->value,
        ]);

        return back()->with('success', __('Staff document uploaded securely.'));
    }

    public function download(Request $request, StaffDocument $document): StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var StaffProfile $staff */
        $staff = $document->staffProfile()->firstOrFail();

        if (! $actor->can('staff_documents.download')) {
            abort(403);
        }

        $docType = $document->documentType;
        if ($docType !== null && $docType->is_sensitive && ! $actor->can('staff_documents.view_sensitive')) {
            abort(403);
        }

        $this->authorize('view', $staff);

        if (! Storage::disk(StoragePaths::DISK_PRIVATE)->exists($document->stored_path)) {
            abort(404);
        }

        $this->audit->log($staff, 'document_downloaded', "Downloaded private document: {$document->title}", $actor, [
            'document_id' => $document->id,
        ]);

        return Storage::disk(StoragePaths::DISK_PRIVATE)->download($document->stored_path, $document->original_filename);
    }

    public function replace(Request $request, StaffDocument $document): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var StaffProfile $staff */
        $staff = $document->staffProfile()->firstOrFail();
        $this->authorize('view', $staff);

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();
        $safeName = Str::uuid()->toString().($extension !== '' ? '.'.strtolower($extension) : '');
        $newPath = $file->storeAs("staff/documents/{$staff->id}", $safeName, StoragePaths::DISK_PRIVATE);

        if ($newPath === false) {
            return back()->with('error', __('Unable to store replacement document safely.'));
        }

        $previousPath = $document->stored_path;

        $document->update([
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $newPath,
            'storage_disk' => StoragePaths::DISK_PRIVATE,
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'size_bytes' => (int) $file->getSize(),
            'uploaded_by' => $actor->id,
            'uploaded_at' => now(),
        ]);

        // Only delete the previous file AFTER the replacement is safely stored and persisted.
        if ($previousPath !== '' && $previousPath !== $newPath && Storage::disk(StoragePaths::DISK_PRIVATE)->exists($previousPath)) {
            Storage::disk(StoragePaths::DISK_PRIVATE)->delete($previousPath);
        }

        $this->audit->log($staff, 'document_replaced', "Replaced private document: {$document->title}", $actor, [
            'document_id' => $document->id,
        ]);

        return back()->with('success', __('Staff document replaced securely.'));
    }

    public function destroy(Request $request, StaffDocument $document): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var StaffProfile $staff */
        $staff = $document->staffProfile()->firstOrFail();
        $this->authorize('view', $staff);

        $document->delete();

        $this->audit->log($staff, 'document_archived', "Archived document: {$document->title}", $actor, [
            'document_id' => $document->id,
        ]);

        return back()->with('success', __('Staff document removed.'));
    }
}
