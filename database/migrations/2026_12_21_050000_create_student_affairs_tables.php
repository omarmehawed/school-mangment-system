<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $create = static function (string $table, Closure $callback): void {
            if (! Schema::hasTable($table)) {
                Schema::create($table, $callback);
            }
        };

        $create('student_affairs_case_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name_en', 150);
            $table->string('name_ar', 150);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        $create('student_affairs_cases', function (Blueprint $table): void {
            $table->id();
            $table->string('case_number', 64)->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('student_enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete();
            $table->foreignId('case_type_id')->constrained('student_affairs_case_types')->restrictOnDelete();
            $table->string('title', 191);
            $table->text('description');
            $table->string('priority', 32)->default('normal')->index();
            $table->foreignId('assigned_to_staff_id')->nullable()->constrained('staff_profiles')->nullOnDelete();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('opened_at')->useCurrent();
            $table->date('due_date')->nullable();
            $table->string('status', 32)->default('open')->index();
            $table->text('resolution')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['student_id', 'status'], 'sa_cases_stu_st_idx');
        });

        $create('student_affairs_case_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_affairs_case_id')->constrained('student_affairs_cases')->cascadeOnDelete();
            $table->string('old_status', 32)->nullable();
            $table->string('new_status', 32)->nullable();
            $table->text('note');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $create('student_affairs_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('student_enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete();
            $table->foreignId('related_case_id')->nullable()->constrained('student_affairs_cases')->nullOnDelete();
            $table->string('record_type', 64)->default('general');
            $table->string('title', 191);
            $table->text('description');
            $table->date('record_date');
            $table->string('visibility_level', 32)->default('general_internal')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->index(['student_id', 'visibility_level'], 'sa_notes_stu_vis_idx');
        });

        $create('behavioral_incident_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name_en', 150);
            $table->string('name_ar', 150);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        $create('behavioral_incidents', function (Blueprint $table): void {
            $table->id();
            $table->string('incident_number', 64)->unique();
            $table->foreignId('incident_category_id')->constrained('behavioral_incident_categories')->restrictOnDelete();
            $table->date('incident_date');
            $table->time('incident_time')->nullable();
            $table->string('location', 191);
            $table->text('description');
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reported_at')->useCurrent();
            $table->string('severity', 32)->default('medium')->index();
            $table->text('initial_action_taken')->nullable();
            $table->string('status', 32)->default('reported')->index();
            $table->boolean('is_restricted')->default(false)->index();
            $table->foreignId('related_case_id')->nullable()->constrained('student_affairs_cases')->nullOnDelete();
            $table->timestamps();
        });

        $create('behavioral_incident_students', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('behavioral_incident_id')->constrained('behavioral_incidents')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('student_enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete();
            $table->string('involvement_type', 64)->default('involved');
            $table->text('student_specific_notes')->nullable();
            $table->string('review_status', 32)->default('pending');
            $table->timestamps();
            $table->unique(['behavioral_incident_id', 'student_id'], 'beh_inc_stu_uniq');
        });

        $create('disciplinary_action_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name_en', 150);
            $table->string('name_ar', 150);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        $create('disciplinary_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('student_enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete();
            $table->foreignId('behavioral_incident_id')->nullable()->constrained('behavioral_incidents')->nullOnDelete();
            $table->foreignId('action_type_id')->constrained('disciplinary_action_types')->restrictOnDelete();
            $table->date('action_date');
            $table->text('description');
            $table->text('reason');
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('review_date')->nullable();
            $table->string('status', 32)->default('proposed')->index();
            $table->timestamps();
        });

        $create('disciplinary_action_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('disciplinary_action_id')->constrained('disciplinary_actions')->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('request_date');
            $table->text('reason');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('review_date')->nullable();
            $table->string('outcome', 32)->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
        });

        $create('parent_summons', function (Blueprint $table): void {
            $table->id();
            $table->string('summons_number', 64)->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('student_enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete();
            $table->foreignId('related_case_id')->nullable()->constrained('student_affairs_cases')->nullOnDelete();
            $table->foreignId('behavioral_incident_id')->nullable()->constrained('behavioral_incidents')->nullOnDelete();
            $table->string('summons_reason', 255);
            $table->text('description')->nullable();
            $table->date('scheduled_date');
            $table->time('scheduled_time');
            $table->string('location', 191);
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('contact_method', 64)->default('phone_call');
            $table->string('delivery_status', 32)->default('pending');
            $table->string('summons_status', 32)->default('scheduled')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $create('parent_summons_guardians', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_summons_id')->constrained('parent_summons')->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained('guardians')->restrictOnDelete();
            $table->string('delivery_method', 64)->default('phone_call');
            $table->string('delivery_status', 32)->default('pending');
            $table->timestamp('acknowledged_at')->nullable();
            $table->string('attendance_status', 32)->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['parent_summons_id', 'guardian_id'], 'summons_guardian_uniq');
        });

        $create('parent_meetings', function (Blueprint $table): void {
            $table->id();
            $table->string('meeting_number', 64)->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('guardian_id')->constrained('guardians')->restrictOnDelete();
            $table->foreignId('related_summons_id')->nullable()->constrained('parent_summons')->nullOnDelete();
            $table->foreignId('related_case_id')->nullable()->constrained('student_affairs_cases')->nullOnDelete();
            $table->date('meeting_date');
            $table->time('meeting_time');
            $table->string('meeting_location', 191);
            $table->foreignId('organizer_staff_id')->nullable()->constrained('staff_profiles')->nullOnDelete();
            $table->text('attendees')->nullable();
            $table->string('meeting_purpose', 255);
            $table->text('discussion_summary')->nullable();
            $table->text('agreed_actions')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->string('status', 32)->default('scheduled')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $create('student_request_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name_en', 150);
            $table->string('name_ar', 150);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        $create('student_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_number', 64)->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('student_enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete();
            $table->string('requester_type', 32)->default('guardian');
            $table->string('requester_reference', 191)->nullable();
            $table->foreignId('request_type_id')->constrained('student_request_types')->restrictOnDelete();
            $table->date('request_date');
            $table->text('description');
            $table->foreignId('assigned_to_staff_id')->nullable()->constrained('staff_profiles')->nullOnDelete();
            $table->string('priority', 32)->default('normal');
            $table->string('status', 32)->default('submitted')->index();
            $table->text('resolution')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $create('student_request_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_request_id')->constrained('student_requests')->cascadeOnDelete();
            $table->string('old_status', 32)->nullable();
            $table->string('new_status', 32);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('changed_at')->useCurrent();
        });

        $create('student_certificate_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name_en', 150);
            $table->string('name_ar', 150);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        $create('student_certificate_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('certificate_type_id')->constrained('student_certificate_types')->restrictOnDelete();
            $table->string('name_en', 150);
            $table->string('name_ar', 150);
            $table->text('body_en');
            $table->text('body_ar');
            $table->unsignedSmallInteger('version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $create('student_certificates', function (Blueprint $table): void {
            $table->id();
            $table->string('certificate_number', 64)->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('student_enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete();
            $table->foreignId('certificate_type_id')->constrained('student_certificate_types')->restrictOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('student_certificate_templates')->nullOnDelete();
            $table->date('issue_date');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient', 191)->nullable();
            $table->string('purpose', 255)->nullable();
            $table->longText('rendered_snapshot_en')->nullable();
            $table->longText('rendered_snapshot_ar')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $create('student_transfer_cases', function (Blueprint $table): void {
            $table->id();
            $table->string('case_number', 64)->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->restrictOnDelete();
            $table->foreignId('phase08_movement_id')->nullable()->constrained('student_enrollment_movements')->nullOnDelete();
            $table->string('transfer_type', 32);
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('requested_at')->useCurrent();
            $table->text('reason');
            $table->foreignId('destination_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('destination_school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->foreignId('assigned_to_staff_id')->nullable()->constrained('staff_profiles')->nullOnDelete();
            $table->string('administrative_status', 32)->default('open')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $create('student_withdrawal_cases', function (Blueprint $table): void {
            $table->id();
            $table->string('case_number', 64)->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->restrictOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('request_date');
            $table->date('effective_withdrawal_date')->nullable();
            $table->text('withdrawal_reason');
            $table->string('destination_school', 191)->nullable();
            $table->string('administrative_status', 32)->default('open')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $create('student_withdrawal_clearance_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('withdrawal_case_id')->constrained('student_withdrawal_cases', indexName: 'swci_case_fk')->cascadeOnDelete();
            $table->string('clearance_type', 64);
            $table->foreignId('assigned_department_id')->nullable()->constrained('school_departments', indexName: 'swci_dept_fk')->nullOnDelete();
            $table->foreignId('responsible_staff_id')->nullable()->constrained('staff_profiles', indexName: 'swci_staff_fk')->nullOnDelete();
            $table->string('status', 32)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users', indexName: 'swci_rev_fk')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_withdrawal_clearance_items');
        Schema::dropIfExists('student_withdrawal_cases');
        Schema::dropIfExists('student_transfer_cases');
        Schema::dropIfExists('student_certificates');
        Schema::dropIfExists('student_certificate_templates');
        Schema::dropIfExists('student_certificate_types');
        Schema::dropIfExists('student_request_status_histories');
        Schema::dropIfExists('student_requests');
        Schema::dropIfExists('student_request_types');
        Schema::dropIfExists('parent_meetings');
        Schema::dropIfExists('parent_summons_guardians');
        Schema::dropIfExists('parent_summons');
        Schema::dropIfExists('disciplinary_action_reviews');
        Schema::dropIfExists('disciplinary_actions');
        Schema::dropIfExists('disciplinary_action_types');
        Schema::dropIfExists('behavioral_incident_students');
        Schema::dropIfExists('behavioral_incidents');
        Schema::dropIfExists('behavioral_incident_categories');
        Schema::dropIfExists('student_affairs_notes');
        Schema::dropIfExists('student_affairs_case_updates');
        Schema::dropIfExists('student_affairs_cases');
        Schema::dropIfExists('student_affairs_case_types');
    }
};
