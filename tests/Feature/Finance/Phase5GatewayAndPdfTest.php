<?php

use App\Models\User;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Models\Role;
use App\Modules\Finance\Enums\PaymentAttemptStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\PaymentAttempt;
use App\Modules\Finance\Models\PaymentEvent;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\PaymentGatewayCategoryRoute;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Services\PaymentGatewayRouterService;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentGuardian;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

test('encrypted gateway credentials are masked in UI and preserved on partial updates', function () {
    $school = SchoolProfile::query()->create(['name_en' => 'Pay School', 'name_ar' => 'مدرسة', 'code' => 'PAYS']);
    SchoolModuleSetting::query()->create(['school_profile_id' => $school->id, 'module_key' => 'finance', 'is_enabled' => true]);

    $adminRole = Role::firstOrCreate(['name' => Role::SCHOOL_ADMINISTRATOR, 'guard_name' => 'web'], ['scope' => AuthorizationScope::SchoolWide, 'is_active' => true]);
    $adminRole->givePermissionTo(Permission::firstOrCreate(['name' => 'finance.settings.manage', 'guard_name' => 'web']));
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);

    PaymentGateway::ensureDefaultsExist();
    $paymob = PaymentGateway::query()->where('code', 'gateway_1')->firstOrFail();

    // 1. Save live credentials
    $this->actingAs($admin)
        ->patch("/finance/gateways/{$paymob->id}", [
            'is_active' => true,
            'is_default' => true,
            'allowed_methods' => 'card_and_wallet',
            'credentials' => [
                'api_key' => 'pm_live_key_987654321',
                'secret_key' => 'pm_secret_abcdef1234',
                'hmac_secret' => 'hmac_super_secret_5678',
            ],
        ])
        ->assertRedirect();

    $paymob->refresh();
    expect($paymob->hasLiveCredentials())->toBeTrue();
    expect($paymob->maskedCredentials()['api_key'])->toBe('••••4321');
    expect($paymob->maskedCredentials()['hmac_secret'])->toBe('••••5678');

    // Verify raw DB column is encrypted (not plaintext)
    $rawDbValue = DB::table('payment_gateways')->where('id', $paymob->id)->value('credentials');
    expect((string) $rawDbValue)->not->toContain('pm_live_key_987654321');

    // 2. Partial update submitting masked/empty fields must PRESERVE existing encrypted secrets
    $this->actingAs($admin)
        ->patch("/finance/gateways/{$paymob->id}", [
            'is_active' => true,
            'is_default' => true,
            'allowed_methods' => 'card_only',
            'credentials' => [
                'api_key' => '••••4321',
                'secret_key' => '',
                'hmac_secret' => '••••5678',
            ],
        ])
        ->assertRedirect();

    $paymob->refresh();
    expect($paymob->allowed_methods)->toBe('card_only');
    expect($paymob->credentials['api_key'])->toBe('pm_live_key_987654321');
    expect($paymob->credentials['secret_key'])->toBe('pm_secret_abcdef1234');
    expect($paymob->credentials['hmac_secret'])->toBe('hmac_super_secret_5678');
});

