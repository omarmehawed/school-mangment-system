<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exam_scores')) {
            Schema::create('exam_scores', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->decimal('raw_score', 8, 2)->nullable();
                $table->decimal('normalized_score', 8, 2)->nullable();
                $table->foreignId('grader_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('anonymous_code', 64)->nullable();
                $table->string('status', 20)->default('draft'); // draft | graded | moderated | approved
                $table->timestamp('graded_at')->nullable();
                $table->timestamps();

                $table->unique(['exam_id', 'student_id'], 'exam_scores_exam_student_uq');
                $table->index(['exam_id', 'status'], 'exam_scores_exam_status_idx');
                $table->index(['exam_id', 'anonymous_code'], 'exam_scores_exam_anon_idx');
            });
        }

        if (! Schema::hasTable('exam_question_scores')) {
            Schema::create('exam_question_scores', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_score_id')->constrained('exam_scores')->cascadeOnDelete();
                $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
                $table->decimal('points_awarded', 6, 2)->nullable();
                $table->decimal('max_points', 6, 2)->default(1.00);
                $table->string('status', 20)->default('pending'); // pending | graded | cancelled | adjusted
                $table->foreignId('grader_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('note')->nullable();
                $table->timestamps();

                $table->unique(['exam_score_id', 'question_id'], 'exam_question_scores_score_q_uq');
            });
        }

        if (! Schema::hasTable('exam_grading_logs')) {
            Schema::create('exam_grading_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_score_id')->constrained('exam_scores')->cascadeOnDelete();
                $table->foreignId('question_id')->nullable()->constrained('questions')->nullOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 50);
                $table->decimal('old_score', 8, 2)->nullable();
                $table->decimal('new_score', 8, 2)->nullable();
                $table->text('reason')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['exam_score_id', 'created_at'], 'exam_grading_logs_score_created_idx');
            });
        }

        if (! Schema::hasTable('exam_incidents')) {
            Schema::create('exam_incidents', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
                $table->foreignId('exam_committee_id')->nullable()->constrained('exam_committees')->nullOnDelete();
                $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
                $table->string('incident_type', 60);
                $table->text('description');
                $table->string('evidence_path', 500)->nullable();
                $table->string('status', 20)->default('open'); // open | under_review | resolved
                $table->text('resolution_note')->nullable();
                $table->foreignId('escalated_behavior_incident_id')->nullable()->constrained('behavioral_incidents')->nullOnDelete();
                $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['exam_id', 'status'], 'exam_incidents_exam_status_idx');
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
