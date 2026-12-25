<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exam_attempt_answers')) {
            Schema::create('exam_attempt_answers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
                $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
                $table->json('answer_payload')->nullable();
                $table->unsignedInteger('sequence_number')->default(0);
                $table->boolean('flagged_for_review')->default(false);
                $table->timestamp('saved_at')->nullable();
                $table->timestamps();

                $table->unique(['exam_attempt_id', 'question_id'], 'exam_attempt_answers_attempt_question_uq');
            });
        }

        if (! Schema::hasTable('exam_attempt_events')) {
            Schema::create('exam_attempt_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
                $table->string('event_type', 40); // started | autosaved | disconnected | reconnected | focus_lost | extended | invalidated | reopened | submitted | auto_submitted
                $table->json('payload')->nullable();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['exam_attempt_id', 'created_at'], 'exam_attempt_events_attempt_created_idx');
                $table->index(['exam_attempt_id', 'event_type'], 'exam_attempt_events_attempt_type_idx');
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
