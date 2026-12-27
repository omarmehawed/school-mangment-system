<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Services\ReferenceDataCacheService;
use App\Modules\Finance\Models\SchoolOtherFee;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\StudentAffairs\Models\ConsentForm;
use App\Modules\StudentAffairs\Models\ConsentFormResponse;
use App\Modules\StudentAffairs\Services\ConsentFormPdfService;
use App\Modules\StudentAffairs\Services\ConsentFormService;
use App\Modules\Students\Models\Student;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ConsentFormController extends Controller
{
    public function __construct(
        private readonly ConsentFormService $consentService,
        private readonly ConsentFormPdfService $pdfService,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = max(1, min((int) $request->integer('per_page', 20), 100));
        $status = trim((string) $request->query('status', 'all'));
        $search = trim((string) $request->query('search', ''));

        $query = ConsentForm::query()
            ->with([
                'academicYear:id,name_en,name_ar',
                'schoolOtherFee:id,name_en,name_ar,amount,currency_code',
                'creator:id,name,avatar_path',
                'updater:id,name,avatar_path',
            ])
            ->withCount([
                'responses as total_responses_count',
                'responses as signed_responses_count' => static fn (Builder $q) => $q->whereIn('decision', ['approved', 'acknowledged']),
                'responses as declined_responses_count' => static fn (Builder $q) => $q->where('decision', 'declined'),
                'responses as pending_responses_count' => static fn (Builder $q) => $q->where('decision', 'pending'),
            ]);

        if (in_array($status, ['draft', 'published', 'closed'], true)) {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(static function (Builder $q) use ($search): void {
                $like = "%{$search}%";
                $q->where('title_en', 'like', $like)->orWhere('title_ar', 'like', $like);
            });
        }

        $paginator = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->through(static fn (ConsentForm $f): array => [
            'id' => $f->id,
            'branch_id' => $f->branch_id,
            'academic_year_id' => $f->academic_year_id,
            'academic_year_en' => $f->academicYear?->name_en,
            'academic_year_ar' => $f->academicYear?->name_ar,
            'title_en' => $f->title_en,
            'title_ar' => $f->title_ar,
            'body_en' => $f->body_en,
            'body_ar' => $f->body_ar,
            'response_mode' => $f->response_mode,
            'target_scope' => $f->target_scope,
            'target_ids' => $f->target_ids ?? [],
            'school_other_fee_id' => $f->school_other_fee_id,
            'other_fee_name_en' => $f->schoolOtherFee?->name_en,
            'other_fee_name_ar' => $f->schoolOtherFee?->name_ar,
            'deadline_at' => $f->deadline_at?->toDateString(),
            'status' => $f->status,
            'published_at' => $f->published_at?->toIso8601String(),
            'total_responses_count' => (int) ($f->total_responses_count ?? 0),
            'signed_responses_count' => (int) ($f->signed_responses_count ?? 0),
            'declined_responses_count' => (int) ($f->declined_responses_count ?? 0),
            'pending_responses_count' => (int) ($f->pending_responses_count ?? 0),
            'actor' => $f->primaryAuditActor(),
            'updated_at' => $f->updated_at?->toIso8601String(),
        ]);

        $refCache = app(ReferenceDataCacheService::class);
        $otherFees = Schema::hasTable('school_other_fees')
            ? SchoolOtherFee::query()->orderByDesc('id')->limit(100)->get(['id', 'name_en', 'name_ar', 'amount', 'currency_code'])
            : collect();

        $studentsLookup = Student::query()
            ->where('status', 'active')
            ->orderBy('id')
            ->limit(250)
            ->get(['id', 'student_number', 'first_name', 'father_full_name', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar'])
            ->map(static fn (Student $s): array => [
                'id' => $s->id,
                'student_number' => $s->student_number,
                'name_en' => $s->fullName('en'),
                'name_ar' => $s->fullName('ar'),
            ])->values()->all();

        return Inertia::render('consent-forms/index', [
            'forms' => $paginator,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
            'lookups' => [
                'branches' => $refCache->activeBranches(),
                'grade_levels' => $refCache->gradeLevels(),
                'academic_years' => AcademicYear::query()->orderByDesc('is_current')->orderByDesc('id')->get(['id', 'name_en', 'name_ar', 'is_current']),
                'other_fees' => $otherFees,
                'students' => $studentsLookup,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'title_ar' => ['nullable', 'string', 'max:220', 'required_without:title_en'],
            'title_en' => ['nullable', 'string', 'max:220', 'required_without:title_ar'],
            'body_ar' => ['nullable', 'string', 'required_without:body_en'],
            'body_en' => ['nullable', 'string', 'required_without:body_ar'],
            'response_mode' => ['required', 'string', 'in:approve_or_decline,acknowledge_only'],
            'target_scope' => ['required', 'string', 'in:all_school,specific_grades,specific_students'],
            'target_ids' => ['nullable', 'array'],
            'school_other_fee_id' => ['nullable', 'integer', 'exists:school_other_fees,id'],
            'deadline_at' => ['nullable', 'date'],
            'publish_now' => ['nullable', 'boolean'],
        ]);

        $titleEn = trim((string) ($validated['title_en'] ?? '')) ?: trim((string) $validated['title_ar']);
        $titleAr = trim((string) ($validated['title_ar'] ?? '')) ?: $titleEn;
        $bodyEn = trim((string) ($validated['body_en'] ?? '')) ?: trim((string) $validated['body_ar']);
        $bodyAr = trim((string) ($validated['body_ar'] ?? '')) ?: $bodyEn;

        $form = ConsentForm::query()->create([
            'branch_id' => $validated['branch_id'] ?? null,
            'academic_year_id' => $validated['academic_year_id'] ?? AcademicYear::query()->orderByDesc('is_current')->value('id'),
            'title_en' => $titleEn,
            'title_ar' => $titleAr,
            'body_en' => $bodyEn,
            'body_ar' => $bodyAr,
            'response_mode' => $validated['response_mode'],
            'target_scope' => $validated['target_scope'],
            'target_ids' => $validated['target_scope'] === 'all_school' ? [] : array_values(array_map('intval', (array) ($validated['target_ids'] ?? []))),
            'school_other_fee_id' => $validated['school_other_fee_id'] ?? null,
            'deadline_at' => $validated['deadline_at'] ?? null,
            'status' => ConsentForm::STATUS_DRAFT,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        if (! empty($validated['publish_now'])) {
            $res = $this->consentService->publish($form, $actor->id);

            return back()->with('success', __('Consent form published to :count student(s).', ['count' => $res['targeted_count']]));
        }

        return back()->with('success', __('Consent form created as draft.'));
    }

    public function update(Request $request, ConsentForm $consentForm): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'title_ar' => ['nullable', 'string', 'max:220'],
            'title_en' => ['nullable', 'string', 'max:220'],
            'body_ar' => ['nullable', 'string'],
            'body_en' => ['nullable', 'string'],
            'response_mode' => ['sometimes', 'string', 'in:approve_or_decline,acknowledge_only'],
            'target_scope' => ['sometimes', 'string', 'in:all_school,specific_grades,specific_students'],
            'target_ids' => ['nullable', 'array'],
            'school_other_fee_id' => ['nullable', 'integer', 'exists:school_other_fees,id'],
            'deadline_at' => ['nullable', 'date'],
        ]);

        if (! empty($validated['title_en']) && empty($validated['title_ar'])) {
            $validated['title_ar'] = $validated['title_en'];
        } elseif (! empty($validated['title_ar']) && empty($validated['title_en'])) {
            $validated['title_en'] = $validated['title_ar'];
        }
        if (! empty($validated['body_en']) && empty($validated['body_ar'])) {
            $validated['body_ar'] = $validated['body_en'];
        } elseif (! empty($validated['body_ar']) && empty($validated['body_en'])) {
            $validated['body_en'] = $validated['body_ar'];
        }

        $consentForm->update(array_merge($validated, ['updated_by' => $actor->id]));

        return back()->with('success', __('Consent form updated.'));
    }

    public function publish(Request $request, ConsentForm $consentForm): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $res = $this->consentService->publish($consentForm, $actor->id);

        return back()->with('success', __('Published to :targeted student(s) and notified :notified guardian(s).', [
            'targeted' => $res['targeted_count'],
            'notified' => $res['notified_count'],
        ]));
    }

    public function close(Request $request, ConsentForm $consentForm): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $consentForm->update([
            'status' => ConsentForm::STATUS_CLOSED,
            'updated_by' => $actor->id,
        ]);

        return back()->with('success', __('Consent form closed.'));
    }

    public function remind(ConsentForm $consentForm): RedirectResponse
    {
        $notified = $this->consentService->remindPending($consentForm);

        return back()->with('success', __('Sent reminder to :count pending guardian(s).', ['count' => $notified]));
    }

    public function destroy(Request $request, ConsentForm $consentForm): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $consentForm->update(['deleted_by' => $actor->id]);
        $consentForm->delete();

        return back()->with('success', __('Consent form deleted.'));
    }

    public function show(Request $request, ConsentForm $consentForm): Response
    {
        $perPage = max(1, min((int) $request->integer('per_page', 25), 100));
        $decision = trim((string) $request->query('decision', 'all'));
        $gradeLevelId = $request->filled('grade_level_id') ? $request->integer('grade_level_id') : null;
        $search = trim((string) $request->query('search', ''));

        $consentForm->load(['academicYear:id,name_en,name_ar', 'schoolOtherFee:id,name_en,name_ar,amount,currency_code', 'creator:id,name,avatar_path', 'updater:id,name,avatar_path']);

        $counts = ConsentFormResponse::query()
            ->where('consent_form_id', $consentForm->id)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN decision IN ('approved', 'acknowledged') THEN 1 ELSE 0 END) as signed_count,
                SUM(CASE WHEN decision = 'declined' THEN 1 ELSE 0 END) as declined_count,
                SUM(CASE WHEN decision = 'pending' THEN 1 ELSE 0 END) as pending_count
            ")
            ->first();

        $total = (int) ($counts->total ?? 0);
        $signedCount = (int) ($counts->signed_count ?? 0);
        $declinedCount = (int) ($counts->declined_count ?? 0);
        $pendingCount = (int) ($counts->pending_count ?? 0);
        $completionRate = $total > 0 ? round((($signedCount + $declinedCount) / $total) * 100, 1) : 0.0;

        $query = ConsentFormResponse::query()
            ->with([
                'student' => static fn ($sq) => $sq
                    ->select(['id', 'student_number', 'first_name', 'father_full_name', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'photo_path', 'user_id'])
                    ->with(['enrollments' => static fn ($eq) => $eq->with('gradeLevel:id,name_en,name_ar')->latest('id')]),
                'guardian:id,first_name_en,last_name_en,first_name_ar,last_name_ar,primary_phone',
                'signer:id,name',
            ])
            ->where('consent_form_id', $consentForm->id);

        if (in_array($decision, ['pending', 'approved', 'declined', 'acknowledged'], true)) {
            $query->where('decision', $decision);
        }
        if ($gradeLevelId !== null) {
            $query->whereHas('student.enrollments', static fn (Builder $eq) => $eq->where('grade_level_id', $gradeLevelId));
        }
        if ($search !== '') {
            $query->whereHas('student', static function (Builder $sq) use ($search): void {
                $like = "%{$search}%";
                $sq->where('student_number', 'like', $like)
                    ->orWhere('first_name', 'like', $like)
                    ->orWhere('father_full_name', 'like', $like)
                    ->orWhere('first_name_en', 'like', $like)
                    ->orWhere('last_name_en', 'like', $like)
                    ->orWhere('first_name_ar', 'like', $like)
                    ->orWhere('last_name_ar', 'like', $like);
            });
        }

        $paginator = $query
            ->orderByDesc('signed_at')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->through(static function (ConsentFormResponse $r): array {
            $stu = $r->student;
            $enr = $stu?->enrollments?->first();

            return [
                'id' => $r->id,
                'student_id' => $r->student_id,
                'student_number' => $stu?->student_number ?? '—',
                'student_name_en' => $stu?->fullName('en') ?? '—',
                'student_name_ar' => $stu?->fullName('ar') ?? '—',
                'avatar_url' => $stu?->avatar_thumb_url ?? $stu?->avatar_url,
                'grade_en' => $enr?->gradeLevel?->name_en ?? '—',
                'grade_ar' => $enr?->gradeLevel?->name_ar ?? '—',
                'guardian_name_en' => $r->guardian?->fullName('en') ?? $r->signer?->name,
                'guardian_name_ar' => $r->guardian?->fullName('ar') ?? $r->signer?->name,
                'decision' => $r->decision,
                'notes' => $r->notes,
                'signed_at' => $r->signed_at?->toIso8601String(),
                'verification_code' => $r->verification_code,
                'pdf_url' => $r->isSigned() ? "/consent-forms/responses/{$r->id}/pdf" : null,
            ];
        });

        $refCache = app(ReferenceDataCacheService::class);

        return Inertia::render('consent-forms/show', [
            'form' => [
                'id' => $consentForm->id,
                'title_en' => $consentForm->title_en,
                'title_ar' => $consentForm->title_ar,
                'body_en' => $consentForm->body_en,
                'body_ar' => $consentForm->body_ar,
                'response_mode' => $consentForm->response_mode,
                'status' => $consentForm->status,
                'deadline_at' => $consentForm->deadline_at?->toDateString(),
                'academic_year_en' => $consentForm->academicYear?->name_en,
                'academic_year_ar' => $consentForm->academicYear?->name_ar,
                'actor' => $consentForm->primaryAuditActor(),
                'updated_at' => $consentForm->updated_at?->toIso8601String(),
            ],
            'kpis' => [
                'total' => $total,
                'signed_count' => $signedCount,
                'declined_count' => $declinedCount,
                'pending_count' => $pendingCount,
                'completion_rate' => $completionRate,
            ],
            'responses' => $paginator,
            'filters' => [
                'decision' => $decision,
                'grade_level_id' => $gradeLevelId ? (string) $gradeLevelId : '',
                'search' => $search,
            ],
            'lookups' => [
                'grade_levels' => $refCache->gradeLevels(),
            ],
        ]);
    }

    public function downloadPdf(ConsentFormResponse $response): HttpResponse
    {
        if (! $response->isSigned()) {
            abort(404, __('This consent response has not been signed yet.'));
        }

        return $this->pdfService->downloadSignedConsent($response, app()->getLocale());
    }

    public function exportExcel(ConsentForm $consentForm): StreamedResponse
    {
        $rows = ConsentFormResponse::query()
            ->with(['student.enrollments.gradeLevel:id,name_en,name_ar', 'guardian'])
            ->where('consent_form_id', $consentForm->id)
            ->orderBy('id')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(app()->getLocale() === 'ar');
        $sheet->fromArray(
            [['#', 'Student Number', 'Student Name', 'Grade', 'Decision', 'Guardian', 'Signed At', 'Verification Code']],
            null,
            'A1',
        );

        $rowNum = 2;
        foreach ($rows as $idx => $r) {
            $grade = $r->student?->enrollments?->sortByDesc('id')->first()?->gradeLevel;
            $sheet->fromArray([[
                $idx + 1,
                $r->student?->student_number ?? '',
                $r->student?->fullName('ar') ?? '',
                $grade?->name_ar ?? $grade?->name_en ?? '',
                $r->decision,
                $r->guardian?->fullName('ar') ?? '',
                $r->signed_at?->format('Y-m-d H:i:s') ?? '',
                $r->verification_code ?? '',
            ]], null, "A{$rowNum}");
            $rowNum++;
        }

        $filename = "consent-form-{$consentForm->id}-responses.xlsx";

        return response()->streamDownload(static function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Public non-sensitive verification page (`GET /consents/verify/{code}`).
     */
    public function verifyPublic(string $code): View
    {
        $response = ConsentFormResponse::query()
            ->with(['form:id,title_en,title_ar', 'student:id,first_name,father_full_name,first_name_en,last_name_en,first_name_ar,last_name_ar'])
            ->where('verification_code', $code)
            ->whereNotNull('signed_at')
            ->first();

        $school = SchoolProfile::query()->first(['name_en', 'name_ar']);
        $schoolName = $school ? ($school->name_ar ?: $school->name_en) : config('app.name');

        if ($response === null) {
            return view('consents.verify', ['valid' => false]);
        }

        $decisionLabel = match ($response->decision) {
            'approved' => 'Approved / موافق',
            'declined' => 'Declined / غير موافق',
            'acknowledged' => 'Acknowledged & Signed / تم العلم والتوقيع',
            default => $response->decision,
        };

        return view('consents.verify', [
            'valid' => true,
            'schoolName' => $schoolName,
            'verificationCode' => $response->verification_code,
            'consentTitle' => $response->form?->title_ar ?: ($response->form?->title_en ?? ''),
            'studentName' => $response->student?->fullName('ar') ?? '',
            'decisionLabel' => $decisionLabel,
            'signedAt' => $response->signed_at?->format('Y-m-d H:i:s') ?? '',
        ]);
    }
}
