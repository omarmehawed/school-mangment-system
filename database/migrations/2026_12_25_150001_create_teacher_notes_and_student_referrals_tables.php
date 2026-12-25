<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('teacher_notes')) {
            Schema::create('teacher_notes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('staff_profile_id')->constrained('staff_profiles')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
                $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
                $table->string('category', 40);
                $table->text('content');
                $table->string('visibility', 40);
                $table->date('note_date');
                $table->timestamps();

                $table->index(['staff_profile_id', 'note_date']);
                $table->index(['student_id', 'note_date']);
                $table->index('visibility');
            });
        }

        if (! Schema::hasTable('student_referrals')) {
            Schema::create('student_referrals', function (Blueprint $table): void {
                $table->id();
                $table->string('referral_number', 50)->unique();
                $table->foreignId('staff_profile_id')->constrained('staff_profiles')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
                $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
                $table->string('target_department', 50);
                $table->text('reason');
                $table->string('priority', 20)->default('normal');
                $table->string('status', 30)->default('submitted');
                $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('decision_note')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->index(['staff_profile_id', 'status']);
                $table->index(['student_id', 'status']);
                $table->index(['target_department', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_referrals');
        Schema::dropIfExists('teacher_notes');
    }
};
