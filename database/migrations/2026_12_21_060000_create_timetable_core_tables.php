<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('timetable_settings')) {
            Schema::create('timetable_settings', function (Blueprint $table): void {
                $table->id();
                $table->unsignedTinyInteger('singleton_key')->default(1)->unique();
                $table->string('default_availability_policy', 32)->default('branch_hours_available'); // branch_hours_available | require_explicit_rules
                $table->string('classroom_capacity_policy', 32)->default('active_enrollment'); // active_enrollment | class_capacity | threshold_percent
                $table->unsignedTinyInteger('capacity_threshold_percent')->default(100);
                $table->unsignedTinyInteger('max_periods_per_day_default')->default(6);
                $table->unsignedTinyInteger('max_periods_per_week_default')->default(24);
                $table->unsignedTinyInteger('max_consecutive_periods_default')->default(3);
                $table->unsignedSmallInteger('min_break_minutes_between_blocks')->default(0);
                $table->unsignedSmallInteger('min_branch_travel_minutes')->default(30);
                $table->boolean('require_specialization_match')->default(false);
                $table->boolean('allow_incomplete_publish_with_override')->default(false);
                $table->boolean('require_approval_before_publish')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('timetable_templates')) {
            Schema::create('timetable_templates', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->string('name_en', 160);
                $table->string('name_ar', 160);
                $table->string('code', 48);
                $table->string('shift_name', 80)->nullable();
                $table->text('description')->nullable();
                $table->date('effective_from')->nullable();
                $table->date('effective_to')->nullable();
                $table->string('status', 24)->default('active')->index(); // active | archived
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['branch_id', 'code'], 'tt_templates_branch_code_uq');
            });
        }

        if (! Schema::hasTable('timetable_template_periods')) {
            Schema::create('timetable_template_periods', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('timetable_template_id')->constrained('timetable_templates')->restrictOnDelete();
                $table->string('period_name_en', 120);
                $table->string('period_name_ar', 120);
                $table->unsignedTinyInteger('period_number');
                $table->unsignedTinyInteger('day_of_week')->nullable(); // 0=Sun..6=Sat; null = all working days
                $table->time('start_time');
                $table->time('end_time');
                $table->string('period_type', 24)->default('teaching'); // teaching | break | lunch | assembly | prayer_break | activity | other
                $table->unsignedSmallInteger('display_order')->default(1);
                $table->string('status', 24)->default('active')->index();
                $table->timestamps();

                $table->index(['timetable_template_id', 'day_of_week', 'display_order'], 'ttp_tpl_day_order_idx');
            });
        }

        if (! Schema::hasTable('class_subject_requirements')) {
            Schema::create('class_subject_requirements', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
                $table->foreignId('subject_offering_id')->constrained('subject_offerings')->restrictOnDelete();
                $table->unsignedTinyInteger('weekly_periods_required');
                $table->unsignedTinyInteger('max_periods_per_day')->nullable();
                $table->json('preferred_days')->nullable();
                $table->boolean('consecutive_periods_preferred')->default(false);
                $table->unsignedTinyInteger('minimum_separation_days')->nullable();
                $table->string('required_classroom_type', 48)->nullable();
                $table->json('required_facilities')->nullable();
                $table->boolean('requires_physical_classroom')->default(true);
                $table->string('delivery_mode', 24)->default('in_person'); // in_person | hybrid | online_sync | lab | activity
                $table->string('status', 24)->default('active')->index();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['school_class_id', 'subject_offering_id'], 'csr_class_offering_uq');
            });
        }

        // Additive extension of existing Phase 07 teaching_assignments table (single source of truth)
        if (Schema::hasTable('teaching_assignments')) {
            Schema::table('teaching_assignments', function (Blueprint $table): void {
                if (! Schema::hasColumn('teaching_assignments', 'class_subject_requirement_id')) {
                    $table->foreignId('class_subject_requirement_id')
                        ->nullable()
                        ->after('academic_term_id')
                        ->constrained('class_subject_requirements', 'id', 'ta_csr_fk')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('teaching_assignments', 'assignment_role')) {
                    $table->string('assignment_role', 24)->default('primary')->after('is_co_teacher'); // primary | co_teacher | assistant
                }
                if (! Schema::hasColumn('teaching_assignments', 'status')) {
                    $table->string('status', 24)->default('active')->after('is_active')->index('ta_status_idx'); // active | ended | archived
                }
            });
        }

        if (! Schema::hasTable('teacher_workload_rules')) {
            Schema::create('teacher_workload_rules', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('teacher_profile_id')->constrained('teacher_profiles')->restrictOnDelete();
                $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
                $table->unsignedTinyInteger('max_periods_per_day')->default(6);
                $table->unsignedTinyInteger('max_periods_per_week')->default(24);
                $table->unsignedTinyInteger('max_consecutive_periods')->default(3);
                $table->unsignedSmallInteger('max_daily_teaching_minutes')->nullable();
                $table->unsignedSmallInteger('min_break_minutes')->default(0);
                $table->unsignedSmallInteger('min_branch_travel_minutes')->default(30);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['teacher_profile_id', 'academic_year_id'], 'twr_teacher_year_uq');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_workload_rules');

        if (Schema::hasTable('teaching_assignments')) {
            Schema::table('teaching_assignments', function (Blueprint $table): void {
                if (Schema::hasColumn('teaching_assignments', 'class_subject_requirement_id')) {
                    $table->dropForeign('ta_csr_fk');
                    $table->dropColumn('class_subject_requirement_id');
                }
                if (Schema::hasColumn('teaching_assignments', 'assignment_role')) {
                    $table->dropColumn('assignment_role');
                }
                if (Schema::hasColumn('teaching_assignments', 'status')) {
                    $table->dropIndex('ta_status_idx');
                    $table->dropColumn('status');
                }
            });
        }

        Schema::dropIfExists('class_subject_requirements');
        Schema::dropIfExists('timetable_template_periods');
        Schema::dropIfExists('timetable_templates');
        Schema::dropIfExists('timetable_settings');
    }
};
