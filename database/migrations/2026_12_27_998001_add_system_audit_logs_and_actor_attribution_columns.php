<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var list<string> */
    private const array ATTRIBUTION_TABLES = [
        'users',
        'students',
        'guardians',
        'student_documents',
        'admission_applications',
        'behavioral_incidents',
        'student_transfer_requests',
        'lost_and_found_items',
        'invoices',
        'charges',
        'discounts',
        'charge_discounts',
        'payment_transactions',
        'refunds',
        'installment_plans',
        'staff_salary_profiles',
        'payroll_runs',
        'billable_categories',
        'billable_items',
        'price_lists',
        'educational_stages',
        'grade_levels',
        'school_classes',
        'classrooms',
        'subjects',
        'academic_departments',
        'timetables',
        'attendance_sessions',
        'attendance_corrections',
        'attendance_excuses',
        'early_departure_requests',
        'exams',
        'exam_periods',
        'exam_timetable_entries',
        'exam_committees',
        'exam_incidents',
        'homeworks',
        'lms_quizzes',
        'grade_appeals',
        'issued_academic_documents',
        'admin_announcements',
        'roles',
        'branches',
        'academic_years',
        'staff_profiles',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('system_audit_logs')) {
            Schema::create('system_audit_logs', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 24); // created | updated | deleted | restored
                $table->string('auditable_type', 180);
                $table->unsignedBigInteger('auditable_id');
                $table->string('entity_label', 200);
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['created_at', 'id'], 'sys_audit_created_id_idx');
                $table->index(['action', 'created_at'], 'sys_audit_action_created_idx');
                $table->index(['actor_id', 'created_at'], 'sys_audit_actor_created_idx');
                $table->index(['auditable_type', 'auditable_id'], 'sys_audit_auditable_idx');
            });
        }

        // Ensure `users` has deleted_at for Users Trash (SoftDeletes)
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'deleted_at')) {
            Schema::table('users', static function (Blueprint $table): void {
                $table->softDeletes();
            });
        }

        // Ensure `students` has deletion_reason nullable column for Trash transparency
        if (Schema::hasTable('students') && ! Schema::hasColumn('students', 'deletion_reason')) {
            Schema::table('students', static function (Blueprint $table): void {
                $table->string('deletion_reason', 255)->nullable();
            });
        }

        // Add nullable created_by / updated_by / deleted_by to every core domain table missing them
        foreach (self::ATTRIBUTION_TABLES as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $needsCreated = ! Schema::hasColumn($tableName, 'created_by');
            $needsUpdated = ! Schema::hasColumn($tableName, 'updated_by');
            $needsDeleted = ! Schema::hasColumn($tableName, 'deleted_by');

            if (! $needsCreated && ! $needsUpdated && ! $needsDeleted) {
                continue;
            }

            Schema::table($tableName, static function (Blueprint $table) use ($needsCreated, $needsUpdated, $needsDeleted): void {
                if ($needsCreated) {
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if ($needsUpdated) {
                    $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if ($needsDeleted) {
                    $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('system_audit_logs');
    }
};
