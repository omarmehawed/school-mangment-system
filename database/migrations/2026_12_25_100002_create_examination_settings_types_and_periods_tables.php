<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('examination_settings')) {
            Schema::create('examination_settings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('default_timetable_behavior', 30)->default('flag_only'); // normal | flag_only | suspend_regular
                $table->boolean('anonymous_grading_enabled')->default(false);
                $table->decimal('default_pass_mark_percent', 5, 2)->default(50.00);
                $table->boolean('auto_normalize_paper_points')->default(true);
                $table->timestamps();

                $table->unique('branch_id', 'examination_settings_branch_uq');
            });
        }

        if (! Schema::hasTable('exam_types')) {
            Schema::create('exam_types', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name_en', 150);
                $table->string('name_ar', 150);
                $table->boolean('allows_online')->default(true);
                $table->boolean('allows_paper')->default(true);
                $table->boolean('needs_committees')->default(false);
                $table->boolean('needs_invigilators')->default(false);
                $table->boolean('retake_allowed')->default(false);
                $table->boolean('auto_grading_allowed')->default(true);
                $table->foreignId('grading_component_id')->nullable()->constrained('grading_components')->nullOnDelete();
                $table->boolean('separate_pass_mark')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index('is_active', 'exam_types_active_idx');
            });
        }

        if (! Schema::hasTable('exam_periods')) {
            Schema::create('exam_periods', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
                $table->string('name_en', 180);
                $table->string('name_ar', 180);
                $table->date('start_date');
                $table->date('end_date');
                $table->string('timetable_behavior', 30)->default('flag_only'); // normal | flag_only | suspend_regular
                $table->string('status', 20)->default('draft'); // draft | active | closed | archived
                $table->timestamps();

                $table->index(['branch_id', 'academic_year_id', 'status'], 'exam_periods_branch_year_status_idx');
            });
        }

        if (! Schema::hasTable('exam_period_grade_levels')) {
            Schema::create('exam_period_grade_levels', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_period_id')->constrained('exam_periods')->cascadeOnDelete();
                $table->foreignId('grade_level_id')->constrained('grade_levels')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['exam_period_id', 'grade_level_id'], 'exam_period_grade_levels_uq');
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
