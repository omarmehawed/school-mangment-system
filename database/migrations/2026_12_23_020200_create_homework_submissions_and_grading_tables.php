<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('homework_submissions')) {
            Schema::create('homework_submissions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('homework_id')->constrained('homework')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
                $table->unsignedSmallInteger('attempt_number')->default(1);
                $table->string('status', 30)->default('draft'); // draft | submitted | late_submitted | under_review | graded | returned | resubmission_required
                $table->longText('text_answer')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->boolean('is_late')->default(false);
                $table->decimal('earned_score', 6, 2)->nullable();
                $table->decimal('auto_score', 6, 2)->nullable();
                $table->text('feedback')->nullable();
                $table->string('feedback_attachment_path', 500)->nullable();
                $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('graded_at')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->timestamps();

                $table->unique(['homework_id', 'student_id', 'attempt_number'], 'hw_submissions_hw_stu_attempt_uq');
                $table->index(['homework_id', 'status'], 'hw_submissions_hw_status_idx');
            });
        }

        if (! Schema::hasTable('homework_submission_files')) {
            Schema::create('homework_submission_files', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('homework_submission_id')->constrained('homework_submissions')->cascadeOnDelete();
                $table->string('disk', 30)->default('local');
                $table->string('disk_path', 500);
                $table->string('original_name');
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('size_bytes');
                $table->unsignedSmallInteger('display_order')->default(1);
                $table->timestamps();

                $table->index(['homework_submission_id', 'display_order'], 'hw_sub_files_sub_order_idx');
            });
        }

        if (! Schema::hasTable('homework_answers')) {
            Schema::create('homework_answers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('homework_submission_id')->constrained('homework_submissions')->cascadeOnDelete();
                $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
                $table->foreignId('selected_option_id')->nullable()->constrained('question_options')->nullOnDelete();
                $table->text('text_answer')->nullable();
                $table->boolean('is_correct')->nullable();
                $table->decimal('earned_points', 6, 2)->nullable();
                $table->text('feedback')->nullable();
                $table->timestamps();

                $table->unique(['homework_submission_id', 'question_id'], 'hw_answers_sub_q_uq');
            });
        }

        if (! Schema::hasTable('homework_grading_logs')) {
            Schema::create('homework_grading_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('homework_submission_id')->constrained('homework_submissions')->cascadeOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 40);
                $table->decimal('old_score', 6, 2)->nullable();
                $table->decimal('new_score', 6, 2)->nullable();
                $table->string('old_status', 30)->nullable();
                $table->string('new_status', 30)->nullable();
                $table->text('note')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['homework_submission_id', 'created_at'], 'hw_grading_logs_sub_created_idx');
            });
        }

        if (! Schema::hasTable('homework_completion_marks')) {
            Schema::create('homework_completion_marks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('homework_id')->constrained('homework')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->string('state', 20)->default('not_done'); // done | partial | not_done
                $table->string('note', 500)->nullable();
                $table->decimal('points', 6, 2)->nullable();
                $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('marked_at')->nullable();
                $table->timestamps();

                $table->unique(['homework_id', 'student_id'], 'hw_completion_marks_hw_stu_uq');
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
