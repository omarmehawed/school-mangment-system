<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grading_policies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_profile_id')->constrained('school_profiles')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->string('name_en', 191);
            $table->string('name_ar', 191);
            $table->string('grading_system', 32)->default('percentage');
            $table->string('stage_scope', 64)->nullable();
            $table->decimal('min_score', 6, 2)->default(0.00);
            $table->decimal('max_score', 6, 2)->default(100.00);
            $table->decimal('passing_score', 6, 2)->default(50.00);
            $table->unsignedTinyInteger('decimal_precision')->default(2);
            $table->string('rounding_rule', 24)->default('half_up');
            $table->string('status', 32)->default('active')->index();
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->timestamps();
        });

        Schema::create('grading_scales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('grading_policy_id')->constrained('grading_policies')->cascadeOnDelete();
            $table->string('label', 40);
            $table->decimal('min_score', 6, 2);
            $table->decimal('max_score', 6, 2);
            $table->decimal('gpa_value', 4, 2)->nullable();
            $table->string('description', 191)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('grading_components', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('grading_policy_id')->constrained('grading_policies')->cascadeOnDelete();
            $table->string('name_en', 150);
            $table->string('name_ar', 150);
            $table->decimal('weight', 5, 2);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('attendance_policies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_profile_id')->constrained('school_profiles')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('name_en', 191);
            $table->string('name_ar', 191);
            $table->string('mode', 24)->default('daily'); // daily, period, both
            $table->unsignedSmallInteger('grace_period_minutes')->default(10);
            $table->unsignedSmallInteger('late_threshold_minutes')->default(15);
            $table->unsignedSmallInteger('repeated_late_alert_count')->default(3);
            $table->boolean('excuse_required')->default(true);
            $table->boolean('parent_excuse_allowed')->default(true);
            $table->boolean('approval_required')->default(true);
            $table->unsignedSmallInteger('repeated_absence_threshold')->default(3);
            $table->boolean('guardian_notification_enabled')->default(true);
            $table->boolean('floor_supervisor_handover_required')->default(false);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('school_module_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_profile_id')->constrained('school_profiles')->cascadeOnDelete();
            $table->string('module_key', 64);
            $table->boolean('is_enabled')->default(false);
            $table->timestamp('enabled_at')->nullable();
            $table->timestamp('disabled_at')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->unique(['school_profile_id', 'module_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_module_settings');
        Schema::dropIfExists('attendance_policies');
        Schema::dropIfExists('grading_components');
        Schema::dropIfExists('grading_scales');
        Schema::dropIfExists('grading_policies');
    }
};
