<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exam_committees')) {
            Schema::create('exam_committees', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('exam_period_id')->nullable()->constrained('exam_periods')->nullOnDelete();
                $table->string('code', 60)->unique();
                $table->string('name_en', 180);
                $table->string('name_ar', 180);
                $table->string('type', 40)->default('standard');
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->index(['branch_id', 'exam_period_id', 'status'], 'exam_committees_branch_period_status_idx');
            });
        }

        if (! Schema::hasTable('exam_committee_rooms')) {
            Schema::create('exam_committee_rooms', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_committee_id')->constrained('exam_committees')->cascadeOnDelete();
                $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
                $table->unsignedSmallInteger('exam_capacity');
                $table->timestamps();

                $table->unique(['exam_committee_id', 'classroom_id'], 'exam_committee_rooms_uq');
            });
        }

        if (! Schema::hasTable('exam_seat_allocations')) {
            Schema::create('exam_seat_allocations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
                $table->foreignId('exam_committee_id')->constrained('exam_committees')->cascadeOnDelete();
                $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->string('seat_number', 40);
                $table->foreignId('allocated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['exam_id', 'student_id'], 'exam_seat_allocations_exam_student_uq');
                $table->unique(['exam_id', 'seat_number'], 'exam_seat_allocations_exam_seat_uq');
                $table->index(['exam_id', 'exam_committee_id', 'classroom_id'], 'exam_seat_allocations_exam_comm_room_idx');
            });
        }

        if (! Schema::hasTable('exam_seat_allocation_events')) {
            Schema::create('exam_seat_allocation_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_seat_allocation_id')->nullable()->constrained('exam_seat_allocations')->nullOnDelete();
                $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->string('event_type', 30); // allocated | reallocated | removed
                $table->foreignId('from_committee_id')->nullable()->constrained('exam_committees')->nullOnDelete();
                $table->foreignId('to_committee_id')->nullable()->constrained('exam_committees')->nullOnDelete();
                $table->foreignId('from_classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
                $table->foreignId('to_classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
                $table->string('from_seat_number', 40)->nullable();
                $table->string('to_seat_number', 40)->nullable();
                $table->text('reason')->nullable();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['exam_id', 'student_id', 'created_at'], 'exam_seat_alloc_events_exam_student_idx');
            });
        }

        if (! Schema::hasTable('exam_invigilator_assignments')) {
            Schema::create('exam_invigilator_assignments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
                $table->foreignId('exam_committee_id')->constrained('exam_committees')->cascadeOnDelete();
                $table->foreignId('staff_profile_id')->constrained('staff_profiles')->cascadeOnDelete();
                $table->string('role', 20)->default('primary'); // primary | assistant
                $table->foreignId('replaced_by_staff_id')->nullable()->constrained('staff_profiles')->nullOnDelete();
                $table->text('replacement_reason')->nullable();
                $table->text('end_report_note')->nullable();
                $table->timestamps();

                $table->index(['exam_id', 'exam_committee_id'], 'exam_invigilator_exam_comm_idx');
                $table->index(['staff_profile_id', 'exam_id'], 'exam_invigilator_staff_exam_idx');
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
