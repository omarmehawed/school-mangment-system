<?php

declare(strict_types=1);

namespace App\Modules\Results\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Results\Enums\IssuedDocumentStatus;
use App\Modules\Results\Models\IssuedAcademicDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public document verification endpoint (GET /verify/document/{token}).
 * Zero PII leak: returns only authenticity status, document number, type, academic year,
 * issued date, and revocation state — never exposes student personal/contact details.
 */
final class DocumentVerificationController extends Controller
{
    public function verify(Request $request, string $token): JsonResponse|View
    {
        $document = IssuedAcademicDocument::query()
            ->with('academicYear')
            ->where('verification_token', $token)
            ->first();

        if ($document === null) {
            $payload = [
                'valid' => false,
                'status' => 'not_found',
                'message' => 'Document verification token is invalid.',
            ];

            if ($request->expectsJson()) {
                return response()->json($payload, 404);
            }

            return view('pdf.results.verify', $payload);
        }

        $isValid = $document->status === IssuedDocumentStatus::Issued;

        $payload = [
            'valid' => $isValid,
            'status' => $document->status->value,
            'document_number' => $document->document_number,
            'document_type' => $document->document_type->value,
            'academic_year' => $document->academicYear?->name_en,
            'issued_at' => $document->issued_at->toIso8601String(),
            'revoked_at' => $document->revoked_at?->toIso8601String(),
            'revoked_reason' => $isValid ? null : $document->revoked_reason,
        ];

        if ($request->expectsJson()) {
            return response()->json($payload, 200);
        }

        return view('pdf.results.verify', $payload);
    }
}
