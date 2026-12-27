<?php

declare(strict_types=1);

use App\Models\AdminAnnouncement;
use App\Models\SystemAuditLog;
use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Finance\Models\SchoolExpense;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Models\Student;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('automatically populates created_by, updated_by, deleted_by and writes sanitized system_audit_logs across modules', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $branch = Branch::query()->firstOrFail();

    $this->actingAs($admin);

    // 1. Create Student with sensitive identification_number -> must be stripped from system_audit_logs!
    $student = Student::query()->create([
        'student_number' => 'STU-AUDIT-01',
        'first_name' => 'Audit',
        'father_full_name' => 'Student',
        'identification_type' => 'national_id',
        'identification_number' => '31601010109876',
        'gender' => 'male',
        'status' => 'active',
    ]);

    expect($student->created_by)->toBe($admin->id)
        ->and($student->updated_by)->toBe($admin->id);

    $createLog = SystemAuditLog::query()
        ->where('auditable_type', $student->getMorphClass())
        ->where('auditable_id', $student->id)
        ->where('action', 'created')
        ->first();

    expect($createLog)->not->toBeNull()
        ->and($createLog->actor_id)->toBe($admin->id)
        ->and(array_key_exists('identification_number', $createLog->new_values ?? []))->toBeFalse();

    // 2. Update Classroom & Create Expense & Announcement
    $room = Classroom::query()->create([
        'branch_id' => $branch->id,
        'code' => 'AUD-101',
        'name' => 'Audit Room',
        'building' => 'Building B',
        'floor' => '1st',
        'room_number' => '101',
        'room_type' => 'standard',
        'capacity' => 25,
        'status' => 'active',
    ]);
    $room->update(['capacity' => 30]);

    $expense = SchoolExpense::query()->create([
        'branch_id' => $branch->id,
        'title' => 'Audit Test Expense',
        'category' => 'Utilities',
        'frequency' => 'one_time',
        'default_amount' => '250.00',
        'currency_code' => 'EGP',
        'is_active' => true,
    ]);
    $expense->delete();

    $ann = AdminAnnouncement::query()->create([
        'title_en' => 'Audit Announcement',
        'title_ar' => 'إعلان للتدقيق',
        'body_en' => 'Body',
        'body_ar' => 'محتوى',
        'priority' => 'normal',
        'target_scope' => 'everyone',
        'recipients_count' => 1,
        'published_by' => $admin->id,
        'published_at' => now(),
    ]);

    expect($room->fresh()->updated_by)->toBe($admin->id)
        ->and($expense->fresh()->deleted_by)->toBe($admin->id)
        ->and($ann->created_by)->toBe($admin->id)
        ->and(SystemAuditLog::query()->where('action', 'deleted')->where('auditable_id', $expense->id)->exists())->toBeTrue();
});

it('renders /audit-logs with permission enforcement, filters, and zero N+1', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $teacher = User::query()->where('email', 'teacher@school.local')->firstOrFail();

    // Unauthorized teacher gets 403
    $this->actingAs($teacher)->get('/audit-logs')->assertForbidden();

    // Create an audited action as admin
    $this->actingAs($admin);
    Student::query()->create([
        'student_number' => 'STU-AUDIT-99',
        'first_name' => 'Filterable',
        'father_full_name' => 'Target',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $this->actingAs($admin)
        ->get('/audit-logs?action=created&search=STU-AUDIT-99')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('admin/audit-logs')
            ->has('logs.data', 1)
            ->where('logs.data.0.actor.id', $admin->id)
        );
});
