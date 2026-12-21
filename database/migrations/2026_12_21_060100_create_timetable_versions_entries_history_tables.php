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
                $table->string('name', 160);
                $table->string('code', 48)->unique();
                $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
                $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->foreignId('timetable_template_id')->constrained('timetable_templates')->restrictOnDelete();
                $table->unsignedInteger('version_number')->default(1);
                $table->date('effective_from');
                $table->date('effective_to');
                $table->string('status', 24)->default('draft')->index(); // draft | validated | published | superseded | archived
                $table->foreignId('cloned_from_version_id')->nullable()->constrained('timetable_versions', 'id', 'ttv_cloned_fk')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users', 'id', 'ttv_created_fk')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users', 'id', 'ttv_approved_fk')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('published_by')->nullable()->constrained('users', 'id', 'ttv_published_fk')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->text('override_reason')->nullable();
                $table->foreignId('override_approved_by')->nullable()->constrained('users', 'id', 'ttv_override_fk')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['branch_id', 'academic_year_id', 'status'], 'ttv_branch_year_status_idx');
                $table->index(['effective_from', 'effective_to', 'status'], 'ttv_dates_status_idx');
            });
        }

        if (! Schema::hasTable('timetable_entries')) {
            Schema::create('timetable_entries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('timetable_version_id')->constrained('timetable_versions', 'id', 'tte_version_fk')->restrictOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes', 'id', 'tte_class_fk')->restrictOnDelete();
                $table->foreignId('class_subject_requirement_id')->constrained('class_subject_requirements', 'id', 'tte_csr_fk')->restrictOnDelete();
                $table->foreignId('timetable_template_period_id')->constrained('timetable_template_periods', 'id', 'tte_period_fk')->restrictOnDelete();
                $table->unsignedTinyInteger('day_of_week'); // 0=Sun..6=Sat
                $table->foreignId('classroom_id')->nullable()->constrained('classrooms', 'id', 'tte_room_fk')->nullOnDelete();
                $table->string('session_group_id', 64)->nullable()->index('tte_group_idx');
                $table->string('delivery_mode', 24)->default('in_person');
                $table->string('notes', 500)->nullable();
                $table->timestamps();

                $table->index(['timetable_version_id', 'day_of_week', 'timetable_template_period_id'], 'tte_ver_day_period_idx');
                $table->index(['school_class_id', 'day_of_week'], 'tte_class_day_idx');
                $table->index(['classroom_id', 'day_of_week'], 'tte_room_day_idx');
            });
        }

        if (! Schema::hasTable('timetable_entry_teachers')) {
            Schema::create('timetable_entry_teachers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('timetable_entry_id')->constrained('timetable_entries', 'id', 'ttet_entry_fk')->cascadeOnDelete();
                $table->foreignId('teaching_assignment_id')->constrained('teaching_assignments', 'id', 'ttet_ta_fk')->restrictOnDelete();
                $table->foreignId('teacher_profile_id')->constrained('teacher_profiles', 'id', 'ttet_teacher_fk')->restrictOnDelete();
                $table->string('assignment_role', 24)->default('primary');
                $table->timestamps();

                $table->unique(['timetable_entry_id', 'teaching_assignment_id'], 'ttet_entry_ta_uq');
                $table->index(['teacher_profile_id', 'timetable_entry_id'], 'ttet_teacher_entry_idx');
            });
        }

        if (! Schema::hasTable('timetable_exceptions')) {
            Schema::create('timetable_exceptions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('timetable_version_id')->constrained('timetable_versions', 'id', 'ttx_version_fk')->restrictOnDelete();
                $table->foreignId('timetable_entry_id')->nullable()->constrained('timetable_entries', 'id', 'ttx_entry_fk')->nullOnDelete();
                $table->date('exception_date')->index('ttx_date_idx');
                $table->string('exception_type', 24); // moved | cancelled | room_changed | time_adjusted
                $table->unsignedTinyInteger('replacement_day_of_week')->nullable();
                $table->foreignId('replacement_period_id')->nullable()->constrained('timetable_template_periods', 'id', 'ttx_rep_period_fk')->nullOnDelete();
                $table->foreignId('replacement_classroom_id')->nullable()->constrained('classrooms', 'id', 'ttx_rep_room_fk')->nullOnDelete();
                $table->text('reason');
                $table->string('status', 24)->default('active')->index('ttx_status_idx'); // active | cancelled
                $table->foreignId('created_by')->nullable()->constrained('users', 'id', 'ttx_created_fk')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users', 'id', 'ttx_approved_fk')->nullOnDelete();
                $table->timestamps();

                $table->index(['timetable_version_id', 'exception_date', 'status'], 'ttx_ver_date_status_idx');
            });
        }

        if (! Schema::hasTable('timetable_change_logs')) {
            Schema::create('timetable_change_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('timetable_version_id')->constrained('timetable_versions', 'id', 'ttcl_version_fk')->restrictOnDelete();
                $table->string('action', 48)->index('ttcl_action_idx');
                $table->foreignId('actor_user_id')->nullable()->constrained('users', 'id', 'ttcl_actor_fk')->nullOnDelete();
                $table->text('reason')->nullable();
                $table->json('diff_summary')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['timetable_version_id', 'created_at'], 'ttcl_ver_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_change_logs');
        Schema::dropIfExists('timetable_exceptions');
        Schema::dropIfExists('timetable_entry_teachers');
        Schema::dropIfExists('timetable_entries');
        Schema::dropIfExists('timetable_versions');
    }
};
