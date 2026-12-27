<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\InstallmentPlan;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PriceList;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function setupPhase6Context(): array
{
    $profile = SchoolProfile::query()->create(['name_en' => 'Al-Noor Academy', 'name_ar' => 'أكاديمية النور', 'code' => 'NOOR']);
    SchoolModuleSetting::query()->updateOrCreate(
        ['school_profile_id' => $profile->id, 'module_key' => 'finance'],
        ['is_enabled' => true],
    );
    $branch = Branch::query()->create([
        'school_profile_id' => $profile->id,
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'code' => 'MAIN',
        'status' => 'active',
        'is_default' => true,
    ]);
    $year = AcademicYear::query()->create([
        'school_profile_id' => $profile->id,
        'name_en' => '2026-2027',
        'name_ar' => '2026-2027',
        'code' => 'AY26',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'status' => 'active',
        'is_current' => true,
    ]);
    $stage = EducationalStage::query()->create([
        'name_en' => 'Primary',
        'name_ar' => 'ابتدائي',
        'code' => 'PRI',
        'sort_order' => 1,
    ]);
    $grade1 = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 1',
        'name_ar' => 'الصف الأول',
        'code' => 'G1',
        'sort_order' => 1,
    ]);
    $grade2 = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 2',
        'name_ar' => 'الصف الثاني',
        'code' => 'G2',
        'sort_order' => 2,
    ]);
    $class1 = SchoolClass::query()->create([
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade1->id,
        'section_name' => 'A',
        'name_en' => '1-A',
        'name_ar' => '1-أ',
        'code' => '1A',
    ]);

    $admin = User::factory()->create();
    $role = Role::findOrCreate('School Administrator', 'web');
    foreach ([
        'finance.view',
        'finance.catalog.manage',
        'finance.pricing.manage',
        'finance.charges.manage',
        'finance.invoices.manage',
        'finance.installments.manage',
    ] as $perm) {
        Permission::findOrCreate($perm, 'web');
        $role->givePermissionTo($perm);
    }
    $admin->assignRole($role);

    return compact('admin', 'branch', 'year', 'stage', 'grade1', 'grade2', 'class1');
}

test('FinanceHubController returns clean student display names (no null null) and EGP default currency', function () {
    $ctx = setupPhase6Context();

    // Student with null first_name_en/last_name_en (reproduces the exact live DB shape)
    $stuUser = User::factory()->create(['name' => 'Youssef Tarek']);
    $student = Student::query()->create([
        'user_id' => $stuUser->id,
        'student_number' => 'STU-2026-001',
        'first_name' => 'Youssef',
        'father_full_name' => 'Tarek Mansour',
        'gender' => 'male',
        'status' => 'active',
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-001',
        'student_id' => $student->id,
        'academic_year_id' => $ctx['year']->id,
        'branch_id' => $ctx['branch']->id,
        'grade_level_id' => $ctx['grade1']->id,
        'school_class_id' => $ctx['class1']->id,
        'enrollment_status' => EnrollmentStatus::Active,
        'enrollment_date' => '2026-09-01',
        'start_date' => '2026-09-01',
    ]);

    $response = $this->actingAs($ctx['admin'])->get('/finance/hub?tab=invoices');
    $response->assertOk();

    $page = $response->viewData('page');
    $lookups = $page['props']['lookups'];

    expect($lookups['default_currency'])->toBe('EGP');
    expect($lookups['students'])->toHaveCount(1);
    expect($lookups['students'][0]['display_name_en'])->toBe('Youssef Tarek Mansour');
    expect($lookups['students'][0]['display_name_en'])->not->toContain('null');
    expect($lookups['students'][0]['grade_label_en'])->toContain('Grade 1');
});

