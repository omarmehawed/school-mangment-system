<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('promotion_runs')) {
            Schema::create('promotion_runs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('from_academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->foreignId('to_academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->string('status', 20)->default('checklist'); // checklist | simulated | approved | executing | completed | failed
                $table->json('checklist_snapshot')->nullable();
                $table->json('summary_snapshot')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['branch_id', 'from_academic_year_id', 'status'], 'pr_branch_year_status_idx');
            });
        }

        if (! Schema::hasTable('promotion_run_items')) {
            Schema::create('promotion_run_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('promotion_run_id')->constrained('promotion_runs')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('from_enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
                $table->foreignId('from_grade_level_id')->constrained('grade_levels')->cascadeOnDelete();
                $table->foreignId('to_grade_level_id')->nullable()->constrained('grade_levels')->nullOnDelete();
                $table->string('decision', 20)->default('pending'); // promoted | repeating | graduated | transferred | withdrawn | pending
                $table->boolean('is_override')->default(false);
                $table->text('override_reason')->nullable();
                $table->foreignId('target_enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete();
                $table->text('error_message')->nullable();
                $table->timestamps();

                $table->unique(['promotion_run_id', 'student_id'], 'pri_run_student_uq');
                $table->index(['promotion_run_id', 'decision'], 'pri_run_decision_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_run_items');
        Schema::dropIfExists('promotion_runs');
    }
};
