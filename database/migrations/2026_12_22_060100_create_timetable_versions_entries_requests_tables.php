<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('timetable_versions')) {
            Schema::create('timetable_versions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
                $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
                $table->foreignId('timetable_template_id')->constrained('timetable_templates')->restrictOnDelete();
                $table->unsignedInteger('version_number')->default(1);
                $table->string('name_en', 160);
                $table->string('name_ar', 160);
                $table->string('status', 24)->default('draft')->index(); // draft | validated | approved | published | superseded | archived
                $table->date('effective_from')->nullable();
                $table->date('effective_to')->nullable();
                $table->foreignId('cloned_from_version_id')->nullable()->constrained('timetable_versions')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('validated_at')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->json('validation_summary')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['branch_id', 'academic_year_id', 'academic_term_id', 'status'], 'tv_scope_status_idx');
            });
        }

        if (! Schema::hasTable('timetable_entries')) {
            Schema::create('timetable_entries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('timetable_version_id')->constrained('timetable_versions')->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
                $table->unsignedTinyInteger('day_of_week'); // 0=Sun..6=Sat
                $table->foreignId('timetable_template_period_id')->constrained('timetable_template_periods')->restrictOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->restrictOnDelete();
                $table->foreignId('academic_department_id')->nullable()->constrained('academic_departments')->nullOnDelete();
                $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
                $table->string('entry_type', 24)->default('teaching'); // teaching | activity | study | approved_free
                $table->string('delivery_mode', 24)->default('in_person');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(
                    ['timetable_version_id', 'school_class_id', 'day_of_week', 'timetable_template_period_id'],
                    'te_ver_class_day_period_uq'
                );
                $table->index(['timetable_version_id', 'day_of_week', 'timetable_template_period_id'], 'te_ver_day_period_idx');
                $table->index(['timetable_version_id', 'classroom_id', 'day_of_week'], 'te_ver_room_day_idx');
            });
        }

        if (! Schema::hasTable('timetable_entry_teachers')) {
            Schema::create('timetable_entry_teachers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('timetable_entry_id')->constrained('timetable_entries')->cascadeOnDelete();
                $table->foreignId('teacher_profile_id')->constrained('teacher_profiles')->restrictOnDelete();
                $table->foreignId('teaching_assignment_id')->nullable()->constrained('teaching_assignments')->nullOnDelete();
                $table->string('role', 24)->default('primary');
                $table->timestamps();

                $table->unique(['timetable_entry_id', 'teacher_profile_id'], 'tet_entry_teacher_uq');
                $table->index(['teacher_profile_id', 'timetable_entry_id'], 'tet_teacher_entry_idx');
            });
        }

        if (! Schema::hasTable('timetable_change_requests')) {
            Schema::create('timetable_change_requests', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('timetable_version_id')->constrained('timetable_versions')->cascadeOnDelete();
                $table->foreignId('timetable_entry_id')->constrained('timetable_entries')->cascadeOnDelete();
                $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('requesting_department_id')->nullable()->constrained('academic_departments')->nullOnDelete();
                $table->foreignId('target_department_id')->nullable()->constrained('academic_departments')->nullOnDelete();
                $table->text('reason');
                $table->unsignedTinyInteger('suggested_day_of_week')->nullable();
                $table->foreignId('suggested_period_id')->nullable()->constrained('timetable_template_periods')->nullOnDelete();
                $table->string('status', 24)->default('pending')->index(); // pending | approved | rejected | countered
                $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('resolution_note')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->index(['target_department_id', 'status'], 'tcr_target_dept_status_idx');
            });
        }

        if (! Schema::hasTable('timetable_change_logs')) {
            Schema::create('timetable_change_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('timetable_version_id')->nullable()->constrained('timetable_versions')->nullOnDelete();
                $table->foreignId('timetable_entry_id')->nullable()->constrained('timetable_entries')->nullOnDelete();
                $table->string('action', 64)->index();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->json('before_state')->nullable();
                $table->json('after_state')->nullable();
                $table->text('reason')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('timetable_exceptions')) {
            Schema::create('timetable_exceptions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('timetable_version_id')->constrained('timetable_versions')->cascadeOnDelete();
                $table->foreignId('timetable_entry_id')->constrained('timetable_entries')->cascadeOnDelete();
                $table->date('exception_date')->index();
                $table->string('exception_type', 24); // moved | cancelled | room_changed | time_adjusted
                $table->foreignId('replacement_classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
                $table->foreignId('replacement_period_id')->nullable()->constrained('timetable_template_periods')->nullOnDelete();
                $table->text('reason');
                $table->string('status', 24)->default('pending')->index(); // pending | approved | rejected | cancelled
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();

                $table->index(['timetable_version_id', 'exception_date', 'status'], 'tex_ver_date_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_exceptions');
        Schema::dropIfExists('timetable_change_logs');
        Schema::dropIfExists('timetable_change_requests');
        Schema::dropIfExists('timetable_entry_teachers');
        Schema::dropIfExists('timetable_entries');
        Schema::dropIfExists('timetable_versions');
    }
};
