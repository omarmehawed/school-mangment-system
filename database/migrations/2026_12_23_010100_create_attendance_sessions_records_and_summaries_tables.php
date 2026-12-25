<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('attendance_sessions')) {
            Schema::create('attendance_sessions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
                $table->date('session_date')->index();
                $table->string('session_type', 16)->default('daily'); // daily | period
                $table->foreignId('timetable_entry_id')->nullable()->constrained('timetable_entries')->nullOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 20)->default('open')->index(); // open | submitted | approved | locked
                $table->timestamp('submitted_at')->nullable();
                $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('locked_at')->nullable();
                $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('calendar_override_reason', 500)->nullable();
                $table->unsignedSmallInteger('reopen_count')->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(
                    ['school_class_id', 'session_date', 'session_type', 'timetable_entry_id'],
                    'att_sess_class_date_type_slot_uq'
                );
                $table->index(['branch_id', 'session_date', 'status'], 'att_sess_branch_date_status_idx');
            });
        }

        if (! Schema::hasTable('attendance_session_reopens')) {
            Schema::create('attendance_session_reopens', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('attendance_session_id')->constrained('attendance_sessions')->cascadeOnDelete();
                $table->foreignId('reopened_by')->constrained('users')->restrictOnDelete();
                $table->string('previous_status', 20);
                $table->text('reason');
                $table->timestamp('reopened_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('attendance_records')) {
            Schema::create('attendance_records', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('attendance_session_id')->constrained('attendance_sessions')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
                $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->restrictOnDelete();
                $table->string('recorded_status', 16)->index(); // present | absent | late
                $table->time('arrival_time')->nullable();
                $table->unsignedSmallInteger('delay_minutes')->nullable();
                $table->boolean('absent_from_period_flag')->default(false);
                $table->boolean('daily_absent_conflict_flag')->default(false);
                $table->string('note', 500)->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('recorded_at')->nullable();
                $table->timestamps();

                $table->unique(['attendance_session_id', 'student_id'], 'att_rec_session_student_uq');
                $table->index(['student_id', 'recorded_status'], 'att_rec_student_status_idx');
            });
        }

        if (! Schema::hasTable('attendance_daily_summaries')) {
            Schema::create('attendance_daily_summaries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
                $table->date('summary_date')->index();
                $table->unsignedSmallInteger('expected')->default(0);
                $table->unsignedSmallInteger('present')->default(0);
                $table->unsignedSmallInteger('absent')->default(0);
                $table->unsignedSmallInteger('late')->default(0);
                $table->unsignedSmallInteger('excused')->default(0);
                $table->unsignedSmallInteger('not_recorded')->default(0);
                $table->unsignedSmallInteger('left_early')->default(0);
                $table->boolean('is_day_closed')->default(false);
                $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();

                $table->unique(['school_class_id', 'summary_date'], 'att_sum_class_date_uq');
                $table->index(['branch_id', 'summary_date'], 'att_sum_branch_date_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_daily_summaries');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_session_reopens');
        Schema::dropIfExists('attendance_sessions');
    }
};
