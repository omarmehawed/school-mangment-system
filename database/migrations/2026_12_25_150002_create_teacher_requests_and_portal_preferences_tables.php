<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('teacher_requests')) {
            Schema::create('teacher_requests', function (Blueprint $table): void {
                $table->id();
                $table->string('request_number', 50)->unique();
                $table->foreignId('staff_profile_id')->constrained('staff_profiles')->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('category', 50);
                $table->string('title');
                $table->text('description');
                $table->string('priority', 20)->default('normal');
                $table->string('status', 30)->default('submitted');
                $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->date('requested_date');
                $table->text('decision_note')->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();

                $table->index(['staff_profile_id', 'status']);
                $table->index(['branch_id', 'status']);
                $table->index(['category', 'status']);
                $table->index('requested_date');
            });
        }

        if (! Schema::hasTable('teacher_request_attachments')) {
            Schema::create('teacher_request_attachments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('teacher_request_id')->constrained('teacher_requests')->cascadeOnDelete();
                $table->string('file_path', 500);
                $table->string('original_name');
                $table->string('mime_type', 150);
                $table->unsignedBigInteger('file_size');
                $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
                $table->timestamps();

                $table->index('teacher_request_id');
            });
        }

        if (! Schema::hasTable('teacher_request_reviews')) {
            Schema::create('teacher_request_reviews', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('teacher_request_id')->constrained('teacher_requests')->cascadeOnDelete();
                $table->foreignId('reviewer_user_id')->constrained('users')->cascadeOnDelete();
                $table->string('action', 50);
                $table->text('comment')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['teacher_request_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('teacher_portal_preferences')) {
            Schema::create('teacher_portal_preferences', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->foreignId('default_branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('calendar_view', 20)->default('week');
                $table->boolean('notification_digest')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_portal_preferences');
        Schema::dropIfExists('teacher_request_reviews');
        Schema::dropIfExists('teacher_request_attachments');
        Schema::dropIfExists('teacher_requests');
    }
};
