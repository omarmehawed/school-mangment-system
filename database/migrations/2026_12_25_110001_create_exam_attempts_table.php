<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exam_attempts')) {
            Schema::create('exam_attempts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->unsignedTinyInteger('attempt_number')->default(1);
                $table->string('status', 30)->default('not_started'); // not_started | in_progress | submitted | auto_submitted | expired | abandoned | invalidated
                $table->timestamp('started_at')->nullable();
                $table->timestamp('deadline_at')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->unsignedSmallInteger('extra_time_minutes')->default(0);
                $table->unsignedBigInteger('random_seed');
                $table->unsignedInteger('last_sequence_number')->default(0);
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->text('invalidation_reason')->nullable();
                $table->text('reopen_reason')->nullable();
                $table->timestamps();

                $table->unique(['exam_id', 'student_id', 'attempt_number'], 'exam_attempts_exam_student_num_uq');
                $table->index(['exam_id', 'status'], 'exam_attempts_exam_status_idx');
                $table->index(['status', 'deadline_at'], 'exam_attempts_status_deadline_idx');
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