test('Grade Fee Matrix saves and updates published PriceLists per grade and pre-fills existing prices', function () {
    $ctx = setupPhase6Context();

    $cat = BillableCategory::query()->create(['code' => 'TUI', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
    $item = BillableItem::query()->create([
        'billable_category_id' => $cat->id,
        'code' => 'TUI-ANN',
        'name_en' => 'Annual Tuition',
        'name_ar' => 'مصروفات سنوية',
    ]);

    $this->actingAs($ctx['admin'])
        ->post('/finance/grade-fee-matrix', [
            'academic_year_id' => $ctx['year']->id,
            'billable_item_id' => $item->id,
            'grades' => [
                ['grade_level_id' => $ctx['grade1']->id, 'price' => '12000'],
                ['grade_level_id' => $ctx['grade2']->id, 'price' => '14500'],
            ],
        ])
        ->assertRedirect();

    expect(PriceList::query()->where('grade_level_id', $ctx['grade1']->id)->exists())->toBeTrue();
    expect(PriceList::query()->where('grade_level_id', $ctx['grade2']->id)->exists())->toBeTrue();

    // Update Grade 1 price to 13000 and verify pre-fill map reflects it
    $this->actingAs($ctx['admin'])
        ->post('/finance/grade-fee-matrix', [
            'academic_year_id' => $ctx['year']->id,
            'billable_item_id' => $item->id,
            'grades' => [
                ['grade_level_id' => $ctx['grade1']->id, 'price' => '13000'],
            ],
        ])
        ->assertRedirect();

    $page = $this->actingAs($ctx['admin'])->get('/finance/hub?tab=catalog')->viewData('page');
    $matrix = $page['props']['lookups']['grade_fee_matrix'];
    $key = "{$ctx['year']->id}:{$item->id}";
    expect($matrix[$key][(string) $ctx['grade1']->id])->toBe('13000.00');
    expect($matrix[$key][(string) $ctx['grade2']->id])->toBe('14500.00');
});

test('Bulk Grade Billing is idempotent, ignores cancelled charges, and returns summary feedback', function () {
    $ctx = setupPhase6Context();

    $cat = BillableCategory::query()->create(['code' => 'TUI', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
    $item = BillableItem::query()->create([
        'billable_category_id' => $cat->id,
        'code' => 'TUI-ANN',
        'name_en' => 'Annual Tuition',
        'name_ar' => 'مصروفات سنوية',
    ]);

    $s1 = Student::query()->create(['student_number' => 'S-1', 'first_name' => 'Ali', 'father_full_name' => 'Hassan', 'gender' => 'male', 'status' => 'active']);
    $s2 = Student::query()->create(['student_number' => 'S-2', 'first_name' => 'Omar', 'father_full_name' => 'Hassan', 'gender' => 'male', 'status' => 'active']);

    foreach ([$s1, $s2] as $stu) {
        StudentEnrollment::query()->create([
            'enrollment_number' => 'ENR-BULK-'.$stu->id,
            'student_id' => $stu->id,
            'academic_year_id' => $ctx['year']->id,
            'branch_id' => $ctx['branch']->id,
            'grade_level_id' => $ctx['grade1']->id,
            'school_class_id' => $ctx['class1']->id,
            'enrollment_status' => EnrollmentStatus::Active,
        'enrollment_date' => '2026-09-01',
        'start_date' => '2026-09-01',
        ]);
    }

    // First bulk run bills both students
    $this->actingAs($ctx['admin'])
        ->post('/finance/assign-fees', [
            'scope' => 'grade',
            'grade_level_id' => $ctx['grade1']->id,
            'academic_year_id' => $ctx['year']->id,
            'billable_item_id' => $item->id,
            'override_amount' => '10000',
            'payment_plan' => 'full',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(Invoice::query()->count())->toBe(2);

    // Cancel s1's charge, then re-run bulk billing: should re-bill s1 and skip s2!
    Charge::query()->where('student_id', $s1->id)->update(['status' => ChargeStatus::Cancelled->value]);

    $this->actingAs($ctx['admin'])
        ->post('/finance/assign-fees', [
            'scope' => 'grade',
            'grade_level_id' => $ctx['grade1']->id,
            'academic_year_id' => $ctx['year']->id,
            'billable_item_id' => $item->id,
            'override_amount' => '10000',
            'payment_plan' => 'full',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Billed 1 student(s), skipped 1 already billed.');

    expect(Invoice::query()->count())->toBe(3);
});

test('Single-student unified assignment enforces discount cap, exact installment math, and appears on Parent Portal', function () {
    $ctx = setupPhase6Context();

    $cat = BillableCategory::query()->create(['code' => 'TUI', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
    $item = BillableItem::query()->create([
        'billable_category_id' => $cat->id,
        'code' => 'TUI-ANN',
        'name_en' => 'Annual Tuition',
        'name_ar' => 'مصروفات سنوية',
    ]);

    $student = Student::query()->create(['student_number' => 'S-10', 'first_name' => 'Salma', 'father_full_name' => 'Tarek', 'gender' => 'female', 'status' => 'active']);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-001',
        'student_id' => $student->id,
        'academic_year_id' => $ctx['year']->id,
        'branch_id' => $ctx['branch']->id,
        'grade_level_id' => $ctx['grade1']->id,
        'school_class_id' => $ctx['class1']->id,
        'enrollment_status' => EnrollmentStatus::Active,
        'enrollment_date' => '2026-09-01',
        'start_date' => '2026-09-01',
    ]);

    $parentUser = User::factory()->create();
    $parentRole = Role::findOrCreate('Parent', 'web');
    Permission::findOrCreate('portal.parent.access', 'web');
    $parentRole->givePermissionTo('portal.parent.access');
    $parentUser->assignRole($parentRole);
    $guardian = Guardian::query()->create([
        'user_id' => $parentUser->id,
        'first_name_en' => 'Tarek',
        'last_name_en' => 'Ali',
        'primary_phone' => '01012345678',
    ]);
    StudentGuardian::query()->create([
        'student_id' => $student->id,
        'guardian_id' => $guardian->id,
        'relationship_type' => 'father',
        'is_primary_contact' => true,
        'can_view_financial' => true,
        'portal_access_blocked' => false,
    ]);

    // Guardrail #4: Fixed discount exceeding charge amount is rejected
    $this->actingAs($ctx['admin'])
        ->post('/finance/assign-fees', [
            'scope' => 'single',
            'student_id' => $student->id,
            'academic_year_id' => $ctx['year']->id,
            'billable_item_id' => $item->id,
            'override_amount' => '10000',
            'discount_mode' => 'custom',
            'custom_discount_type' => 'fixed',
            'custom_discount_value' => '15000',
            'payment_plan' => 'full',
        ])
        ->assertSessionHasErrors('assign_fees');

    // Valid custom amount 11000 - 1000 fixed discount = 10000.00 split into 3 installments (3333.33 + 3333.33 + 3333.34 = 10000.00)
    $this->actingAs($ctx['admin'])
        ->post('/finance/assign-fees', [
            'scope' => 'single',
            'student_id' => $student->id,
            'academic_year_id' => $ctx['year']->id,
            'billable_item_id' => $item->id,
            'override_amount' => '11000',
            'discount_mode' => 'custom',
            'custom_discount_type' => 'fixed',
            'custom_discount_value' => '1000',
            'discount_reason' => 'Sibling Discount',
            'payment_plan' => 'installments',
            'installment_count' => 3,
            'first_due_date' => '2026-10-01',
            'interval_days' => 30,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $plan = InstallmentPlan::query()->with('installments')->firstOrFail();
    expect($plan->installments)->toHaveCount(3);
    $sum = '0.00';
    foreach ($plan->installments as $inst) {
        $sum = MoneyMath::add($sum, (string) $inst->amount_due);
    }
    // Guardrail #3: Exact sum equals 10000.00 with zero penny drift
    expect($sum)->toBe('10000.00');

    // Immediately visible on Parent Portal fees()
    $parentPage = $this->actingAs($parentUser)->get('/portal/parent/fees')->assertOk()->viewData('page');
    expect($parentPage['props']['invoices'])->toHaveCount(1);
    expect($parentPage['props']['installments'])->toHaveCount(3);
});
