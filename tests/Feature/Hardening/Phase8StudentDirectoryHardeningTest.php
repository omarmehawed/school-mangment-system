<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('accurately filters all 6 year-scoped financial statuses (SA-1), separates platform access filter (SA-2), and enforces confirmation on select-all-matching bulk actions (SA-3)', function (): void {
    $school = SchoolProfile::query()->create([
        'code' => 'SCH-P8',
        'name_en' => 'Phase 8 School',
        'name_ar' => 'مدرسة المرحلة 8',
    ]);

    $branch = Branch::query()->create([
        'school_profile_id' => $school->id,
        'code' => 'BR-P8-'.uniqid(),
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'is_active' => true,
    ]);

    $year1 = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'code' => 'AY25-P8-'.uniqid(),
        'name_en' => '2025/2026',
        'name_ar' => '2025/2026',
        'start_date' => '2025-09-01',
        'end_date' => '2026-06-30',
        'is_current' => false,
    ]);

    $year2 = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'code' => 'AY26-P8-'.uniqid(),
        'name_en' => '2026/2027',
        'name_ar' => '2026/2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    $stage = EducationalStage::query()->create([
        'code' => 'STG-P8-'.uniqid(),
        'name_en' => 'Primary',
        'name_ar' => 'ابتدائي',
    ]);

    $grade = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'code' => 'G4-P8-'.uniqid(),
        'name_en' => 'Grade 4',
        'name_ar' => 'الصف الرابع',
        'sort_order' => 4,
    ]);

    $cat = BillableCategory::query()->create(['code' => 'P8-TUI', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
    $item = BillableItem::query()->create(['billable_category_id' => $cat->id, 'code' => 'P8-TUI-1', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);

    $admin = User::factory()->create();
    $admin->assignRole('School Administrator');

    $makeStudent = function (string $label, bool $createAccount = true, bool $suspended = false) use ($branch, $year2, $grade): array {
        $student = Student::query()->create([
            'student_number' => 'STU-P8-'.$label.'-'.uniqid(),
            'first_name' => $label,
            'last_name' => 'Test',
            'first_name_en' => $label,
            'last_name_en' => 'Test',
            'first_name_ar' => $label,
            'last_name_ar' => 'تجريبي',
            'status' => 'active',
            'is_platform_suspended' => $suspended,
        ]);

        StudentEnrollment::query()->create([
            'enrollment_number' => 'ENR-P8-'.$label.'-'.uniqid(),
            'student_id' => $student->id,
            'academic_year_id' => $year2->id,
            'branch_id' => $branch->id,
            'grade_level_id' => $grade->id,
            'enrollment_status' => EnrollmentStatus::Active,
            'enrollment_date' => '2026-09-01',
            'start_date' => '2026-09-01',
        ]);

        $account = $createAccount
            ? StudentFinancialAccount::query()->create([
                'student_id' => $student->id,
                'branch_id' => $branch->id,
                'account_number' => 'ACC-P8-'.$label.'-'.uniqid(),
                'currency_code' => 'EGP',
            ])
            : null;

        return [$student, $account];
    };

    // 1. Paid in full (year2)
    [$sPaid, $accPaid] = $makeStudent('PaidInFull');
    Charge::query()->create([
        'charge_number' => 'CHG-P8-1', 'student_financial_account_id' => $accPaid->id, 'student_id' => $sPaid->id,
        'branch_id' => $branch->id, 'academic_year_id' => $year2->id, 'billable_item_id' => $item->id,
        'source_type' => 'p8', 'source_id' => 1, 'quantity' => 1, 'unit_amount' => '5000.00',
        'description_en_snapshot' => 'Tuition', 'description_ar_snapshot' => 'مصروفات',
        'original_amount' => '5000.00', 'discount_amount' => '0.00', 'waived_amount' => '0.00',
        'final_amount' => '5000.00', 'paid_amount' => '5000.00', 'remaining_amount' => '0.00',
        'currency_code' => 'EGP', 'status' => ChargeStatus::Paid,
    ]);

    // 2. Settled by full discount/waiver (year2, paid_amount = 0)
    [$sSettled, $accSettled] = $makeStudent('Settled');
    Charge::query()->create([
        'charge_number' => 'CHG-P8-2', 'student_financial_account_id' => $accSettled->id, 'student_id' => $sSettled->id,
        'branch_id' => $branch->id, 'academic_year_id' => $year2->id, 'billable_item_id' => $item->id,
        'source_type' => 'p8', 'source_id' => 2, 'quantity' => 1, 'unit_amount' => '5000.00',
        'description_en_snapshot' => 'Tuition', 'description_ar_snapshot' => 'مصروفات',
        'original_amount' => '5000.00', 'discount_amount' => '5000.00', 'waived_amount' => '0.00',
        'final_amount' => '0.00', 'paid_amount' => '0.00', 'remaining_amount' => '0.00',
        'currency_code' => 'EGP', 'status' => ChargeStatus::Discounted,
    ]);

    // 3. Outstanding (not overdue) in year2
    [$sOut, $accOut] = $makeStudent('Outstanding');
    Charge::query()->create([
        'charge_number' => 'CHG-P8-3', 'student_financial_account_id' => $accOut->id, 'student_id' => $sOut->id,
        'branch_id' => $branch->id, 'academic_year_id' => $year2->id, 'billable_item_id' => $item->id,
        'source_type' => 'p8', 'source_id' => 3, 'quantity' => 1, 'unit_amount' => '3000.00',
        'description_en_snapshot' => 'Tuition', 'description_ar_snapshot' => 'مصروفات',
        'original_amount' => '3000.00', 'discount_amount' => '0.00', 'waived_amount' => '0.00',
        'final_amount' => '3000.00', 'paid_amount' => '0.00', 'remaining_amount' => '3000.00',
        'due_date' => now()->addDays(30)->toDateString(),
        'currency_code' => 'EGP', 'status' => ChargeStatus::Open,
    ]);

    // 4. Overdue in year2 + Platform Suspended
    [$sOverdue, $accOverdue] = $makeStudent('Overdue', true, true);
    Charge::query()->create([
        'charge_number' => 'CHG-P8-4', 'student_financial_account_id' => $accOverdue->id, 'student_id' => $sOverdue->id,
        'branch_id' => $branch->id, 'academic_year_id' => $year2->id, 'billable_item_id' => $item->id,
        'source_type' => 'p8', 'source_id' => 4, 'quantity' => 1, 'unit_amount' => '3000.00',
        'description_en_snapshot' => 'Tuition', 'description_ar_snapshot' => 'مصروفات',
        'original_amount' => '3000.00', 'discount_amount' => '0.00', 'waived_amount' => '0.00',
        'final_amount' => '3000.00', 'paid_amount' => '0.00', 'remaining_amount' => '3000.00',
        'due_date' => now()->subDays(10)->toDateString(),
        'currency_code' => 'EGP', 'status' => ChargeStatus::Open,
    ]);

    // 5. No charges in year2 (even though has unpaid charge in year1!)
    [$sNoCharges, $accNoCharges] = $makeStudent('NoCharges');
    Charge::query()->create([
        'charge_number' => 'CHG-P8-5-Y1', 'student_financial_account_id' => $accNoCharges->id, 'student_id' => $sNoCharges->id,
        'branch_id' => $branch->id, 'academic_year_id' => $year1->id, 'billable_item_id' => $item->id,
        'source_type' => 'p8', 'source_id' => 5, 'quantity' => 1, 'unit_amount' => '2000.00',
        'description_en_snapshot' => 'Y1 Old Tuition', 'description_ar_snapshot' => 'مصروفات قديمة',
        'original_amount' => '2000.00', 'discount_amount' => '0.00', 'waived_amount' => '0.00',
        'final_amount' => '2000.00', 'paid_amount' => '0.00', 'remaining_amount' => '2000.00',
        'due_date' => now()->subDays(90)->toDateString(),
        'currency_code' => 'EGP', 'status' => ChargeStatus::Open,
    ]);

    // 6. No financial account at all
    [$sNoAccount] = $makeStudent('NoAccount', false);

    // Assert each of the 6 SA-1 statuses returns ONLY its exact matching student in year2
    $cases = [
        'paid_in_full' => $sPaid->id,
        'settled' => $sSettled->id,
        'outstanding' => $sOut->id,
        'overdue' => $sOverdue->id,
        'no_charges' => $sNoCharges->id,
        'no_account' => $sNoAccount->id,
    ];

    foreach ($cases as $filter => $expectedStudentId) {
        $this->actingAs($admin)
            ->get("/students?academic_year_id={$year2->id}&financial_filter={$filter}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('students/index')
                ->has('students.data', 1)
                ->where('students.data.0.id', $expectedStudentId)
                ->where('students.data.0.year_financial_status', $filter)
            );
    }

    // SA-2: Platform filter works independently from financial filter
    $this->actingAs($admin)
        ->get("/students?academic_year_id={$year2->id}&platform_filter=suspended")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('students.data', 1)
            ->where('students.data.0.id', $sOverdue->id)
        );

    // SA-3: Select all matching results without explicit confirmation -> 422
    $this->actingAs($admin)
        ->post('/students/bulk-status', [
            'select_all_matching' => true,
            'confirmed' => false,
            'filters' => ['academic_year_id' => $year2->id, 'financial_filter' => 'no_account'],
            'status' => 'inactive',
        ])
        ->assertStatus(422);

    // SA-3: With confirmed = true -> updates matching student
    $this->actingAs($admin)
        ->post('/students/bulk-status', [
            'select_all_matching' => true,
            'confirmed' => true,
            'filters' => ['academic_year_id' => $year2->id, 'financial_filter' => 'no_account'],
            'status' => 'inactive',
        ])
        ->assertRedirect();

    expect($sNoAccount->fresh()->status->value)->toBe('inactive');
});
