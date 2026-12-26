<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lms_quizzes')) {
            Schema::create('lms_quizzes', function (Blueprint $table): void {
                $table->id();
                $table->string('title');
                $table->text('description')->nullable();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->decimal('max_score', 6, 2)->default(10.00);
                $table->decimal('pass_mark', 6, 2)->default(5.00);
                $table->unsignedSmallInteger('duration_minutes')->default(30);
                $table->timestamp('available_from')->nullable();
                $table->timestamp('available_until')->nullable();
                $table->unsignedTinyInteger('max_attempts')->default(1);
                $table->string('status', 20)->default('draft'); // draft | published | closed | archived
                $table->boolean('shuffle_questions')->default(false);
                $table->boolean('shuffle_options')->default(false);
                $table->boolean('fullscreen_required')->default(false);
                $table->boolean('copy_paste_restricted')->default(false);
                $table->boolean('warnings_enabled')->default(false);
                $table->unsignedTinyInteger('max_warnings')->default(0); // 0..3
                $table->string('warning_action', 20)->default('flag_only'); // flag_only | warn | auto_submit
                $table->boolean('manual_review_flag')->default(false);
                $table->timestamp('grades_published_at')->nullable();
                $table->timestamps();

                $table->index(['branch_id', 'academic_year_id', 'status'], 'lms_quizzes_branch_year_status_idx');
                $table->index(['subject_id', 'status'], 'lms_quizzes_subject_status_idx');
                $table->index(['created_by'], 'lms_quizzes_creator_idx');
            });
        }

        if (! Schema::hasTable('lms_quiz_target_classes')) {
            Schema::create('lms_quiz_target_classes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lms_quiz_id')->constrained('lms_quizzes')->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['lms_quiz_id', 'school_class_id'], 'lms_quiz_target_classes_uq');
            });
        }

        if (! Schema::hasTable('lms_quiz_questions')) {
            Schema::create('lms_quiz_questions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lms_quiz_id')->constrained('lms_quizzes')->cascadeOnDelete();
                $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
                $table->unsignedSmallInteger('display_order')->default(1);
                $table->decimal('points', 6, 2)->default(1.00);
                $table->timestamps();

                $table->unique(['lms_quiz_id', 'question_id'], 'lms_quiz_questions_uq');
                $table->index(['lms_quiz_id', 'display_order'], 'lms_quiz_questions_order_idx');
            });
        }

        if (! Schema::hasTable('lms_quiz_attempts')) {
            Schema::create('lms_quiz_attempts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lms_quiz_id')->constrained('lms_quizzes')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->unsignedTinyInteger('attempt_number')->default(1);
                $table->string('status', 30)->default('in_progress'); // in_progress | submitted | auto_submitted | graded | published
                $table->timestamp('started_at')->nullable();
                $table->timestamp('deadline_at')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('local_finalized_at')->nullable();
                $table->timestamp('pending_sync_at')->nullable();
                $table->unsignedInteger('last_sequence_number')->default(0);
                $table->unsignedBigInteger('random_seed')->default(1);
                $table->decimal('auto_score', 6, 2)->nullable();
                $table->decimal('earned_score', 6, 2)->nullable();
                $table->unsignedTinyInteger('warning_count')->default(0);
                $table->boolean('flagged_for_review')->default(false);
                $table->text('teacher_feedback')->nullable();
                $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('graded_at')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();

                $table->unique(['lms_quiz_id', 'student_id', 'attempt_number'], 'lms_quiz_attempts_uq');
                $table->index(['lms_quiz_id', 'status'], 'lms_quiz_attempts_quiz_status_idx');
            });
        }

        if (! Schema::hasTable('lms_quiz_answers')) {
            Schema::create('lms_quiz_answers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lms_quiz_attempt_id')->constrained('lms_quiz_attempts')->cascadeOnDelete();
                $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
                $table->foreignId('selected_option_id')->nullable()->constrained('question_options')->nullOnDelete();
                $table->text('text_answer')->nullable();
                $table->json('answer_payload')->nullable();
                $table->unsignedInteger('sequence_number')->default(0);
                $table->boolean('is_correct')->nullable();
                $table->decimal('earned_points', 6, 2)->nullable();
                $table->text('teacher_feedback')->nullable();
                $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('graded_at')->nullable();
                $table->timestamp('saved_at')->nullable();
                $table->timestamps();

                $table->unique(['lms_quiz_attempt_id', 'question_id'], 'lms_quiz_answers_uq');
            });
        }

        if (! Schema::hasTable('lms_quiz_templates')) {
            Schema::create('lms_quiz_templates', function (Blueprint $table): void {
                $table->id();
                $table->string('title');
                $table->text('description')->nullable();
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('schema_version', 20)->default('1.0');
                $table->json('config')->nullable();
                $table->json('questions_snapshot')->nullable();
                $table->boolean('is_shared')->default(true);
                $table->timestamps();

                $table->index(['subject_id', 'is_shared'], 'lms_quiz_templates_subject_shared_idx');
                $table->index(['created_by'], 'lms_quiz_templates_creator_idx');
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
