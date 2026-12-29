<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Portals\Enums\GuardianAbility;
use App\Modules\Portals\Policies\GuardianAccessPolicy;
use App\Modules\Portals\Services\PortalAccessService;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\RolesAndPermissionsSeeder;

/**
 * P0-7: Unified Guardian Authorization across GuardianAccessPolicy, Student::scopeVisibleToGuardianUser,
 * PortalAccessService, and ParentCheckoutController.
 */
function buildGuardianLinkFixture(array $linkOverrides = [], array $userOverrides = []): array
{
    $school = SchoolProfile::query()->firstOrCreate(
        ['code' => 'P07-SCH'],
        ['name_en' => 'P07 School', 'name_ar' => 'مدرسة P07']
    );
    SchoolModuleSetting::query()->updateOrCreate(
        ['school_profile_id' => $school->id, 'module_key' => 'finance'],
        ['is_enabled' => true]
    );

    $user = User::factory()->create(array_merge([
        'status' => 'active',
        'email_verified_at' => now(),
    ], $userOverrides));
    $user->assignRole('Parent');

    $guardian = Guardian::query()->create([
        'user_id' => $user->id,
        'first_name' => 'Parent',
        'last_name' => 'Test',
        'first_name_en' => 'Parent',
        'last_name_en' => 'Test',
        'first_name_ar' => 'ولي',
        'last_name_ar' => 'أمر',
        'primary_phone' => '010'.random_int(10000000, 99999999),
    ]);

    $student = Student::query()->create([
        'student_number' => 'P07-STU-'.random_int(10000, 99999),
        'first_name' => 'Child',
        'last_name' => 'Test',
        'first_name_en' => 'Child',
        'last_name_en' => 'Test',
        'first_name_ar' => 'طالب',
        'last_name_ar' => 'اختبار',
    ]);

    $link = StudentGuardian::query()->create(array_merge([
        'student_id' => $student->id,
        'guardian_id' => $guardian->id,
        'relationship_type' => 'father',
        'is_primary_contact' => true,
        'portal_access_blocked' => false,
        'can_view_academic' => true,
        'can_view_financial' => true,
        'is_financial_responsible' => true,
        'can_receive_school_communications' => true,
        'effective_from' => null,
        'effective_to' => null,
    ], $linkOverrides));

    return compact('user', 'guardian', 'student', 'link');
}

it('enforces portal_access_blocked, effective_from, effective_to, and ability flags identically across scope and service', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    $policy = app(GuardianAccessPolicy::class);
    $portalAccess = app(PortalAccessService::class);

    // 1. Blocked link -> denied everywhere (including Student::scopeVisibleToGuardianUser and checkout!)
    $blocked = buildGuardianLinkFixture(['portal_access_blocked' => true]);
    expect($policy->canAccess($blocked['user'], $blocked['student'], GuardianAbility::Any))->toBeFalse();
    expect($policy->canAccess($blocked['user'], $blocked['student'], GuardianAbility::Financial))->toBeFalse();
    expect(Student::query()->visibleToGuardianUser($blocked['user'], 'can_view_financial')->whereKey($blocked['student']->id)->exists())->toBeFalse();
    expect($portalAccess->unblockedGuardianLinks($blocked['guardian']))->toHaveCount(0);

    $this->actingAs($blocked['user'])
        ->postJson(route('portal.parent.payments.checkout'), ['student_id' => $blocked['student']->id, 'method' => 'card'])
        ->assertForbidden();

    // 2. Future effective_from -> denied everywhere
    $future = buildGuardianLinkFixture(['effective_from' => now()->addDays(5)->toDateString()]);
    expect($policy->canAccess($future['user'], $future['student'], GuardianAbility::Any))->toBeFalse();
    expect(Student::query()->visibleToGuardianUser($future['user'])->whereKey($future['student']->id)->exists())->toBeFalse();
    expect($portalAccess->unblockedGuardianLinks($future['guardian']))->toHaveCount(0);

    // 3. Past effective_to -> denied everywhere
    $expired = buildGuardianLinkFixture(['effective_to' => now()->subDays(2)->toDateString()]);
    expect($policy->canAccess($expired['user'], $expired['student'], GuardianAbility::Any))->toBeFalse();
    expect(Student::query()->visibleToGuardianUser($expired['user'])->whereKey($expired['student']->id)->exists())->toBeFalse();

    // 4. Future effective_to -> allowed (previously broken by whereNull('effective_to')!)
    $activeWindow = buildGuardianLinkFixture([
        'effective_from' => now()->subDays(5)->toDateString(),
        'effective_to' => now()->addDays(30)->toDateString(),
    ]);
    expect($policy->canAccess($activeWindow['user'], $activeWindow['student'], GuardianAbility::Financial))->toBeTrue();
    expect(Student::query()->visibleToGuardianUser($activeWindow['user'], 'can_view_financial')->whereKey($activeWindow['student']->id)->exists())->toBeTrue();

    // 5. can_view_financial=false and is_financial_responsible=false -> academic OK, financial & checkout 403
    $noFinance = buildGuardianLinkFixture([
        'can_view_academic' => true,
        'can_view_financial' => false,
        'is_financial_responsible' => false,
    ]);
    expect($policy->canAccess($noFinance['user'], $noFinance['student'], GuardianAbility::Academic))->toBeTrue();
    expect($policy->canAccess($noFinance['user'], $noFinance['student'], GuardianAbility::Financial))->toBeFalse();
    expect($policy->canAccess($noFinance['user'], $noFinance['student'], GuardianAbility::Pay))->toBeFalse();
    $this->actingAs($noFinance['user'])
        ->postJson(route('portal.parent.payments.checkout'), ['student_id' => $noFinance['student']->id, 'method' => 'card'])
        ->assertForbidden();

    // 6. can_view_academic=false -> financial OK, academic denied
    $noAcademic = buildGuardianLinkFixture([
        'can_view_academic' => false,
        'can_view_financial' => true,
    ]);
    expect($policy->canAccess($noAcademic['user'], $noAcademic['student'], GuardianAbility::Academic))->toBeFalse();
    expect($policy->canAccess($noAcademic['user'], $noAcademic['student'], GuardianAbility::Financial))->toBeTrue();

    // 7. Inactive guardian user -> denied everywhere
    $inactive = buildGuardianLinkFixture([], ['status' => 'suspended']);
    expect($policy->canAccess($inactive['user'], $inactive['student'], GuardianAbility::Any))->toBeFalse();
    expect(Student::query()->visibleToGuardianUser($inactive['user'])->whereKey($inactive['student']->id)->exists())->toBeFalse();
});
