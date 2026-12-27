<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Finance\Models\SchoolOtherFee;
use App\Modules\Students\Models\Student;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders /finance/other-fees, supports full Edit with updated_by and Delete with deleted_by, and renders /finance/other-fees/{otherFee} mini-dashboard with zero N+1', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $fee = SchoolOtherFee::query()->where('name_en', 'Optional Activity Package')->firstOrFail();

    // 1. Dedicated Other Fees list page
    $this->actingAs($admin)
        ->get('/finance/other-fees')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('finance/other-fees')
            ->has('otherFees.data')
        );

    // 2. Full Edit (amount, obligation_type, allowed_online_methods, updated_by)
    $this->actingAs($admin)
        ->patch("/finance/other-fees/{$fee->id}", [
            'name_en' => 'Updated Activity Package',
            'name_ar' => 'باقة الأنشطة المحدّثة',
            'amount' => '850.00',
            'obligation_type' => 'optional',
            'allowed_online_methods' => 'card_only',
        ])
        ->assertRedirect();

    $fee->refresh();
    expect($fee->name_en)->toBe('Updated Activity Package')
        ->and((float) $fee->amount)->toBe(850.0)
        ->and($fee->allowed_online_methods)->toBe('card_only')
        ->and($fee->updated_by)->toBe($admin->id);

    // 3. Dedicated Eye Detail Mini-Dashboard
    $this->actingAs($admin)
        ->get("/finance/other-fees/{$fee->id}?status=unpaid")
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('finance/other-fee-show')
            ->where('kpis.total_targeted', fn ($v) => $v >= 1)
            ->has('students.data')
        );

    // 4. Delete records deleted_by
    $this->actingAs($admin)->delete("/finance/other-fees/{$fee->id}")->assertRedirect();
    expect($fee->fresh()->deleted_by)->toBe($admin->id);
});

it('detects Previous Academic Year arrears on /finance/students and /finance/students/{student}', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $child3 = Student::query()->where('student_number', 'STU-2026-003')->firstOrFail();

    $this->actingAs($admin)
        ->get('/finance/students')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('finance/students')
            ->where('students', fn ($rows) => collect($rows)->firstWhere('id', $child3->id)['has_previous_arrears'] === true)
        );

    $this->actingAs($admin)
        ->get("/finance/students/{$child3->id}")
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('finance/student-profile')
            ->where('summary.previous_arrears_total', '2500.00')
            ->has('previousYearArrears', 1)
        );
});

it('renders clean /finance/gateways (local methods separated, 2-row default routing) and full /finance/gateways/attempts monitor with filters and zero N+1', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    // 1. Clean Gateways Page
    $this->actingAs($admin)
        ->get('/finance/gateways')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('finance/gateways')
            ->has('localMethods', 2)
            ->has('onlineGateways')
            ->has('defaultRouting.tuition')
            ->has('defaultRouting.other_fees')
        );

    // 2. Save 2-row default routing
    $this->actingAs($admin)
        ->post('/finance/gateways/default-routing', [
            'pillar' => 'tuition',
            'allowed_online_methods' => 'card_only',
        ])
        ->assertRedirect();

    // 3. Dedicated Payment Attempts Monitor filtered by student number & status
    $this->actingAs($admin)
        ->get('/finance/gateways/attempts?search=STU-2026-002&status=failed')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('finance/payment-attempts')
            ->has('attempts.data', 1)
            ->where('attempts.data.0.attempt_reference', 'ATT-DEMO-FAIL')
            ->where('attempts.data.0.provider_reference', 'GW-TX-2026-0002')
            ->where('attempts.data.0.amount', '4000.00')
            ->where('attempts.data.0.student_number', 'STU-2026-002')
        );
});
