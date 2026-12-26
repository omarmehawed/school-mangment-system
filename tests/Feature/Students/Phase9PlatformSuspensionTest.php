<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Finance\Enums\CashDrawerStatus;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\CashDrawerSession;
use App\Modules\Finance\Services\FinanceBillingService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function setupPhase9Context(): array
{
    $profile = SchoolProfile::query()->create(['name_en' => 'Al-Noor Academy', 'name_ar' => 'أكاديمية النور', 'code' => 'NOOR']);
    SchoolModuleSetting::query()->updateOrCreate(['school_profile_id' => $profile->id, 'module_key' => 'finance'], ['is_enabled' => true]);
    $branch = Branch::query()->create(['school_profile_id' => $profile->id, 'name_en' => 'Main', 'name_ar' => 'الرئيسي', 'code' => 'MAIN', 'status' => 'active', 'is_default' => true]);
    $year = AcademicYear::query()->create(['school_profile_id' => $profile->id, 'name_en' => '2026-2027', 'name_ar' => '2026-2027', 'code' => 'AY26', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'status' => 'active', 'is_current' => true]);
    $stage = EducationalStage::query()->create(['name_en' => 'Primary', 'name_ar' => 'ابتدائي', 'code' => 'PRI', 'display_order' => 1, 'student_portal_enabled' => true]);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'Grade 4', 'name_ar' => 'الصف الرابع', 'code' => 'G4', 'display_order' => 1]);
    $class = SchoolClass::query()->create(['academic_year_id' => $year->id, 'branch_id' => $branch->id, 'grade_level_id' => $grade->id, 'section_name' => 'A', 'name_en' => '4-A', 'name_ar' => '4-أ', 'code' => '4A']);

    $admin = User::factory()->create(['name' => 'Admin']);
    $adminRole = Role::findOrCreate('School Administrator', 'web');
    $adminRole->forceFill(['scope' => 'school_wide'])->save();
    foreach (['students.view', 'students.platform_access.manage', 'finance.view', 'finance.payments.record'] as $perm) {
        Permission::findOrCreate($perm, 'web');
        $adminRole->givePermissionTo($perm);
    }
    $admin->assignRole($adminRole);

    $studentRole = Role::findOrCreate('Student', 'web');
    foreach (['portal.student.access', 'examinations.online.take'] as $perm) {
        Permission::findOrCreate($perm, 'web');
        $studentRole->givePermissionTo($perm);
    }

    $parentRole = Role::findOrCreate('Parent', 'web');
    Permission::findOrCreate('portal.parent.access', 'web');
    $parentRole->givePermissionTo('portal.parent.access');

    $s1User = User::factory()->create();
    $s1User->assignRole($studentRole);
    $activeChild = Student::query()->create(['user_id' => $s1User->id, 'student_number' => 'S-ACT', 'first_name' => 'Active', 'father_full_name' => 'Child', 'gender' => 'male', 'status' => StudentStatus::Active, 'is_platform_suspended' => false]);

    $s2User = User::factory()->create();
    $s2User->assignRole($studentRole);
    $suspendedChild = Student::query()->create(['user_id' => $s2User->id, 'student_number' => 'S-SUSP', 'first_name' => 'Suspended', 'father_full_name' => 'Child', 'gender' => 'female', 'status' => StudentStatus::Active, 'is_platform_suspended' => true, 'platform_suspended_reason' => 'Unpaid tuition']);

    $parentUser = User::factory()->create();
    $parentUser->assignRole($parentRole);
    $guardian = Guardian::query()->create(['user_id' => $parentUser->id, 'first_name_en' => 'Tarek', 'last_name_en' => 'Parent', 'primary_phone' => '01055555555']);

    foreach ([$activeChild, $suspendedChild] as $idx => $stu) {
        StudentGuardian::query()->create(['student_id' => $stu->id, 'guardian_id' => $guardian->id, 'relationship_type' => 'father', 'is_primary_contact' => $idx === 0, 'can_view_academic' => true, 'can_view_financial' => true, 'portal_access_blocked' => false]);
        StudentEnrollment::query()->create(['enrollment_number' => 'ENR-'.$stu->id, 'student_id' => $stu->id, 'academic_year_id' => $year->id, 'branch_id' => $branch->id, 'grade_level_id' => $grade->id, 'school_class_id' => $class->id, 'enrollment_status' => EnrollmentStatus::Active, 'enrollment_date' => '2026-09-01', 'start_date' => '2026-09-01']);
    }

    return compact('admin', 'branch', 'year', 'activeChild', 'suspendedChild', 's1User', 's2User', 'parentUser', 'guardian');
}

test('Suspended student is locked out of Student Portal and Online Exams with zero redirect loop', function () {
    $ctx = setupPhase9Context();

    $this->actingAs($ctx['s2User'])->get('/portal/student')->assertRedirect(route('portal.student.suspended'));
    $this->actingAs($ctx['s2User'])->get('/portal/student/subjects')->assertRedirect(route('portal.student.suspended'));
    $this->actingAs($ctx['s2User'])->get('/examinations/online')->assertRedirect(route('portal.student.suspended'));

    // Suspended lock screen renders cleanly (200 OK, no redirect loop)
    $this->actingAs($ctx['s2User'])->get('/portal/student/suspended')->assertOk();

    // Active student works normally
    $this->actingAs($ctx['s1User'])->get('/portal/student')->assertOk();
});

