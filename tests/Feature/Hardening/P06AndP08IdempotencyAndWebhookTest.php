<?php

declare(strict_types=1);

use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentEvent;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\PaymentMethod;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\FinanceBillingService;
use App\Modules\Finance\Services\FinancialIdempotencyService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Student;

/**
 * P0-6 (Idempotency) & P0-8 (Payment Webhook Hardening) verification suite.
 */
function buildWebhookFixture(): array
{
    $school = SchoolProfile::query()->create(['name_en' => 'WH School', 'name_ar' => 'مدرسة', 'code' => 'WH-SCH']);
    $branch = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'WH-BR', 'is_default' => true]);
    $year = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '٢٠٢٦', 'code' => 'WH-AY', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true]);
    $cat = BillableCategory::query()->create(['code' => 'WH-CAT', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
    $item = BillableItem::query()->create(['billable_category_id' => $cat->id, 'code' => 'WH-ITM', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
    $method = PaymentMethod::query()->create(['code' => 'CARD', 'name_en' => 'Card', 'name_ar' => 'بطاقة']);

    $secretA = 'wh_secret_gateway_a_12345';
    $secretB = 'wh_secret_gateway_b_67890';

    config()->set('finance.gateways.paymob_live.hmac_secret', $secretA);
    config()->set('finance.gateways.fawry_live.hmac_secret', $secretB);

    $gatewayA = PaymentGateway::query()->create([
        'code' => 'paymob_live',
        'name_en' => 'Paymob',
        'name_ar' => 'بايموب',
        'provider_type' => 'online',
        'is_active' => true,
    ]);

    $gatewayB = PaymentGateway::query()->create([
        'code' => 'fawry_live',
        'name_en' => 'Fawry',
        'name_ar' => 'فوري',
        'provider_type' => 'online',
        'is_active' => true,
    ]);

    $student = Student::query()->create(['student_number' => 'WH-STU-1', 'first_name' => 'Salma', 'last_name' => 'Ali', 'first_name_en' => 'Salma', 'last_name_en' => 'Ali', 'first_name_ar' => 'سلمى', 'last_name_ar' => 'علي']);
    $account = StudentFinancialAccount::query()->create(['student_id' => $student->id, 'branch_id' => $branch->id, 'account_number' => 'WH-ACC-1', 'currency_code' => 'EGP']);

    $charge = Charge::query()->create([
        'student_financial_account_id' => $account->id, 'student_id' => $student->id, 'academic_year_id' => $year->id,
        'branch_id' => $branch->id, 'billable_item_id' => $item->id, 'charge_number' => 'WH-CHG-1',
        'source_type' => 'wh_test', 'source_id' => 1, 'description_en_snapshot' => 'Tuition', 'description_ar_snapshot' => 'مصروفات',
        'quantity' => 1, 'unit_amount' => '2500.00', 'original_amount' => '2500.00', 'final_amount' => '2500.00',
        'paid_amount' => '0.00', 'remaining_amount' => '2500.00', 'currency_code' => 'EGP', 'status' => ChargeStatus::Open,
    ]);

    $tx = PaymentTransaction::query()->create([
        'reference' => 'PAY-WH-001',
        'branch_id' => $branch->id,
        'student_financial_account_id' => $account->id,
        'payment_method_id' => $method->id,
        'gateway_code' => 'paymob_live',
        'amount' => '2500.00',
        'allocated_amount' => '0.00',
        'refunded_amount' => '0.00',
        'currency_code' => 'EGP',
        'status' => PaymentStatus::Pending,
    ]);

    return compact('branch', 'year', 'student', 'charge', 'gatewayA', 'gatewayB', 'secretA', 'secretB', 'tx');
}

function signWebhook(array $payload, string $secret): string
{
    $canonical = (string) ($payload['reference'] ?? '').'|'.(string) ($payload['status'] ?? '').'|'.(string) ($payload['amount'] ?? '');

    return hash_hmac('sha256', $canonical, $secret);
}

it('enforces P0-6 idempotency on invoice creation and FinancialIdempotencyService', function (): void {
    $fx = buildWebhookFixture();
    $billing = app(FinanceBillingService::class);

    $inv1 = $billing->createInvoice([
        'branch_id' => $fx['branch']->id,
        'academic_year_id' => $fx['year']->id,
        'student_id' => $fx['student']->id,
        'charge_ids' => [$fx['charge']->id],
        'idempotency_key' => 'inv-key-abc-001',
    ]);

    $inv2 = $billing->createInvoice([
        'branch_id' => $fx['branch']->id,
        'academic_year_id' => $fx['year']->id,
        'student_id' => $fx['student']->id,
        'charge_ids' => [$fx['charge']->id],
        'idempotency_key' => 'inv-key-abc-001',
    ]);

    expect($inv2->id)->toBe($inv1->id);
    expect(Invoice::query()->count())->toBe(1);

    $calls = 0;
    $svc = app(FinancialIdempotencyService::class);
    $r1 = $svc->run('test.op', 'op-key-1', function () use (&$calls): array {
        $calls++;

        return ['resource_type' => 'test', 'resource_id' => 7, 'result' => ['ok' => true], 'payload' => ['ok' => true]];
    });
    $r2 = $svc->run('test.op', 'op-key-1', function () use (&$calls): array {
        $calls++;

        return ['resource_type' => 'test', 'resource_id' => 8, 'result' => ['ok' => false], 'payload' => ['ok' => false]];
    });

    expect($calls)->toBe(1);
    expect($r1)->toBe(['ok' => true]);
    expect($r2)->toBe(['ok' => true]);
});

it('rejects bad signatures, wrong gateways, and routes amount/currency mismatches to UnderReview', function (): void {
    $fx = buildWebhookFixture();

    // 1. Bad signature -> 401, zero DB changes
    $this->postJson('/webhooks/payments/paymob_live', [
        'event_id' => 'evt-bad-sig',
        'reference' => 'PAY-WH-001',
        'status' => 'succeeded',
        'amount' => '2500.00',
        'currency' => 'EGP',
    ], ['X-Gateway-Signature' => 'forged-signature'])
        ->assertStatus(401);
    expect($fx['tx']->fresh()->status)->toBe(PaymentStatus::Pending);

    // 2. Valid signature from WRONG gateway (fawry_live trying to confirm paymob_live tx) -> 422
    $wrongGwPayload = ['event_id' => 'evt-wrong-gw', 'reference' => 'PAY-WH-001', 'status' => 'succeeded', 'amount' => '2500.00', 'currency' => 'EGP'];
    $this->postJson('/webhooks/payments/fawry_live', $wrongGwPayload, [
        'X-Gateway-Signature' => signWebhook($wrongGwPayload, $fx['secretB']),
    ])->assertStatus(422);
    expect($fx['tx']->fresh()->status)->toBe(PaymentStatus::Pending);

    // 3. Amount mismatch -> routed to UnderReview, NEVER Succeeded
    $badAmountPayload = ['event_id' => 'evt-bad-amt', 'reference' => 'PAY-WH-001', 'status' => 'succeeded', 'amount' => '10.00', 'currency' => 'EGP'];
    $this->postJson('/webhooks/payments/paymob_live', $badAmountPayload, [
        'X-Gateway-Signature' => signWebhook($badAmountPayload, $fx['secretA']),
    ])->assertOk()->assertJsonPath('status', 'under_review');

    $tx = $fx['tx']->fresh();
    expect($tx->status)->toBe(PaymentStatus::UnderReview);
    expect($tx->under_review_reason)->toBe('amount_mismatch');
});

it('processes a valid webhook once, ignores replays, and blocks stale failed events after Succeeded', function (): void {
    $fx = buildWebhookFixture();

    $okPayload = [
        'event_id' => 'evt-ok-001',
        'reference' => 'PAY-WH-001',
        'provider_reference' => 'PM-998877',
        'status' => 'succeeded',
        'amount' => '2500.00',
        'currency' => 'EGP',
    ];
    $sig = signWebhook($okPayload, $fx['secretA']);

    // 1. Valid webhook -> Succeeded + aligned PaymentEvent persisted
    $this->postJson('/webhooks/payments/paymob_live', $okPayload, ['X-Gateway-Signature' => $sig])
        ->assertOk()
        ->assertJsonPath('status', 'processed');

    expect($fx['tx']->fresh()->status)->toBe(PaymentStatus::Succeeded);
    $event = PaymentEvent::query()->where('external_event_id', 'evt-ok-001')->first();
    expect($event)->not->toBeNull();
    expect($event->gateway_code)->toBe('paymob_live');
    expect($event->signature_verified)->toBeTrue();
    expect($event->source)->toBe('webhook');

    // 2. Replayed identical event_id -> duplicate_ignored (no-op)
    $this->postJson('/webhooks/payments/paymob_live', $okPayload, ['X-Gateway-Signature' => $sig])
        ->assertOk()
        ->assertJsonPath('status', 'duplicate_ignored');
    expect(PaymentEvent::query()->where('external_event_id', 'evt-ok-001')->count())->toBe(1);

    // 3. Stale failed event arriving AFTER Succeeded -> ignored, transaction stays Succeeded
    $staleFailed = [
        'event_id' => 'evt-late-fail-002',
        'reference' => 'PAY-WH-001',
        'status' => 'failed',
        'amount' => '2500.00',
        'currency' => 'EGP',
    ];
    $this->postJson('/webhooks/payments/paymob_live', $staleFailed, [
        'X-Gateway-Signature' => signWebhook($staleFailed, $fx['secretA']),
    ])->assertOk()->assertJsonPath('status', 'stale_ignored');

    expect($fx['tx']->fresh()->status)->toBe(PaymentStatus::Succeeded);

    // 4. Static guard: PaymentWebhookController never writes to payment_transactions directly
    $controllerSource = (string) file_get_contents(app_path('Modules/Finance/Http/Controllers/PaymentWebhookController.php'));
    expect($controllerSource)->not->toContain('PaymentTransaction::');
    expect($controllerSource)->not->toContain('->update(');
});
