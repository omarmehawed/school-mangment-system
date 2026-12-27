<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\PaymentGatewayCategoryRoute;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Students\Models\Student;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function activateDemoOnlineGateway(string $code = 'gateway_1'): PaymentGateway
{
    $gw = PaymentGateway::query()->where('code', $code)->firstOrFail();
    $gw->update([
        'is_active' => true,
        'is_default' => $code === 'gateway_1',
        'allowed_methods' => PaymentGateway::METHOD_CARD_AND_WALLET,
        'credentials' => [
            'api_key' => 'live_api_test_1234',
            'secret_key' => 'live_sec_test_5678',
            'hmac_secret' => 'live_hmac_test_9999',
        ],
    ]);

    return $gw;
}

it('rejects arbitrary/tampered custom payment amounts with 422 and locks checkout to exact installment or invoice amount', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    activateDemoOnlineGateway('gateway_1');

    $parent = User::query()->where('email', 'parent@school.local')->firstOrFail();
    $child2 = Student::query()->where('student_number', 'STU-2026-002')->firstOrFail();
    $invoice = Invoice::query()->where('student_id', $child2->id)->where('outstanding_amount', '>', 0)->firstOrFail();
    $unpaidInstallment = Installment::query()
        ->whereHas('plan', fn ($q) => $q->where('invoice_id', $invoice->id))
        ->where('remaining_amount', '>', 0)
        ->orderBy('sequence_number')
        ->firstOrFail();

    // 1. Tampered partial amount on invoice (e.g., 1000 instead of 8000) -> 422
    $this->actingAs($parent)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $child2->id,
            'invoice_id' => $invoice->id,
            'amount' => 1000,
            'method' => 'card',
        ])
        ->assertUnprocessable();

    // 2. Tampered partial amount on installment (e.g., 500 instead of 4000) -> 422
    $this->actingAs($parent)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $child2->id,
            'installment_id' => $unpaidInstallment->id,
            'amount' => 500,
            'method' => 'card',
        ])
        ->assertUnprocessable();

    // 3. Valid installment checkout (no custom amount needed) charges exact 4,000.00
    $res = $this->actingAs($parent)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $child2->id,
            'installment_id' => $unpaidInstallment->id,
            'method' => 'card',
        ])
        ->assertOk()
        ->assertJsonPath('configured', true);

    $tx = PaymentTransaction::query()->where('reference', $res->json('reference'))->firstOrFail();
    expect((float) $tx->amount)->toBe((float) $unpaidInstallment->remaining_amount);
});

it('enforces Admin-controlled card_only, wallet_only, both, and per-invoice override policies on checkout', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $paymob = activateDemoOnlineGateway('gateway_1');

    $parent = User::query()->where('email', 'parent@school.local')->firstOrFail();
    $child2 = Student::query()->where('student_number', 'STU-2026-002')->firstOrFail();
    $invoice = Invoice::query()->where('student_id', $child2->id)->where('outstanding_amount', '>', 0)->firstOrFail();
    $tuitionCat = BillableCategory::query()->where('code', 'TUITION')->firstOrFail();

    // A. Category Route = card_only -> card succeeds, wallet rejected (422)
    PaymentGatewayCategoryRoute::query()->updateOrCreate(
        ['billable_category_id' => $tuitionCat->id],
        ['payment_gateway_id' => $paymob->id, 'allowed_online_methods' => 'card_only'],
    );

    $this->actingAs($parent)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $child2->id,
            'invoice_id' => $invoice->id,
            'method' => 'wallet',
        ])
        ->assertUnprocessable();

    $this->actingAs($parent)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $child2->id,
            'invoice_id' => $invoice->id,
            'method' => 'card',
        ])
        ->assertOk();

    // B. Category Route = wallet_only -> wallet succeeds, card rejected (422)
    PaymentGatewayCategoryRoute::query()->where('billable_category_id', $tuitionCat->id)
        ->update(['allowed_online_methods' => 'wallet_only']);

    $this->actingAs($parent)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $child2->id,
            'invoice_id' => $invoice->id,
            'method' => 'card',
        ])
        ->assertUnprocessable();

    $this->actingAs($parent)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $child2->id,
            'invoice_id' => $invoice->id,
            'method' => 'wallet',
        ])
        ->assertOk();

    // C. Per-Invoice override (card_only) takes precedence over Category Route (wallet_only)!
    $invoice->update(['allowed_online_methods' => 'card_only']);

    $this->actingAs($parent)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $child2->id,
            'invoice_id' => $invoice->id,
            'method' => 'wallet',
        ])
        ->assertUnprocessable();

    $this->actingAs($parent)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $child2->id,
            'invoice_id' => $invoice->id,
            'method' => 'card',
        ])
        ->assertOk();

    // D. Category Route = both (and invoice override cleared) -> both card & wallet succeed
    $invoice->update(['allowed_online_methods' => null]);
    PaymentGatewayCategoryRoute::query()->where('billable_category_id', $tuitionCat->id)
        ->update(['allowed_online_methods' => 'both']);

    $this->actingAs($parent)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $child2->id,
            'invoice_id' => $invoice->id,
            'method' => 'card',
        ])
        ->assertOk();

    $this->actingAs($parent)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $child2->id,
            'invoice_id' => $invoice->id,
            'method' => 'wallet',
        ])
        ->assertOk();
});
