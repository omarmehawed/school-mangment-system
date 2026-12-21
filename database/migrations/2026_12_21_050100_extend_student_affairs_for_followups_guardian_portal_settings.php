<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parent_summons', function (Blueprint $table): void {
            $table->string('priority', 32)->default('normal')->after('summons_reason');
            $table->foreignId('requested_by')->nullable()->after('issued_by')->constrained('users')->nullOnDelete();
            $table->text('instructions_to_guardian')->nullable()->after('location');
            $table->text('internal_notes')->nullable()->after('instructions_to_guardian');
            $table->text('closure_note')->nullable()->after('notes');
            $table->timestamp('sent_at')->nullable()->after('delivery_status');
            $table->timestamp('acknowledged_at')->nullable()->after('sent_at');
            $table->unsignedSmallInteger('no_show_count')->default(0)->after('acknowledged_at');
        });

        Schema::create('summons_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_summons_id')->constrained('parent_summons')->cascadeOnDelete();
            $table->string('old_status', 32)->nullable();
            $table->string('new_status', 32);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('changed_at')->useCurrent();
        });

        Schema::create('follow_up_actions', function (Blueprint $table): void {
            $table->id();
            $table->string('related_type', 64)->nullable(); // incident | summons | meeting | decision | request | case
            $table->unsignedBigInteger('related_id')->nullable();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->string('title', 191);
            $table->text('description')->nullable();
            $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable()->index();
            $table->string('priority', 32)->default('normal');
            $table->string('status', 32)->default('open')->index(); // open | in_progress | completed | cancelled
            $table->timestamp('completed_at')->nullable();
            $table->text('completion_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['related_type', 'related_id'], 'followup_related_idx');
            $table->index(['assigned_to_user_id', 'status'], 'followup_assigned_st_idx');
        });

        Schema::create('student_affairs_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('singleton_key')->default(1)->unique();
            $table->boolean('summons_approval_required')->default(false);
            $table->boolean('guardian_reschedule_allowed')->default(true);
            $table->boolean('guardian_can_submit_requests')->default(false);
            $table->unsignedSmallInteger('default_appointment_duration_minutes')->default(30);
            $table->unsignedSmallInteger('overdue_grace_hours')->default(24);
            $table->unsignedTinyInteger('repeated_no_show_threshold')->default(2);
            $table->boolean('restricted_incident_default')->default(false);
            $table->string('document_language_policy', 16)->default('both'); // ar | en | both
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_affairs_settings');
        Schema::dropIfExists('follow_up_actions');
        Schema::dropIfExists('summons_status_histories');

        Schema::table('parent_summons', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('requested_by');
            $table->dropColumn([
                'priority',
                'instructions_to_guardian',
                'internal_notes',
                'closure_note',
                'sent_at',
                'acknowledged_at',
                'no_show_count',
            ]);
        });
    }
};
