<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('attendance_excuses')) {
            Schema::create('attendance_excuses', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('attendance_record_id')->constrained('attendance_records')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
                $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
                $table->text('reason');
                $table->string('attachment_path', 500)->nullable();
                $table->string('attachment_mime', 120)->nullable();
                $table->string('status', 20)->default('submitted')->index(); // submitted | approved | rejected
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_note')->nullable();
                $table->timestamps();

                $table->index(['student_id', 'status'], 'att_exc_student_status_idx');
            });
        }

        if (! Schema::hasTable('authorized_pickups')) {
            Schema::create('authorized_pickups', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->string('full_name', 160);
                $table->string('relationship', 80);
                $table->string('phone', 40);
                $table->text('national_id')->nullable(); // encrypted cast on model
                $table->string('photo_path', 500)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->boolean('is_verified')->default(false);
                $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['student_id', 'is_active'], 'auth_pickup_student_active_idx');
            });
        }

        if (! Schema::hasTable('early_departure_requests')) {
            Schema::create('early_departure_requests', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
                $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
                $table->date('request_date')->index();
                $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
                $table->timestamp('requested_at')->useCurrent();
                $table->text('reason');
                $table->time('expected_exit_time');
                $table->string('status', 20)->default('requested')->index(); // requested | approved | rejected | cancelled | completed
                $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('decided_at')->nullable();
                $table->text('decision_note')->nullable();
                $table->timestamps();

                $table->index(['branch_id', 'request_date', 'status'], 'edr_branch_date_status_idx');
            });
        }

        if (! Schema::hasTable('early_departure_exits')) {
            Schema::create('early_departure_exits', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('early_departure_request_id')->unique()->constrained('early_departure_requests')->cascadeOnDelete();
                $table->timestamp('actual_exit_at');
                $table->foreignId('authorized_pickup_id')->nullable()->constrained('authorized_pickups')->nullOnDelete();
                $table->foreignId('guardian_id')->nullable()->constrained('guardians')->nullOnDelete();
                $table->string('receiver_name', 160);
                $table->boolean('id_verified')->default(false);
                $table->string('verification_note', 500)->nullable();
                $table->boolean('override_used')->default(false);
                $table->text('override_reason')->nullable();
                $table->foreignId('released_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('early_departure_exits');
        Schema::dropIfExists('early_departure_requests');
        Schema::dropIfExists('authorized_pickups');
        Schema::dropIfExists('attendance_excuses');
    }
};
