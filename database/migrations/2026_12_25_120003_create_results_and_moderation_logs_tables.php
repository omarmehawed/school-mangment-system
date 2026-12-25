<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('subject_results')) {
            Schema::create('subject_results', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
                $table->foreignId('grading_policy_id')->constrained('grading_policies')->cascadeOnDelete();
                $table->unsignedInteger('policy_version')->default(1);
                $table->unsignedInteger('version')->default(1);
                $table->boolean('is_current')->default(true);
                $table->boolean('is_dirty')->default(false);
                $table->longText('inputs_snapshot');
                $table->longText('outputs_snapshot');
                $table->decimal('final_score', 8, 2);
                $table->decimal('max_score', 8, 2);
                $table->decimal('percentage', 6, 2);
                $table->string('grade_label', 50)->nullable();
                $table->decimal('gpa_value', 5, 2)->nullable();
                $table->boolean('passed');
                $table->string('academic_decision', 50)->nullable();
                $table->unsignedSmallInteger('class_rank')->nullable();
                $table->string('status', 20)->default('draft'); // draft | calculated | reviewed | approved | published
                $table->foreignId('calculated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->text('withdrawn_reason')->nullable();
                $table->timestamps();

                $table->index(
                    ['student_id', 'subject_id', 'academic_year_id', 'academic_term_id', 'is_current'],
                    'sr_student_subj_period_cur_idx',
                );
                $table->index(
                    ['school_class_id', 'academic_year_id', 'academic_term_id', 'status'],
                    'sr_class_period_status_idx',
                );
            });
        }

        if (! Schema::hasTable('term_results')) {
            Schema::create('term_results', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
                $table->foreignId('grading_policy_id')->constrained('grading_policies')->cascadeOnDelete();
                $table->unsignedInteger('policy_version')->default(1);
                $table->unsignedInteger('version')->default(1);
                $table->boolean('is_current')->default(true);
                $table->boolean('is_dirty')->default(false);
                $table->longText('inputs_snapshot');
                $table->longText('outputs_snapshot');
                $table->decimal('total_score', 8, 2);
                $table->decimal('max_score', 8, 2);
                $table->decimal('percentage', 6, 2);
                $table->string('grade_label', 50)->nullable();
                $table->decimal('gpa_value', 5, 2)->nullable();
                $table->boolean('passed');
                $table->string('academic_decision', 50)->nullable();
                $table->unsignedSmallInteger('class_rank')->nullable();
                $table->string('status', 20)->default('draft'); // draft | calculated | reviewed | approved | published
                $table->foreignId('calculated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->text('withdrawn_reason')->nullable();
                $table->timestamps();

                $table->index(
                    ['student_id', 'academic_year_id', 'academic_term_id', 'is_current'],
                    'tr_student_period_cur_idx',
                );
                $table->index(
                    ['school_class_id', 'academic_year_id', 'academic_term_id', 'status'],
                    'tr_class_period_status_idx',
                );
            });
        }

        if (! Schema::hasTable('annual_results')) {
            Schema::create('annual_results', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->foreignId('grading_policy_id')->constrained('grading_policies')->cascadeOnDelete();
                $table->unsignedInteger('policy_version')->default(1);
                $table->unsignedInteger('version')->default(1);
                $table->boolean('is_current')->default(true);
                $table->boolean('is_dirty')->default(false);
                $table->longText('inputs_snapshot');
                $table->longText('outputs_snapshot');
                $table->decimal('total_score', 8, 2);
                $table->decimal('max_score', 8, 2);
                $table->decimal('percentage', 6, 2);
                $table->string('grade_label', 50)->nullable();
                $table->decimal('gpa_value', 5, 2)->nullable();
                $table->boolean('passed');
                $table->string('academic_decision', 50)->nullable();
                $table->unsignedSmallInteger('class_rank')->nullable();
                $table->string('status', 20)->default('draft'); // draft | calculated | reviewed | approved | published
                $table->foreignId('calculated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->text('withdrawn_reason')->nullable();
                $table->timestamps();

                $table->index(
                    ['student_id', 'academic_year_id', 'is_current'],
                    'ar_student_year_cur_idx',
                );
                $table->index(
                    ['school_class_id', 'academic_year_id', 'status'],
                    'ar_class_year_status_idx',
                );
            });
        }

        if (! Schema::hasTable('result_moderation_logs')) {
            Schema::create('result_moderation_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('result_type', 20); // subject | term | annual
                $table->unsignedBigInteger('result_id');
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 50);
                $table->text('note')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['result_type', 'result_id', 'created_at'], 'rml_result_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('result_moderation_logs');
        Schema::dropIfExists('annual_results');
        Schema::dropIfExists('term_results');
        Schema::dropIfExists('subject_results');
    }
};
