<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Finance\Enums\CashDrawerStatus;
use App\Modules\Finance\Models\CashDrawerSession;
use App\Modules\Finance\Models\FinancialDocument;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function setupPhase8Context(): array
{
    Storage::fake('local');

    $profile = SchoolProfile::query()->create(['name_en' => 'Al-Noor Academy', 'name_ar' => 'أكاديمية النور', 'code' => 'NOOR']);
    SchoolModuleSetting::query()->updateOrCreate(['school_profile_id' => $profile->id, 'module_key' => 'finance'], ['is_enabled' => true]);
    $branch = Branch::query()->create([
        'school_profile_id' => $profile->id,
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'code' => 'MAIN',
        'status' => 'active',
        'is_default' => true,
    ]);

    $cashier = User::factory()->create(['name' => 'Salma Cashier']);
    $role = Role::findOrCreate('School Administrator', 'web');
    foreach (['finance.view', 'finance.payments.view', 'finance.payments.record'] as $perm) {
        Permission::findOrCreate($perm, 'web');
        $role->givePermissionTo($perm);
    }
    $cashier->assignRole($role);

    $drawer = CashDrawerSession::query()->create([
        'branch_id' => $branch->id,
        'cashier_user_id' => $cashier->id,
        'session_number' => 'CDR-TEST-001',
        'status' => CashDrawerStatus::Open,
        'opening_float' => '500.00',
        'expected_cash_total' => '500.00',
        'currency_code' => 'EGP',
        'opened_at' => now(),
    ]);

    $student = Student::query()->create([
        'student_number' => 'STU-800',
        'first_name' => 'Youssef',
        'father_full_name' => 'Tarek',
        'gender' => 'male',
        'status' => StudentStatus::Active,
    ]);

    return compact('cashier', 'branch', 'drawer', 'student');
}

test('Cash at School increments physical drawer and generates unified branded PDF receipt', function () {
    $ctx = setupPhase8Context();

    $this->actingAs($ctx['cashier'])
        ->post('/finance/payments/desk', [
            'student_id' => $ctx['student']->id,
            'branch_id' => $ctx['branch']->id,
            'channel' => 'cash_at_school',
            'amount' => '1500.00',
        ])
        ->assertRedirect()
        ->assertSessionHas('last_receipt_url');

    expect((string) $ctx['drawer']->fresh()->expected_cash_total)->toBe('2000.00');

    $doc = FinancialDocument::query()->latest('id')->firstOrFail();
    $html = view('pdf.finance.receipt', ['locale' => 'en', 'dir' => 'ltr', 'title' => 'Receipt', 'snapshot' => $doc->snapshot, 'document' => $doc])->render();
    expect($html)->toContain('Cash Payment at School');
    expect($html)->toContain('Salma Cashier');
});

test('POS Visa requires slip photo (422 without it), stores privately inline, does not inflate cash drawer, and renders POS receipt', function () {
    $ctx = setupPhase8Context();

    // Missing POS slip photo -> 422 validation error
    $this->actingAs($ctx['cashier'])
        ->postJson('/finance/payments/desk', [
            'student_id' => $ctx['student']->id,
            'branch_id' => $ctx['branch']->id,
            'channel' => 'pos_visa_at_school',
            'amount' => '2500.00',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('pos_receipt_photo');

    // Valid POS slip upload -> succeeds
    $file = UploadedFile::fake()->image('pos-slip.png', 200, 200);
    $this->actingAs($ctx['cashier'])
        ->post('/finance/payments/desk', [
            'student_id' => $ctx['student']->id,
            'branch_id' => $ctx['branch']->id,
            'channel' => 'pos_visa_at_school',
            'amount' => '2500.00',
            'pos_receipt_photo' => $file,
            'pos_reference_number' => 'POS-991122',
        ])
        ->assertRedirect()
        ->assertSessionHas('last_receipt_url');

    // Cash drawer physical total MUST remain 500.00 (not inflated by POS Visa!)
    expect((string) $ctx['drawer']->fresh()->expected_cash_total)->toBe('500.00');

    $tx = PaymentTransaction::query()->latest('id')->firstOrFail();
    expect($tx->pos_receipt_path)->not->toBeNull();
    Storage::disk('local')->assertExists($tx->pos_receipt_path);

    // Authorized inline preview works (Guardrail #4)
    $preview = $this->actingAs($ctx['cashier'])->get("/finance/payments/{$tx->id}/pos-slip")->assertOk();
    expect((string) $preview->headers->get('Content-Disposition'))->toContain('inline');

    // Unauthorized user gets 403
    $outsider = User::factory()->create();
    $this->actingAs($outsider)->get("/finance/payments/{$tx->id}/pos-slip")->assertForbidden();

    // Unified PDF receipt renders POS Visa channel + POS Ref + Archived indicator
    $doc = FinancialDocument::query()->latest('id')->firstOrFail();
    $html = view('pdf.finance.receipt', ['locale' => 'en', 'dir' => 'ltr', 'title' => 'Receipt', 'snapshot' => $doc->snapshot, 'document' => $doc])->render();
    expect($html)->toContain('Visa Payment via School POS Machine');
    expect($html)->toContain('POS-991122');
    expect($html)->toContain('POS Machine Slip Archived');
});