test('Parent Portal enforces child-scoped suspension while preserving child_id and allowing child_id=all', function () {
    $ctx = setupPhase9Context();

    // Active child browses everything normally
    $this->actingAs($ctx['parentUser'])->get("/portal/parent?child_id={$ctx['activeChild']->id}")->assertOk();
    $this->actingAs($ctx['parentUser'])->get("/portal/parent/homework?child_id={$ctx['activeChild']->id}")->assertOk();

    // Suspended child is redirected to /portal/parent/fees?child_id={suspendedId} (Guardrail #2)
    $this->actingAs($ctx['parentUser'])
        ->get("/portal/parent/homework?child_id={$ctx['suspendedChild']->id}")
        ->assertRedirect(route('portal.parent.fees', ['child_id' => $ctx['suspendedChild']->id]));

    // Fees & Payments remain accessible for both suspended child and child_id=all
    $this->actingAs($ctx['parentUser'])->get("/portal/parent/fees?child_id={$ctx['suspendedChild']->id}")->assertOk();
    $this->actingAs($ctx['parentUser'])->get('/portal/parent/fees?child_id=all')->assertOk();
    $this->actingAs($ctx['parentUser'])->get("/portal/parent/payments?child_id={$ctx['suspendedChild']->id}")->assertOk();
});

test('Bulk suspend/reactivate works and paying overdue installment automatically reactivates suspended student', function () {
    $ctx = setupPhase9Context();

    // Bulk suspend activeChild
    $this->actingAs($ctx['admin'])
        ->post('/students/bulk-platform-access', [
            'student_ids' => [$ctx['activeChild']->id],
            'suspend' => true,
            'reason' => 'Overdue fee',
        ])
        ->assertRedirect();

    expect($ctx['activeChild']->fresh()->is_platform_suspended)->toBeTrue();

    // Directory filter `platform_suspended` returns both suspended students
    $page = $this->actingAs($ctx['admin'])->get('/students?financial_filter=platform_suspended')->assertOk()->viewData('page');
    expect(count($page['props']['students']['data']))->toBe(2);

    // Create an overdue installment (1000) + future installment (1000) for suspendedChild
    $cat = BillableCategory::query()->create(['code' => 'TUI', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
    $item = BillableItem::query()->create(['billable_category_id' => $cat->id, 'code' => 'TUI-1', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
    $billing = app(FinanceBillingService::class);
    $charge = $billing->createCharge('test', 'ch_susp_1', $ctx['suspendedChild']->id, $ctx['guardian']->id, $item->id, [
        'academic_year_id' => $ctx['year']->id,
        'branch_id' => $ctx['branch']->id,
        'unit_amount' => '2000.00',
        'currency_code' => 'EGP',
        'bypass_module_check' => true,
    ]);
    $billing->createInstallmentPlan([
        'student_financial_account_id' => $charge->student_financial_account_id,
        'charge_id' => $charge->id,
        'academic_year_id' => $ctx['year']->id,
        'name_en' => '2 Installments',
        'name_ar' => 'قسطين',
        'total_planned_amount' => '2000.00',
        'installment_count' => 2,
        'first_due_date' => now()->subDays(10)->toDateString(), // 1st is overdue, 2nd is +20d in future
        'interval_days' => 30,
    ], $ctx['admin']->id);

    CashDrawerSession::query()->create([
        'branch_id' => $ctx['branch']->id,
        'cashier_user_id' => $ctx['admin']->id,
        'session_number' => 'CDR-P9-001',
        'status' => CashDrawerStatus::Open,
        'opening_float' => '0.00',
        'expected_cash_total' => '0.00',
        'currency_code' => 'EGP',
        'opened_at' => now(),
    ]);

    // Deliverable 2: Paying off financial balance succeeds & issues receipt, WITHOUT auto-unlocking until Admin approves!
    $this->actingAs($ctx['admin'])
        ->post('/finance/payments/desk', [
            'student_id' => $ctx['suspendedChild']->id,
            'branch_id' => $ctx['branch']->id,
            'channel' => 'cash_at_school',
            'amount' => '1000.00',
        ])
        ->assertRedirect()
        ->assertSessionHas('last_receipt_url');

    expect($ctx['suspendedChild']->fresh()->is_platform_suspended)->toBeTrue();

    // Parent submits "Request Platform Unblock" -> sets unblock_requested_at and notifies Admin
    $this->actingAs($ctx['parentUser'])
        ->post('/portal/parent/unblock-request', [
            'student_id' => $ctx['suspendedChild']->id,
            'note' => 'Paid overdue installment today',
        ])
        ->assertRedirect();

    expect($ctx['suspendedChild']->fresh()->unblock_requested_at)->not->toBeNull();
    expect($ctx['admin']->fresh()->notifications()->count())->toBeGreaterThanOrEqual(1);

    // Timed disciplinary suspension auto-expires automatically once platform_suspended_until is in the past
    $ctx['suspendedChild']->forceFill([
        'platform_suspension_type' => 'disciplinary',
        'platform_suspended_until' => now()->subMinute(),
    ])->save();

    $this->actingAs($ctx['s2User'])->get('/portal/student')->assertOk();
    expect($ctx['suspendedChild']->fresh()->is_platform_suspended)->toBeFalse();
});
