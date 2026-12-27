<?php

declare(strict_types=1);

namespace App\Modules\Portals\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\StudentAffairs\Models\ConsentForm;
use App\Modules\StudentAffairs\Models\ConsentFormResponse;
use App\Modules\StudentAffairs\Services\ConsentFormPdfService;
use App\Modules\StudentAffairs\Services\ConsentFormService;
use App\Modules\Students\Models\Guardian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

final class ParentConsentController extends Controller
{
    public function __construct(
        private readonly ConsentFormService $consentService,
        private readonly ConsentFormPdfService $pdfService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = Guardian::query()->where('user_id', $user->id)->first();
        $children = $guardian !== null
            ? $guardian->students()
                ->with(['enrollments' => static fn ($q) => $q->with('gradeLevel:id,name_en,name_ar')->latest('id')])
                ->get(['students.id', 'students.student_number', 'students.first_name', 'students.father_full_name', 'students.first_name_en', 'students.last_name_en', 'students.first_name_ar', 'students.last_name_ar', 'students.photo_path'])
            : collect();

        $childIds = $children->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $requestedChildId = $request->filled('child_id') && is_numeric($request->query('child_id'))
            ? (int) $request->query('child_id')
            : null;
        $activeChildIds = ($requestedChildId !== null && in_array($requestedChildId, $childIds, true))
            ? [$requestedChildId]
            : $childIds;

        $responses = $activeChildIds !== []
            ? ConsentFormResponse::query()
                ->with([
                    'form' => static fn ($q) => $q->with('schoolOtherFee:id,name_en,name_ar,amount,currency_code'),
                    'student:id,student_number,first_name,father_full_name,first_name_en,last_name_en,first_name_ar,last_name_ar',
                ])
                ->whereIn('student_id', $activeChildIds)
                ->whereHas('form', static fn ($q) => $q->whereIn('status', [ConsentForm::STATUS_PUBLISHED, ConsentForm::STATUS_CLOSED]))
                ->orderByRaw("CASE WHEN decision = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('id')
                ->get()
                ->map(static fn (ConsentFormResponse $r): array => [
                    'id' => $r->id,
                    'student_id' => $r->student_id,
                    'student_name_en' => $r->student?->fullName('en') ?? '',
                    'student_name_ar' => $r->student?->fullName('ar') ?? '',
                    'title_en' => $r->form?->title_en ?? '',
                    'title_ar' => $r->form?->title_ar ?? '',
                    'body_en' => $r->form?->body_en ?? '',
                    'body_ar' => $r->form?->body_ar ?? '',
                    'response_mode' => $r->form?->response_mode ?? 'approve_or_decline',
                    'form_status' => $r->form?->status ?? 'published',
                    'deadline_at' => $r->form?->deadline_at?->toDateString(),
                    'other_fee' => $r->form?->schoolOtherFee !== null ? [
                        'name_en' => $r->form->schoolOtherFee->name_en,
                        'name_ar' => $r->form->schoolOtherFee->name_ar,
                        'amount' => (string) $r->form->schoolOtherFee->amount,
                        'currency_code' => $r->form->schoolOtherFee->currency_code,
                    ] : null,
                    'decision' => $r->decision,
                    'notes' => $r->notes,
                    'signed_at' => $r->signed_at?->toIso8601String(),
                    'verification_code' => $r->verification_code,
                    'pdf_url' => $r->isSigned() ? "/portal/parent/consents/{$r->id}/pdf" : null,
                ])
                ->values()
                ->all()
            : [];

        return Inertia::render('portals/parent/consents', [
            'children' => $children->map(static fn ($c): array => [
                'id' => $c->id,
                'name_en' => $c->fullName('en'),
                'name_ar' => $c->fullName('ar'),
                'grade_en' => $c->enrollments->first()?->gradeLevel?->name_en ?? '—',
                'grade_ar' => $c->enrollments->first()?->gradeLevel?->name_ar ?? '—',
            ])->values()->all(),
            'selectedChildId' => $requestedChildId ? (string) $requestedChildId : 'all',
            'responses' => $responses,
        ]);
    }

    public function sign(Request $request, ConsentFormResponse $response): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $guardian = $this->assertGuardianOwnsResponse($user, $response);

        $form = $response->form;
        $allowedDecisions = $form?->response_mode === ConsentForm::MODE_ACKNOWLEDGE_ONLY
            ? ['acknowledged']
            : ['approved', 'declined'];

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:'.implode(',', $allowedDecisions)],
            'signature' => ['required', 'string', 'min:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->consentService->signResponse(
                response: $response,
                user: $user,
                guardian: $guardian,
                decision: (string) $validated['decision'],
                signatureDataUrl: (string) $validated['signature'],
                notes: isset($validated['notes']) ? (string) $validated['notes'] : null,
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['signature' => $e->getMessage()]);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['decision' => $e->getMessage()]);
        }

        return back()->with('success', __('Consent form signed and locked successfully.'));
    }

    public function downloadPdf(Request $request, ConsentFormResponse $response): HttpResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->assertGuardianOwnsResponse($user, $response);

        if (! $response->isSigned()) {
            abort(404, __('This consent form has not been signed yet.'));
        }

        return $this->pdfService->downloadSignedConsent($response, app()->getLocale());
    }

    private function assertGuardianOwnsResponse(User $user, ConsentFormResponse $response): Guardian
    {
        $guardian = Guardian::query()->where('user_id', $user->id)->first();
        if ($guardian === null) {
            abort(403, __('No guardian profile linked to this account.'));
        }

        $linked = $guardian->students()->where('students.id', $response->student_id)->exists();
        if (! $linked) {
            abort(403, __('You are not authorized to access this student consent form.'));
        }

        return $guardian;
    }
}