test('multi-gateway category router resolves mapped categories and falls back cleanly on mixed-category invoices', function () {
    config()->set('finance.gateways', [
        'gateway_1' => ['key' => 'gateway_1', 'enabled' => true, 'is_default' => true, 'name' => 'Gateway 1', 'driver' => 'generic_http'],
        'gateway_2' => ['key' => 'gateway_2', 'enabled' => true, 'is_default' => false, 'name' => 'Gateway 2', 'driver' => 'generic_http'],
        'gateway_3' => ['key' => 'gateway_3', 'enabled' => true, 'is_default' => false, 'name' => 'Gateway 3', 'driver' => 'generic_http'],
    ]);
    PaymentGateway::ensureDefaultsExist();
    $gw1 = PaymentGateway::query()->where('code', 'gateway_1')->firstOrFail();
    $gw2 = PaymentGateway::query()->where('code', 'gateway_2')->firstOrFail();
    $gw3 = PaymentGateway::query()->where('code', 'gateway_3')->firstOrFail();

    $gw1->update(['is_active' => true, 'is_default' => true]);
    $gw2->update(['is_active' => true, 'is_default' => false]);
    $gw3->update(['is_active' => true, 'is_default' => false]);

    $tuitionCat = BillableCategory::query()->create(['code' => 'TUIT', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات', 'category_type' => 'tuition']);
    $tripsCat = BillableCategory::query()->create(['code' => 'TRIP', 'name_en' => 'Trips', 'name_ar' => 'رحلات', 'category_type' => 'activity']);

    PaymentGatewayCategoryRoute::query()->create(['billable_category_id' => $tuitionCat->id, 'payment_gateway_id' => $gw2->id]);
    PaymentGatewayCategoryRoute::query()->create(['billable_category_id' => $tripsCat->id, 'payment_gateway_id' => $gw3->id]);

    $router = app(PaymentGatewayRouterService::class);

    // Single category -> mapped gateway
    expect($router->resolveForCategoryIds([$tuitionCat->id])?->code)->toBe('gateway_2');
    expect($router->resolveForCategoryIds([$tripsCat->id])?->code)->toBe('gateway_3');

    // Mixed categories -> deterministic fallback to default gateway (gateway_1)
    expect($router->resolveForCategoryIds([$tuitionCat->id, $tripsCat->id])?->code)->toBe('gateway_1');
});

test('parent checkout enforces IDOR protection, graceful unconfigured notice, and fail-closed idempotent webhooks', function () {
    $school = SchoolProfile::query()->create(['name_en' => 'WH School', 'name_ar' => 'مدرسة', 'code' => 'WHS']);
    SchoolModuleSetting::query()->create(['school_profile_id' => $school->id, 'module_key' => 'finance', 'is_enabled' => true]);
    $branch = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'WHM', 'status' => 'active']);

    $parentRole = Role::firstOrCreate(['name' => 'Parent', 'guard_name' => 'web']);
    $parentRole->givePermissionTo(Permission::firstOrCreate(['name' => 'portal.parent.access', 'guard_name' => 'web']));

    $parentUser = User::factory()->create();
    $parentUser->assignRole($parentRole);
    $otherParentUser = User::factory()->create();
    $otherParentUser->assignRole($parentRole);

    $student = Student::query()->create(['student_number' => 'WH-STU-1', 'first_name' => 'Nour', 'father_full_name' => 'Adel', 'gender' => 'female', 'status' => 'active']);
    \App\Modules\Finance\Models\StudentFinancialAccount::query()->create([
        'student_id' => $student->id,
        'branch_id' => $branch->id,
        'account_number' => 'SFA-WH-1',
        'currency_code' => 'EGP',
        'total_charged' => '1500.00',
        'balance' => '1500.00',
        'status' => 'active',
    ]);
    $guardian = Guardian::query()->create(['user_id' => $parentUser->id, 'first_name_en' => 'Adel', 'last_name_en' => 'Said', 'primary_phone' => '01012345678']);
    StudentGuardian::query()->create([
        'student_id' => $student->id,
        'guardian_id' => $guardian->id,
        'relationship_type' => 'father',
        'is_primary_contact' => true,
        'can_view_financial' => true,
        'can_receive_school_communications' => true,
    ]);

    PaymentGateway::ensureDefaultsExist();
    $paymob = PaymentGateway::query()->where('code', 'gateway_1')->firstOrFail();

    // 1. Unrelated parent gets 403 (No IDOR)
    $this->actingAs($otherParentUser)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $student->id,
            'amount' => 1500,
            'method' => 'card',
        ])
        ->assertForbidden();

    // 2. Graceful 422 when gateway credentials are not configured yet
    $this->actingAs($parentUser)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $student->id,
            'amount' => 1500,
            'method' => 'card',
        ])
        ->assertStatus(422)
        ->assertJsonPath('configured', false);

    // 3. Configure live credentials & initiate real checkout
    $paymob->update([
        'is_active' => true,
        'is_default' => true,
        'allowed_methods' => 'card_and_wallet',
        'credentials' => [
            'api_key' => 'live_key_1234',
            'secret_key' => 'live_secret_5678',
            'hmac_secret' => 'webhook_secret_xyz',
        ],
    ]);

    $checkoutRes = $this->actingAs($parentUser)
        ->postJson('/portal/parent/payments/checkout', [
            'student_id' => $student->id,
            'amount' => 1500,
            'method' => 'wallet',
        ])
        ->assertOk()
        ->assertJsonPath('configured', true)
        ->assertJsonPath('gateway_code', 'gateway_1');

    $attemptId = $checkoutRes->json('attempt_id');
    $reference = $checkoutRes->json('reference');

    // Unrelated parent CANNOT poll attempt status (403)
    $this->actingAs($otherParentUser)
        ->getJson("/portal/parent/payments/attempts/{$attemptId}/status")
        ->assertForbidden();

    // 4. Webhook fails closed on invalid signature (401)
    $this->postJson('/webhooks/payments/gateway_1', [
        'event_id' => 'evt_001',
        'reference' => $reference,
        'status' => 'succeeded',
        'amount' => '1500.00',
    ], ['X-Gateway-Signature' => 'invalid_sig'])
        ->assertStatus(401);

    // 5. Valid signed webhook processes & updates attempt + transaction
    $sig = hash_hmac('sha256', "{$reference}|succeeded|1500.00", 'webhook_secret_xyz');
    $this->postJson('/webhooks/payments/gateway_1', [
        'event_id' => 'evt_001',
        'reference' => $reference,
        'provider_reference' => 'PM-TX-999',
        'status' => 'succeeded',
        'amount' => '1500.00',
    ], ['X-Gateway-Signature' => $sig])
        ->assertOk()
        ->assertJsonPath('status', 'processed');

    expect(PaymentAttempt::query()->findOrFail($attemptId)->status)->toBe(PaymentAttemptStatus::Completed);
    expect(PaymentTransaction::query()->where('reference', $reference)->firstOrFail()->status)->toBe(PaymentStatus::Succeeded);

    // 6. Duplicate webhook with same event_id is ignored idempotently
    $this->postJson('/webhooks/payments/gateway_1', [
        'event_id' => 'evt_001',
        'reference' => $reference,
        'status' => 'succeeded',
        'amount' => '1500.00',
    ], ['X-Gateway-Signature' => $sig])
        ->assertOk()
        ->assertJsonPath('status', 'duplicate_ignored');

    expect(PaymentEvent::query()->where('external_event_id', 'evt_001')->count())->toBe(1);
});

