<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exams')) {
            Schema::create('exams', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 60)->unique();
                $table->foreignId('exam_type_id')->constrained('exam_types')->cascadeOnDelete();
                $table->foreignId('exam_period_id')->nullable()->constrained('exam_periods')->nullOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('grade_level_id')->constrained('grade_levels')->cascadeOnDelete();
                $table->string('title');
                $table->decimal('max_score', 6, 2)->default(100.00);
                $table->decimal('pass_mark', 6, 2)->default(50.00);
                $table->unsignedSmallInteger('duration_minutes')->default(60);
                $table->timestamp('window_start_at')->nullable();
                $table->timestamp('window_end_at')->nullable();
                $table->string('delivery_mode', 20)->default('paper'); // paper | online
                $table->unsignedTinyInteger('attempts_allowed')->default(1);
                $table->string('scoring_rule', 20)->default('best'); // best | latest | first | average
                $table->text('instructions')->nullable();
                $table->string('status', 30)->default('draft');
                $table->string('grading_status', 30)->default('not_started');
                $table->timestamp('published_at')->nullable();
                $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['branch_id', 'academic_year_id', 'status'], 'exams_branch_year_status_idx');
                $table->index(['exam_period_id', 'status'], 'exams_period_status_idx');
                $table->index(['subject_id', 'grade_level_id'], 'exams_subject_grade_idx');
            });
        }

        if (! Schema::hasTable('exam_target_classes')) {
            Schema::create('exam_target_classes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['exam_id', 'school_class_id'], 'exam_target_classes_uq');
            });
        }

        if (! Schema::hasTable('exam_state_histories')) {
            Schema::create('exam_state_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
                $table->string('machine', 20); // exam | grading
                $table->string('from_status', 30)->nullable();
                $table->string('to_status', 30);
                $table->text('reason')->nullable();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['exam_id', 'machine', 'created_at'], 'exam_state_histories_exam_machine_idx');
            });
        }

        if (! Schema::hasTable('exam_participations')) {
            Schema::create('exam_participations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('student_enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete();
                $table->string('status', 30)->default('expected'); // expected | present | absent | absent_excused | withdrawn | cancelled
                $table->text('reason')->nullable();
                $table->foreignId('attendance_excuse_id')->nullable()->constrained('attendance_excuses')->nullOnDelete();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('recorded_at')->nullable();
                $table->timestamps();

                $table->unique(['exam_id', 'student_id'], 'exam_participations_exam_student_uq');
                $table->index(['exam_id', 'status'], 'exam_participations_exam_status_idx');
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
