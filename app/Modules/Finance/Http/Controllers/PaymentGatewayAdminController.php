<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Finance\Adapters\ConfigurableOnlineGatewayAdapter;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentAttempt;
use App\Modules\Finance\Models\PaymentEvent;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\PaymentGatewayCategoryRoute;
use App\Modules\Finance\Models\SchoolOtherFee;
use App\Modules\Finance\Services\EnvPaymentGatewaySyncService;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

final class PaymentGatewayAdminController extends Controller
{
    public function attempts(Request $request, EnvPaymentGatewaySyncService $gatewaySync): Response
    {
        $perPage = max(1, min((int) $request->integer('per_page', 25), 100));
        $search = trim((string) $request->query('search', ''));
        $targetType = trim((string) $request->query('target_type', 'all'));
        $otherFeeId = $request->filled('other_fee_id') ? $request->integer('other_fee_id') : null;
        $status = trim((string) $request->query('status', 'all'));
        $gatewayCode = trim((string) $request->query('gateway_code', 'all'));
        $onlineMethod = trim((string) $request->query('online_method', 'all'));
        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));

        $query = PaymentAttempt::query()
            ->with([
                'gateway:id,code,name_en,name_ar',
                'initiator:id,name,email',
                'transaction' => static fn ($q) => $q->with([
                    'financialAccount.student' => static fn ($sq) => $sq
                        ->select(['id', 'student_number', 'first_name', 'father_full_name', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'photo_path', 'user_id'])
                        ->with(['enrollments' => static fn ($eq) => $eq->with('gradeLevel:id,name_en,name_ar')->latest('id')]),
                    'allocations.invoice' => static fn ($iq) => $iq
                        ->select(['id', 'invoice_number', 'academic_year_id', 'fee_pillar', 'school_other_fee_id'])
                        ->with(['academicYear:id,name_en,name_ar', 'schoolOtherFee:id,name_en,name_ar']),
                ]),
                'events' => static fn ($eq) => $eq->orderByDesc('created_at')->orderByDesc('id'),
            ]);

        if ($search !== '') {
            $query->where(static function (Builder $q) use ($search): void {
                $like = "%{$search}%";
                $q->where('attempt_reference', 'like', $like)
                    ->orWhere('provider_reference', 'like', $like)
                    ->orWhereHas('transaction', static function (Builder $tq) use ($like): void {
                        $tq->where('reference', 'like', $like)
                            ->orWhere('gateway_reference', 'like', $like)
                            ->orWhereHas('financialAccount.student', static function (Builder $sq) use ($like): void {
                                $sq->where('student_number', 'like', $like)
                                    ->orWhere('first_name', 'like', $like)
                                    ->orWhere('father_full_name', 'like', $like)
                                    ->orWhere('first_name_en', 'like', $like)
                                    ->orWhere('last_name_en', 'like', $like)
                                    ->orWhere('first_name_ar', 'like', $like)
                                    ->orWhere('last_name_ar', 'like', $like);
                            });
                    });
            });
        }

        if ($status !== '' && $status !== 'all') {
            if ($status === 'pending') {
                $query->whereIn('status', ['initiated', 'pending', 'processing']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($gatewayCode !== '' && $gatewayCode !== 'all') {
            $query->where('gateway_code', $gatewayCode);
        }

        if ($onlineMethod !== '' && $onlineMethod !== 'all') {
            if ($onlineMethod === 'card') {
                $query->where(static function (Builder $q): void {
                    $q->where('payment_channel', 'like', '%card%')
                        ->orWhere('safe_metadata->method', 'card');
                });
            } elseif ($onlineMethod === 'wallet') {
                $query->where(static function (Builder $q): void {
                    $q->where('payment_channel', 'like', '%wallet%')
                        ->orWhere('safe_metadata->method', 'wallet');
                });
            }
        }

        if ($fromDate !== '') {
            $query->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate !== '') {
            $query->whereDate('created_at', '<=', $toDate);
        }

        if ($targetType !== '' && $targetType !== 'all') {
            if ($targetType === 'installment') {
                $query->where(static function (Builder $q): void {
                    $q->whereNotNull('safe_metadata->installment_id')
                        ->orWhereHas('transaction.allocations', static fn (Builder $aq) => $aq->whereNotNull('installment_id'));
                });
            } elseif ($targetType === 'other_fee') {
                $query->where(static function (Builder $q) use ($otherFeeId): void {
                    if ($otherFeeId !== null) {
                        $q->where('safe_metadata->optional_fee_id', $otherFeeId)
                            ->orWhereHas('transaction.allocations.invoice', static fn (Builder $iq) => $iq->where('school_other_fee_id', $otherFeeId));
                    } else {
                        $q->whereNotNull('safe_metadata->optional_fee_id')
                            ->orWhereHas('transaction.allocations.invoice', static fn (Builder $iq) => $iq->whereIn('fee_pillar', ['other_mandatory', 'other_optional'])->orWhereNotNull('school_other_fee_id'));
                    }
                });
            } elseif ($targetType === 'tuition') {
                $query->whereNull('safe_metadata->optional_fee_id')
                    ->whereNull('safe_metadata->installment_id')
                    ->where(static function (Builder $q): void {
                        $q->whereHas('transaction.allocations.invoice', static fn (Builder $iq) => $iq->where('fee_pillar', 'tuition'))
                            ->orWhereNotNull('safe_metadata->invoice_id');
                    });
            }
        }

        $paginator = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        // Batch-load referenced invoices, installments, and optional fees from safe_metadata to avoid N+1
        $metaInvoiceIds = [];
        $metaInstallmentIds = [];
        $metaOtherFeeIds = [];
        foreach ($paginator->items() as $att) {
            $meta = is_array($att->safe_metadata) ? $att->safe_metadata : [];
            if (! empty($meta['invoice_id'])) {
                $metaInvoiceIds[] = (int) $meta['invoice_id'];
            }
            if (! empty($meta['installment_id'])) {
                $metaInstallmentIds[] = (int) $meta['installment_id'];
            }
            if (! empty($meta['optional_fee_id'])) {
                $metaOtherFeeIds[] = (int) $meta['optional_fee_id'];
            }
        }

        $metaInvoices = $metaInvoiceIds !== []
            ? Invoice::query()->with(['academicYear:id,name_en,name_ar', 'schoolOtherFee:id,name_en,name_ar'])->whereIn('id', array_unique($metaInvoiceIds))->get()->keyBy('id')
            : collect();
        $metaInstallments = $metaInstallmentIds !== []
            ? Installment::query()->whereIn('id', array_unique($metaInstallmentIds))->get(['id', 'sequence_number', 'due_date'])->keyBy('id')
            : collect();
        $metaOtherFees = ($metaOtherFeeIds !== [] && Schema::hasTable('school_other_fees'))
            ? SchoolOtherFee::query()->whereIn('id', array_unique($metaOtherFeeIds))->get(['id', 'name_en', 'name_ar'])->keyBy('id')
            : collect();

        $currency = FinanceCurrency::defaultCode();

        $paginator->through(static function (PaymentAttempt $a) use ($metaInvoices, $metaInstallments, $metaOtherFees, $currency): array {
            $tx = $a->transaction;
            $stu = $tx?->financialAccount?->student;
            $enr = $stu?->enrollments?->first();
            $meta = is_array($a->safe_metadata) ? $a->safe_metadata : [];

            $allocInvoice = $tx?->allocations?->first()?->invoice;
            $inv = $allocInvoice ?? (! empty($meta['invoice_id']) ? $metaInvoices->get((int) $meta['invoice_id']) : null);
            $inst = ! empty($meta['installment_id']) ? $metaInstallments->get((int) $meta['installment_id']) : null;
            $optFee = ! empty($meta['optional_fee_id']) ? $metaOtherFees->get((int) $meta['optional_fee_id']) : ($inv?->schoolOtherFee);

            if ($optFee !== null) {
                $targetTypeLabel = 'other_fee';
                $targetEn = $optFee->name_en;
                $targetAr = $optFee->name_ar;
            } elseif ($inst !== null) {
                $targetTypeLabel = 'installment';
                $targetEn = "Installment #{$inst->sequence_number}";
                $targetAr = "القسط رقم {$inst->sequence_number}";
            } elseif ($inv !== null) {
                $targetTypeLabel = ($inv->fee_pillar ?? 'tuition') === 'tuition' ? 'tuition' : 'other_fee';
                $yrEn = $inv->academicYear?->name_en ? " ({$inv->academicYear->name_en})" : '';
                $yrAr = $inv->academicYear?->name_ar ? " ({$inv->academicYear->name_ar})" : '';
                $targetEn = ($targetTypeLabel === 'tuition' ? 'Tuition Fees' : 'School Fee').$yrEn;
                $targetAr = ($targetTypeLabel === 'tuition' ? 'المصاريف الدراسية' : 'رسوم مدرسية').$yrAr;
            } else {
                $targetTypeLabel = 'tuition';
                $targetEn = (string) ($meta['target_label_en'] ?? 'Tuition / Account Payment');
                $targetAr = (string) ($meta['target_label_ar'] ?? 'سداد مصاريف دراسية');
            }

            $methodRaw = strtolower((string) ($meta['method'] ?? $a->payment_channel ?? 'card'));
            $onlineMethodResolved = str_contains($methodRaw, 'wallet') ? 'wallet' : 'card';

            $rawAmount = $tx?->amount ?? $meta['amount'] ?? '0.00';

            return [
                'id' => $a->id,
                'attempt_reference' => $a->attempt_reference,
                'transaction_reference' => $tx?->reference ?? $a->attempt_reference,
                'provider_reference' => $a->provider_reference ?: ($tx?->gateway_reference ?: null),
                'status' => $a->status->value,
                'gateway_code' => $a->gateway_code,
                'gateway_name_en' => $a->gateway?->name_en ?? $a->gateway_code,
                'gateway_name_ar' => $a->gateway?->name_ar ?? $a->gateway_code,
                'payment_channel' => $a->payment_channel ?? 'online_gateway',
                'online_method' => $onlineMethodResolved,
                'amount' => MoneyMath::normalize((string) $rawAmount),
                'currency_code' => $tx?->currency_code ?? $currency,
                'target_type' => $targetTypeLabel,
                'target_en' => $targetEn,
                'target_ar' => $targetAr,
                'student_id' => $stu?->id,
                'student_name_en' => $stu?->fullName('en') ?? 'Unknown Student',
                'student_name_ar' => $stu?->fullName('ar') ?? 'طالب غير معروف',
                'student_number' => $stu?->student_number ?? '—',
                'student_avatar_url' => $stu?->avatar_thumb_url ?? $stu?->avatar_url,
                'grade_en' => $enr?->gradeLevel?->name_en ?? '—',
                'grade_ar' => $enr?->gradeLevel?->name_ar ?? '—',
                'initiated_by' => $a->initiator?->name,
                'failure_reason' => $a->failure_reason,
                'safe_metadata' => $meta,
                'created_at' => $a->created_at?->toIso8601String(),
                'completed_at' => $a->completed_at?->toIso8601String(),
                'events' => $a->events->map(static fn (PaymentEvent $ev): array => [
                    'id' => $ev->id,
                    'event_type' => $ev->event_type,
                    'external_event_id' => $ev->external_event_id,
                    'signature_verified' => true,
                    'payload' => $ev->payload_snapshot,
                    'processed_at' => $ev->occurred_at?->toIso8601String(),
                    'created_at' => $ev->created_at?->toIso8601String(),
                ])->values()->all(),
            ];
        });

        $onlineGateways = $gatewaySync->onlineGateways()->map(static fn (PaymentGateway $g): array => [
            'id' => $g->id,
            'code' => $g->code,
            'name_en' => $g->name_en,
            'name_ar' => $g->name_ar,
        ])->values()->all();

        $otherFeesLookup = Schema::hasTable('school_other_fees')
            ? SchoolOtherFee::query()->orderByDesc('id')->limit(100)->get(['id', 'name_en', 'name_ar'])
            : collect();

        return Inertia::render('finance/payment-attempts', [
            'currencyCode' => $currency,
            'attempts' => $paginator,
            'onlineGateways' => $onlineGateways,
            'otherFees' => $otherFeesLookup,
            'filters' => [
                'search' => $search,
                'target_type' => $targetType,
                'other_fee_id' => $otherFeeId ? (string) $otherFeeId : '',
                'status' => $status,
                'gateway_code' => $gatewayCode,
                'online_method' => $onlineMethod,
                'from_date' => $fromDate,
                'to_date' => $toDate,
            ],
        ]);
    }

    public function saveDefaultRouting(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pillar' => ['required', 'string', 'in:tuition,other_fees'],
            'payment_gateway_id' => ['nullable', 'integer', 'exists:payment_gateways,id'],
            'allowed_online_methods' => ['required', 'string', 'in:card_only,wallet_only,both'],
        ]);

        $code = $validated['pillar'] === 'tuition' ? 'TUITION' : 'OTHER_FEES';
        $category = BillableCategory::query()->firstOrCreate(
            ['code' => $code],
            [
                'name_en' => $validated['pillar'] === 'tuition' ? 'Tuition Fees' : 'Other Fees',
                'name_ar' => $validated['pillar'] === 'tuition' ? 'المصاريف الدراسية' : 'المصروفات الأخرى',
                'category_type' => $validated['pillar'] === 'tuition' ? 'tuition' : 'other',
                'is_active' => true,
            ],
        );

        if (empty($validated['payment_gateway_id'])) {
            $existing = PaymentGatewayCategoryRoute::query()->where('billable_category_id', $category->id)->first();
            if ($existing !== null) {
                $existing->update(['allowed_online_methods' => $validated['allowed_online_methods']]);
            }
        } else {
            PaymentGatewayCategoryRoute::query()->updateOrCreate(
                ['billable_category_id' => $category->id],
                [
                    'payment_gateway_id' => (int) $validated['payment_gateway_id'],
                    'allowed_online_methods' => $validated['allowed_online_methods'],
                ],
            );
        }

        return back()->with('success', __('Default online payment routing saved.'));
    }

    public function updateGateway(Request $request, PaymentGateway $gateway): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
            'is_default' => ['required', 'boolean'],
            'allowed_methods' => ['required', 'string', 'in:card_only,wallet_only,card_and_wallet'],
            'credentials' => ['nullable', 'array'],
            'credentials.api_key' => ['nullable', 'string', 'max:500'],
            'credentials.secret_key' => ['nullable', 'string', 'max:500'],
            'credentials.hmac_secret' => ['nullable', 'string', 'max:500'],
            'credentials.merchant_code' => ['nullable', 'string', 'max:255'],
        ]);

        $existingCreds = is_array($gateway->credentials) ? $gateway->credentials : [];
        $incomingCreds = is_array($validated['credentials'] ?? null) ? $validated['credentials'] : [];
        $updatedKeys = [];

        foreach (['api_key', 'secret_key', 'hmac_secret', 'merchant_code'] as $field) {
            $val = isset($incomingCreds[$field]) ? trim((string) $incomingCreds[$field]) : '';
            if ($val === '' || str_starts_with($val, '••••')) {
                continue;
            }
            $existingCreds[$field] = $val;
            $updatedKeys[] = $field;
        }

        if ($validated['is_default'] && $gateway->provider_type === 'online') {
            PaymentGateway::query()
                ->where('provider_type', 'online')
                ->where('id', '!=', $gateway->id)
                ->update(['is_default' => false]);
        }

        $gateway->update([
            'is_active' => (bool) $validated['is_active'],
            'is_default' => (bool) $validated['is_default'],
            'allowed_methods' => $validated['allowed_methods'],
            'credentials' => $existingCreds,
        ]);

        Log::info('finance.gateway.updated', [
            'actor_id' => $actor->id,
            'gateway_code' => $gateway->code,
            'is_active' => $gateway->is_active,
            'is_default' => $gateway->is_default,
            'allowed_methods' => $gateway->allowed_methods,
            'credential_fields_rotated' => $updatedKeys,
        ]);

        return back()->with('success', __('Payment gateway settings saved securely.'));
    }

    public function saveCategoryRoute(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'billable_category_id' => ['required', 'integer', 'exists:billable_categories,id'],
            'payment_gateway_id' => ['nullable', 'integer', 'exists:payment_gateways,id'],
            'allowed_online_methods' => ['nullable', 'string', 'in:card_only,wallet_only,both'],
        ]);

        $allowedMethods = (string) ($validated['allowed_online_methods'] ?? 'both');

        if (empty($validated['payment_gateway_id'])) {
            $existing = PaymentGatewayCategoryRoute::query()
                ->where('billable_category_id', (int) $validated['billable_category_id'])
                ->first();

            if ($existing !== null && $allowedMethods === 'both') {
                $existing->delete();
            } elseif ($existing !== null) {
                $existing->update(['allowed_online_methods' => $allowedMethods]);
            }
        } else {
            PaymentGatewayCategoryRoute::query()->updateOrCreate(
                ['billable_category_id' => (int) $validated['billable_category_id']],
                [
                    'payment_gateway_id' => (int) $validated['payment_gateway_id'],
                    'allowed_online_methods' => $allowedMethods,
                ],
            );
        }

        return back()->with('success', __('Category gateway routing updated.'));
    }

    public function reverifyAttempt(Request $request, PaymentAttempt $attempt): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $gateway = $attempt->gateway ?? PaymentGateway::query()->where('code', $attempt->gateway_code)->first();

        if ($gateway === null) {
            return back()->with('error', __('No configured gateway found for this attempt.'));
        }

        $adapter = new ConfigurableOnlineGatewayAdapter($gateway);
        $result = $adapter->verifyAttempt($attempt);

        PaymentEvent::query()->create([
            'payment_transaction_id' => $attempt->payment_transaction_id,
            'event_type' => 'admin.reverify',
            'source' => $gateway->code,
            'actor_user_id' => $actor->id,
            'payload_snapshot' => [
                'actor_id' => $actor->id,
                'attempt_reference' => $attempt->attempt_reference,
                'verified_status' => $result['status'],
                'verified_at' => $result['verified_at'],
            ],
            'occurred_at' => now(),
        ]);

        return back()->with('success', __('Attempt status re-verified against gateway.'));
    }
}
