<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\SchoolOtherFee;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\EnvPaymentGatewaySyncService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Students\Models\Student;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('dynamically loads unlimited gateways from config/env with zero hardcoded brand names', function (): void {
    config()->set('finance.gateways', [
        'gw_a' => ['key' => 'gw_a', 'enabled' => true, 'name' => 'Gateway Alpha', 'driver' => 'generic_http'],
        'gw_b' => ['key' => 'gw_b', 'enabled' => true, 'name' => 'Gateway Beta', 'driver' => 'generic_http'],
        'gw_c' => ['key' => 'gw_c', 'enabled' => true, 'name' => 'Gateway Gamma', 'driver' => 'custom_driver'],
        'gw_d' => ['key' => 'gw_d', 'enabled' => true, 'name' => 'Gateway Delta', 'driver' => 'generic_http'],
        'gw_e' => ['key' => 'gw_e', 'enabled' => true, 'name' => 'Gateway Epsilon', 'driver' => 'generic_http'],
    ]);

    $sync = app(EnvPaymentGatewaySyncService::class);
    $gateways = $sync->configuredOnlineGateways();

    expect($gateways)->toHaveCount(5)
        ->and($gateways->pluck('name_en')->all())->toEqual([
            'Gateway Alpha',
            'Gateway Beta',
            'Gateway Gamma',
            'Gateway Delta',
            'Gateway Epsilon',
        ]);
});

