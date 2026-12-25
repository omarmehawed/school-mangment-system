<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('questions')) {
            Schema::create('questions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->string('type', 30); // mcq | true_false | short_answer | essay
                $table->json('extensible_meta')->nullable();
                $table->text('text');
                $table->decimal('default_points', 6, 2)->default(1.00);
                $table->string('exact_match_answer', 500)->nullable();
                $table->text('explanation')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 20)->default('active'); // active | archived
                $table->timestamps();

                $table->index(['subject_id', 'type', 'status'], 'questions_subject_type_status_idx');
            });
        }

        if (! Schema::hasTable('question_options')) {
            Schema::create('question_options', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
                $table->text('text');
                $table->boolean('is_correct')->default(false);
                $table->unsignedSmallInteger('display_order')->default(1);
                $table->timestamps();

                $table->index(['question_id', 'display_order'], 'question_options_question_order_idx');
            });
        }

        if (! Schema::hasTable('homework')) {
            Schema::create('homework', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('learning_space_id')->constrained('learning_spaces')->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
                $table->foreignId('learning_unit_id')->nullable()->constrained('learning_units')->nullOnDelete();
                $table->foreignId('lesson_id')->nullable()->constrained('lessons')->nullOnDelete();
                $table->uuid('homework_group_id')->nullable()->index();
                $table->string('title');
                $table->longText('instructions')->nullable();
                $table->timestamp('assigned_at')->nullable();
                $table->timestamp('due_at')->nullable();
                $table->decimal('max_score', 6, 2)->nullable();
                $table->string('submission_type', 20)->default('mixed'); // text | file | objective | mixed | no_submission
                $table->boolean('allow_late')->default(false);
                $table->decimal('late_penalty_percent', 5, 2)->nullable();
                $table->unsignedSmallInteger('max_attempts')->default(1);
                $table->string('status', 20)->default('draft'); // draft | scheduled | published | closed | archived
                $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->string('show_answers_after', 30)->default('after_grading_release'); // never | after_grading_release | after_due_date
                $table->timestamp('grades_released_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['school_class_id', 'due_at', 'status'], 'homework_class_due_status_idx');
                $table->index(['learning_space_id', 'status'], 'homework_space_status_idx');
            });
        }

        if (! Schema::hasTable('homework_questions')) {
            Schema::create('homework_questions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('homework_id')->constrained('homework')->cascadeOnDelete();
                $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
                $table->decimal('points', 6, 2)->default(1.00);
                $table->unsignedSmallInteger('display_order')->default(1);
                $table->json('question_snapshot')->nullable();
                $table->timestamps();

                $table->unique(['homework_id', 'question_id'], 'homework_questions_hw_q_uq');
            });
        }

        if (! Schema::hasTable('homework_attachments')) {
            Schema::create('homework_attachments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('homework_id')->constrained('homework')->cascadeOnDelete();
                $table->foreignId('learning_resource_id')->constrained('learning_resources')->cascadeOnDelete();
                $table->unsignedSmallInteger('display_order')->default(1);
                $table->timestamps();

                $table->unique(['homework_id', 'learning_resource_id'], 'homework_attachments_hw_res_uq');
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
