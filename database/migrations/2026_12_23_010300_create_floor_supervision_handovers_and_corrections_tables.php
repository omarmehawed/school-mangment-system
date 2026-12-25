<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('class_supervision_sessions')) {
            Schema::create('class_supervision_sessions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
                $table->date('session_date')->index();
                $table->foreignId('timetable_entry_id')->nullable()->constrained('timetable_entries')->nullOnDelete();
                $table->foreignId('supervisor_user_id')->constrained('users')->restrictOnDelete();
                $table->string('reason', 32); // teacher_absent | teacher_late | no_teacher_assigned | other
                $table->string('reason_note', 500)->nullable();
                $table->timestamp('started_at');
                $table->timestamp('ended_at')->nullable();
                $table->string('status', 20)->default('active')->index(); // active | handed_over | ended
                $table->foreignId('handed_over_to_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('handover_note')->nullable();
                $table->foreignId('behavioral_incident_id')->nullable()->constrained('behavioral_incidents')->nullOnDelete();
                $table->timestamps();

                $table->index(['branch_id', 'session_date', 'status'], 'css_branch_date_status_idx');
            });
        }

        if (! Schema::hasTable('attendance_handovers')) {
            Schema::create('attendance_handovers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('attendance_session_id')->constrained('attendance_sessions')->cascadeOnDelete();
                $table->foreignId('handed_over_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('target_role', 64)->default('Student Affairs Officer');
                $table->timestamp('handed_over_at');
                $table->timestamp('received_at')->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending | received | returned
                $table->text('return_note')->nullable();
                $table->timestamps();

                $table->index(['attendance_session_id', 'status'], 'att_ho_sess_status_idx');
            });
        }

        if (! Schema::hasTable('attendance_corrections')) {
            Schema::create('attendance_corrections', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('attendance_session_id')->constrained('attendance_sessions')->cascadeOnDelete();
                $table->foreignId('attendance_record_id')->nullable()->constrained('attendance_records')->nullOnDelete();
                $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
                $table->json('original_value')->nullable();
                $table->json('requested_value');
                $table->text('reason');
                $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
                $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_note')->nullable();
                $table->timestamps();

                $table->index(['attendance_session_id', 'status'], 'att_corr_sess_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_corrections');
        Schema::dropIfExists('attendance_handovers');
        Schema::dropIfExists('class_supervision_sessions');
    }
};
