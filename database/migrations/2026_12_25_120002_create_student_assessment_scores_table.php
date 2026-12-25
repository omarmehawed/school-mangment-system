<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('student_assessment_scores')) {
            Schema::create('student_assessment_scores', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
                $table->foreignId('grading_component_id')->constrained('grading_components')->cascadeOnDelete();
                $table->string('source_type', 30); // homework_summary | exam_summary | manual
                $table->string('source_ref', 100);
                $table->decimal('score', 8, 2)->nullable();
                $table->decimal('max_score', 8, 2);
                $table->string('status', 20)->default('draft'); // draft | submitted | approved
                $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();

                $table->unique(
                    [
                        'student_id',
                        'subject_id',
                        'academic_year_id',
                        'academic_term_id',
                        'grading_component_id',
                        'source_type',
                        'source_ref',
                    ],
                    'sas_unique_source',
                );
                $table->index(['student_enrollment_id', 'subject_id'], 'sas_enrollment_subject_idx');
                $table->index(['academic_year_id', 'academic_term_id', 'status'], 'sas_period_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_assessment_scores');
    }
};
