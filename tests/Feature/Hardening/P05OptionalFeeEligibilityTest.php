<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Finance\Models\SchoolOtherFee;
use App\Modules\Finance\Services\OptionalFeeEligibilityService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\RolesAndPermissionsSeeder;

/**
 * P0-5: Server-side OptionalFeeEligibilityService enforced both at listing and at ParentCheckoutController::initiate.
 */
it('rejects optional fees belonging to another grade, another branch, a sibling, or expired at checkout', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $school = SchoolProfile::query()->create(['name_en' => 'Opt School', 'name_ar' => 'مدرسة', 'code' => 'OPT-SCH']);
    SchoolModuleSetting::query()->updateOrCreate(
        ['school_profile_id' => $school->id, 'module_key' => 'finance'],
        ['is_enabled' => true]
    );
    $branchA = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Branch A', 'name_ar' => 'أ', 'code' => 'OPT-BRA', 'is_default' => true]);
    $branchB = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Branch B', 'name_ar' => 'ب', 'code' => 'OPT-BRB', 'is_default' => false]);
    $year = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '٢٠٢٦', 'code' => 'OPT-AY', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true]);
    $stage = EducationalStage::query()->create(['name_en' => 'Primary', 'name_ar' => 'ابتدائي', 'code' => 'OPT-STG']);
    $grade4 = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'Grade 4', 'name_ar' => 'رابع', 'code' => 'OPT-G4']);
    $grade5 = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'Grade 5', 'name_ar' => 'خامس', 'code' => 'OPT-G5']);

    $parentUser = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $parentUser->assignRole('Parent');
    $guardian = Guardian::query()->create([
        'user_id' => $parentUser->id, 'first_name' => 'P', 'last_name' => 'G', 'first_name_en' => 'P', 'last_name_en' => 'G',
        'first_name_ar' => 'و', 'last_name_ar' => 'أ', 'primary_phone' => '01098765432',
    ]);

    $childA = Student::query()->create(['student_number' => 'OPT-CA', 'first_name' => 'ChildA', 'last_name' => 'X', 'first_name_en' => 'ChildA', 'last_name_en' => 'X', 'first_name_ar' => 'أ', 'last_name_ar' => 'س']);
    $siblingB = Student::query()->create(['student_number' => 'OPT-CB', 'first_name' => 'ChildB', 'last_name' => 'X', 'first_name_en' => 'ChildB', 'last_name_en' => 'X', 'first_name_ar' => 'ب', 'last_name_ar' => 'س']);

    StudentGuardian::query()->create(['student_id' => $childA->id, 'guardian_id' => $guardian->id, 'relationship_type' => 'father', 'can_view_financial' => true]);
    StudentGuardian::query()->create(['student_id' => $siblingB->id, 'guardian_id' => $guardian->id, 'relationship_type' => 'father', 'can_view_financial' => true]);

    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-OPT-001',
        'enrollment_date' => '2026-09-01',
        'start_date' => '2026-09-01',
        'student_id' => $childA->id, 'academic_year_id' => $year->id, 'branch_id' => $branchA->id,
        'grade_level_id' => $grade4->id, 'enrollment_status' => EnrollmentStatus::Active,
    ]);

    $makeFee = static fn (array $overrides): SchoolOtherFee => SchoolOtherFee::query()->create(array_merge([
        'branch_id' => $branchA->id,
        'academic_year_id' => $year->id,
        'name_en' => 'Trip Fee',
        'name_ar' => 'رحلة',
        'amount' => '300.00',
        'currency_code' => 'EGP',
        'obligation_type' => SchoolOtherFee::OBLIGATION_OPTIONAL,
        'expires_at' => now()->addDays(10),
        'target_scope' => 'all_grades',
        'target_ids' => [],
    ], $overrides));

    $otherGradeFee = $makeFee(['target_scope' => 'specific_grades', 'target_ids' => [$grade5->id]]);
    $otherBranchFee = $makeFee(['branch_id' => $branchB->id]);
    $siblingOnlyFee = $makeFee(['target_scope' => 'specific_students', 'target_ids' => [$siblingB->id]]);
    $expiredFee = $makeFee(['expires_at' => now()->subDay()]);
    $eligibleFee = $makeFee(['target_scope' => 'specific_grades', 'target_ids' => [$grade4->id]]);

    $svc = app(OptionalFeeEligibilityService::class);
    expect($svc->isEligible($otherGradeFee, $childA))->toBeFalse();
    expect($svc->isEligible($otherBranchFee, $childA))->toBeFalse();
    expect($svc->isEligible($siblingOnlyFee, $childA))->toBeFalse();
    expect($svc->isEligible($expiredFee, $childA))->toBeFalse();
    expect($svc->isEligible($eligibleFee, $childA))->toBeTrue();

    // Crafted checkout requests for all 4 ineligible fees MUST be refused with 422.
    foreach ([$otherGradeFee, $otherBranchFee, $siblingOnlyFee, $expiredFee] as $badFee) {
        $this->actingAs($parentUser)
            ->postJson(route('portal.parent.payments.checkout'), [
                'student_id' => $childA->id,
                'optional_fee_id' => $badFee->id,
                'method' => 'card',
            ])
            ->assertStatus(422);
    }
});
