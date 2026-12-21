<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name_en', 150);
            $table->string('name_ar', 150);
            $table->boolean('is_paid')->default(true);
            $table->boolean('requires_approval')->default(true);
            $table->boolean('requires_attachment')->default(false);
            $table->boolean('allow_negative_balance')->default(false);
            $table->unsignedSmallInteger('max_days_per_request')->nullable();
            $table->decimal('annual_allowance_days', 5, 1)->default(0);
            $table->decimal('carry_over_days', 5, 1)->default(0);
            $table->json('applicable_staff_types')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('leave_balances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_profile_id')->constrained('staff_profiles')->restrictOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->decimal('allocated_days', 6, 1)->default(0);
            $table->decimal('carried_over_days', 6, 1)->default(0);
            $table->decimal('used_days', 6, 1)->default(0);
            $table->timestamps();

            $table->unique(['staff_profile_id', 'leave_type_id', 'year'], 'lb_staff_type_year_uq');
        });

        Schema::create('leave_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_profile_id')->constrained('staff_profiles')->restrictOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->restrictOnDelete();
            $table->date('start_date')->index();
            $table->date('end_date')->index();
            $table->boolean('is_half_day')->default(false);
            $table->decimal('days_count', 5, 1);
            $table->text('reason');
            $table->string('attachment_path', 500)->nullable();
            $table->string('status', 32)->default('submitted')->index();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['staff_profile_id', 'status', 'start_date', 'end_date'], 'lr_staff_status_dates_idx');
        });

        Schema::create('leave_request_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('leave_request_id')->constrained('leave_requests')->cascadeOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 40);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_request_events');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('leave_types');
    }
};