test('branded finance PDF templates render cleanly in English LTR and Arabic RTL', function () {
    SchoolProfile::query()->create(['name_en' => 'Al-Noor Academy', 'name_ar' => 'أكاديمية النور', 'code' => 'NOOR']);

    $receiptHtml = view('pdf.finance.receipt', [
        'locale' => 'ar',
        'dir' => 'rtl',
        'title' => 'إيصال سداد',
        'snapshot' => [
            'document_number' => 'RCP-2026-0001',
            'reference' => 'PAY-2026-001',
            'amount' => '2500.00',
            'currency_code' => 'EGP',
            'payment_channel' => 'parent_portal_wallet',
            'gateway_code' => 'paymob',
            'student_name' => 'يوسف طارق',
            'account_number' => 'ACC-001',
            'confirmed_at' => '2026-12-26 12:00',
            'allocations' => [],
        ],
    ])->render();

    expect($receiptHtml)->toContain('dir="rtl"');
    expect($receiptHtml)->toContain('RCP-2026-0001');
    expect($receiptHtml)->toContain('بوابة ولي الأمر — محفظة إلكترونية');
    expect($receiptHtml)->toContain('svg');

    $invoiceHtml = view('pdf.finance.invoice', [
        'locale' => 'en',
        'dir' => 'ltr',
        'title' => 'Invoice',
        'snapshot' => [
            'document_number' => 'INV-2026-0001',
            'invoice_number' => 'INV-001',
            'status' => 'issued',
            'student_name' => 'Youssef Tarek',
            'subtotal' => '5000.00',
            'discount_total' => '500.00',
            'total_amount' => '4500.00',
            'paid_amount' => '2500.00',
            'outstanding_amount' => '2000.00',
            'currency_code' => 'EGP',
            'items' => [],
        ],
    ])->render();

    expect($invoiceHtml)->toContain('INV-2026-0001');
    expect($invoiceHtml)->toContain('Remaining Balance');

    $statementHtml = view('pdf.finance.statement', [
        'locale' => 'en',
        'dir' => 'ltr',
        'title' => 'Account Statement',
        'snapshot' => [
            'document_number' => 'STM-2026-0001',
            'student_name' => 'Youssef Tarek',
            'account_number' => 'ACC-001',
            'currency_code' => 'EGP',
            'summary' => ['total_charged' => '5000.00', 'total_paid' => '2500.00', 'balance' => '2500.00'],
            'entries' => [],
        ],
    ])->render();
    expect($statementHtml)->toContain('Al-Noor Academy');

    $refundHtml = view('pdf.finance.refund-note', [
        'locale' => 'ar',
        'dir' => 'rtl',
        'title' => 'إشعار استرداد',
        'snapshot' => [
            'document_number' => 'RFD-2026-0001',
            'student_name' => 'يوسف طارق',
            'amount' => '500.00',
            'currency_code' => 'EGP',
            'reason' => 'انسحاب من الرحلة',
        ],
    ])->render();
    expect($refundHtml)->toContain('dir="rtl"');
    expect($refundHtml)->toContain('أكاديمية النور');
});

test('login response discards incompatible cross-portal intended URLs to prevent 403 errors', function () {
    $admin = User::factory()->create(['password' => bcrypt('Password123!')]);
    $admin->assignRole(Role::findOrCreate('School Administrator', 'web'));

    $response = $this->withSession(['url.intended' => 'http://127.0.0.1:8000/portal/student/home'])
        ->post('/login', [
            'email' => $admin->email,
            'password' => 'Password123!',
        ]);

    $response->assertRedirect(route('dashboard'));
});
