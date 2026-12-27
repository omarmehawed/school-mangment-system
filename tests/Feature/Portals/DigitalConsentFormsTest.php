<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\StudentAffairs\Models\ConsentForm;
use App\Modules\StudentAffairs\Models\ConsentFormResponse;
use App\Modules\Students\Models\Student;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows Admin to create, publish, edit, remind, and delete Digital Consent Forms with actor attribution', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    $this->actingAs($admin)->get('/consent-forms')->assertOk()->assertInertia(fn ($p) => $p->component('consent-forms/index'));

    $this->actingAs($admin)->post('/consent-forms', [
        'title_en' => 'Sports Day Authorization',
        'title_ar' => 'إقرار اليوم الرياضي',
        'body_en' => 'Authorization for student participation in Sports Day.',
        'body_ar' => 'موافقة على مشاركة الطالب في اليوم الرياضي.',
        'response_mode' => 'approve_or_decline',
        'target_scope' => 'all_school',
        'publish_now' => true,
    ])->assertRedirect();

    $form = ConsentForm::query()->where('title_en', 'Sports Day Authorization')->firstOrFail();
    expect($form->status)->toBe('published')
        ->and($form->created_by)->toBe($admin->id)
        ->and(ConsentFormResponse::query()->where('consent_form_id', $form->id)->count())->toBeGreaterThanOrEqual(2);

    $this->actingAs($admin)->get("/consent-forms/{$form->id}")->assertOk()->assertInertia(fn ($p) => $p->component('consent-forms/show'));
    $this->actingAs($admin)->post("/consent-forms/{$form->id}/remind")->assertRedirect();

    $this->actingAs($admin)->patch("/consent-forms/{$form->id}", ['title_en' => 'Updated Sports Day Consent'])->assertRedirect();
    expect($form->fresh()->updated_by)->toBe($admin->id);

    $this->actingAs($admin)->delete("/consent-forms/{$form->id}")->assertRedirect();
    expect($form->fresh()->deleted_by)->toBe($admin->id);
});

it('allows Parent to sign a pending consent with base64 PNG, rejects empty signature & IDOR, prevents re-signing, and serves PDF + public verification', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $parent = User::query()->where('email', 'parent@school.local')->firstOrFail();
    $otherUser = User::factory()->create(['status' => 'active']);
    $otherUser->assignRole('Parent');

    $child2 = Student::query()->where('student_number', 'STU-2026-002')->firstOrFail();
    $child2->update(['is_platform_suspended' => false]);

    $form = ConsentForm::query()->where('title_en', 'Annual Science Museum Field Trip Consent')->firstOrFail();
    $pendingResp = ConsentFormResponse::query()
        ->where('consent_form_id', $form->id)
        ->where('student_id', $child2->id)
        ->firstOrFail();

    $this->actingAs($parent)->get('/portal/parent/consents')->assertOk()->assertInertia(fn ($p) => $p->component('portals/parent/consents'));

    $validSig = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAYAAACNMs+9AAAAFUlEQVR42mNk+M9Qz0AEYBxVSF+FAP5FDvcfRYWgAAAAAElFTkSuQmCC';

    // 1. IDOR check: unrelated parent gets 403
    $this->actingAs($otherUser)
        ->post("/portal/parent/consents/{$pendingResp->id}/sign", [
            'decision' => 'approved',
            'signature' => $validSig,
        ])
        ->assertForbidden();

    // 2. Empty / invalid signature rejected (validation error)
    $this->actingAs($parent)
        ->post("/portal/parent/consents/{$pendingResp->id}/sign", [
            'decision' => 'approved',
            'signature' => '',
        ])
        ->assertSessionHasErrors(['signature']);

    // 3. Valid signature saves image, locks response, generates verification code
    $this->actingAs($parent)
        ->post("/portal/parent/consents/{$pendingResp->id}/sign", [
            'decision' => 'approved',
            'signature' => $validSig,
            'notes' => 'Signed via touch pad',
        ])
        ->assertRedirect();

    $pendingResp->refresh();
    expect($pendingResp->decision)->toBe('approved')
        ->and($pendingResp->signed_at)->not->toBeNull()
        ->and($pendingResp->verification_code)->not->toBeNull()
        ->and($pendingResp->signature_path)->not->toBeNull();

    // 4. Re-signing already signed consent is blocked
    $this->actingAs($parent)
        ->post("/portal/parent/consents/{$pendingResp->id}/sign", [
            'decision' => 'declined',
            'signature' => $validSig,
        ])
        ->assertSessionHasErrors(['decision']);

    // 5. Public non-sensitive QR verification page works and never exposes phone/national_id
    $this->get("/consents/verify/{$pendingResp->verification_code}")
        ->assertOk()
        ->assertSee($pendingResp->verification_code)
        ->assertDontSee('31508200105678');

    // 6. Signed PDF downloads with application/pdf
    $this->actingAs($parent)
        ->get("/portal/parent/consents/{$pendingResp->id}/pdf")
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});