it('executes all 3 pillars: Tuition assignment, Flexible Installments with early payment, Mandatory/Optional Other Fees, and Quick Discount', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);

    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $parent = User::query()->where('email', 'parent@school.local')->firstOrFail();
    $year = AcademicYear::query()->firstOrFail();
    $child2 = Student::query()->where('student_number', 'STU-2026-002')->firstOrFail();
    $child3 = Student::query()->where('student_number', 'STU-2026-003')->firstOrFail();

    // Activate dynamic online gateway for checkout verification
    $gw = PaymentGateway::query()->where('provider_type', 'online')->firstOrFail();
    $gw->update([
        'is_active' => true,
        'is_default' => true,
        'credentials' => ['api_key' => 'k_1234', 'secret_key' => 's_5678', 'hmac_secret' => 'h_9999'],
    ]);

    // 1. Pillar 1: Set Tuition Fees for Specific Student (Child 3 -> 15,000 EGP, no class selector!)
    $this->actingAs($admin)
        ->post('/finance/pillars/tuition', [
            'academic_year_id' => $year->id,
            'target_scope' => 'specific_students',
            'student_ids' => [$child3->id],
            'custom_amount' => 15000,
            'payment_gateway_id' => $gw->id,
            'allowed_online_methods' => 'both',
        ])
        ->assertRedirect();

    $acc3 = StudentFinancialAccount::query()->where('student_id', $child3->id)->firstOrFail();
    expect((float) $acc3->balance)->toBe(15000.0);

    // 2. Pillar 2: Create Flexible 3-Stage Installments for Child 3 + verify Parent EARLY payment on Stage 3!
    $this->actingAs($admin)
        ->post('/finance/pillars/installments', [
            'academic_year_id' => $year->id,
            'student_ids' => [$child3->id],
            'stages' => [
                ['label' => 'Stage 1', 'amount' => 5000, 'due_date' => now()->addDays(10)->toDateString()],
                ['label' => 'Stage 2', 'amount' => 5000, 'due_date' => now()->addDays(40)->toDateString()],
                ['label' => 'Stage 3', 'amount' => 5000, 'due_date' => now()->addDays(70)->toDateString()],
            ],
            'payment_gateway_id' => $gw->id,
            'allowed_online_methods' => 'both',
        ])
        ->assertRedirect();

    $futureStage3 = Installment::query()
        ->whereHas('plan', fn ($q) => $q->where('student_financial_account_id', $acc3->id))
        ->where('sequence_number', 3)
        ->firstOrFail();

    // Parent pays future Stage 3 EARLY (locked exact 5,000 EGP) -> succeeds!
    $this->actingAs($parent)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $child3->id,
            'installment_id' => $futureStage3->id,
            'method' => 'card',
        ])
        ->assertOk()
        ->assertJsonPath('configured', true);

    // 3. Pillar 3: Mandatory Other Fee adds to debt; Optional Other Fee does NOT add debt & hides after expiry!
    $this->actingAs($admin)
        ->post('/finance/pillars/other-fees', [
            'academic_year_id' => $year->id,
            'name_en' => 'Lab Kit Fee',
            'name_ar' => 'رسوم معمل',
            'amount' => 1000,
            'obligation_type' => 'mandatory',
            'target_scope' => 'specific_students',
            'target_ids' => [$child3->id],
            'payment_gateway_id' => $gw->id,
            'allowed_online_methods' => 'card_only',
        ])
        ->assertRedirect();

    expect((float) $acc3->fresh()->balance)->toBe(16000.0);

    // Active Optional Fee (future expires_at) -> does NOT increase balance until parent pays!
    $this->actingAs($admin)
        ->post('/finance/pillars/other-fees', [
            'academic_year_id' => $year->id,
            'name_en' => 'Optional Workshop',
            'name_ar' => 'ورشة اختيارية',
            'amount' => 750,
            'obligation_type' => 'optional',
            'expires_at' => now()->addDays(14)->toDateString(),
            'target_scope' => 'specific_students',
            'target_ids' => [$child3->id],
            'payment_gateway_id' => $gw->id,
            'allowed_online_methods' => 'wallet_only',
        ])
        ->assertRedirect();

    expect((float) $acc3->fresh()->balance)->toBe(16000.0);

    $optionalFee = SchoolOtherFee::query()->where('name_en', 'Optional Workshop')->firstOrFail();
    expect($optionalFee->created_by)->toBe($admin->id);

    // Parent pays Optional Fee -> atomically materializes invoice & initiates checkout!
    $this->actingAs($parent)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $child3->id,
            'other_fee_id' => $optionalFee->id,
            'method' => 'wallet',
        ])
        ->assertOk();

    expect(Invoice::query()->where('student_id', $child3->id)->where('school_other_fee_id', $optionalFee->id)->exists())
        ->toBeTrue();

    // Expired Optional Fee -> rejected with 422!
    $expiredFee = SchoolOtherFee::query()->create([
        'academic_year_id' => $year->id,
        'name_en' => 'Expired Event',
        'name_ar' => 'فعالية منتهية',
        'amount' => '500.00',
        'currency_code' => 'EGP',
        'obligation_type' => 'optional',
        'expires_at' => now()->subDay(),
        'target_scope' => 'all_grades',
        'created_by' => $admin->id,
    ]);

    $this->actingAs($parent)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $child3->id,
            'other_fee_id' => $expiredFee->id,
            'method' => 'card',
        ])
        ->assertUnprocessable();

    // 4. Quick Discount on Child 2 recalculates balance + remaining installments!
    $beforeBalance = (float) StudentFinancialAccount::query()->where('student_id', $child2->id)->firstOrFail()->balance;
    $this->actingAs($admin)
        ->post("/finance/students/{$child2->id}/quick-discount", [
            'discount_type' => 'fixed',
            'value' => 1000,
            'reason' => 'Merit discount',
        ])
        ->assertRedirect();

    $afterBalance = (float) StudentFinancialAccount::query()->where('student_id', $child2->id)->firstOrFail()->balance;
    expect($afterBalance)->toBe($beforeBalance - 1000.0);

    // 5. Delete Other Fee records deleted_by
    $this->actingAs($admin)
        ->delete("/finance/pillars/other-fees/{$optionalFee->id}")
        ->assertRedirect();
    expect(SchoolOtherFee::withTrashed()->find($optionalFee->id)?->deleted_by)->toBe($admin->id);
});
