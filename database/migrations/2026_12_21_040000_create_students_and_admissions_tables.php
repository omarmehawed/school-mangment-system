<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 08.04 Student Profiles
        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->string('student_number', 64)->nullable()->unique();
            $table->string('first_name_ar', 120)->nullable();
            $table->string('middle_name_ar', 120)->nullable();
            $table->string('last_name_ar', 120)->nullable();
            $table->string('first_name_en', 120)->nullable();
            $table->string('middle_name_en', 120)->nullable();
            $table->string('last_name_en', 120)->nullable();
            $table->string('profile_photo_path', 500)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 16)->nullable();
            $table->string('nationality', 100)->nullable();
            $table->string('preferred_locale', 8)->default('ar');
            $table->string('place_of_birth', 150)->nullable();
            $table->string('identification_type', 64)->nullable();
            $table->text('identification_number')->nullable(); // encrypted cast
            $table->string('primary_phone', 40)->nullable();
            $table->string('personal_email', 191)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('secondary_address', 500)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('state_or_governorate', 120)->nullable();
            $table->string('country', 120)->nullable();
            $table->string('postal_code', 32)->nullable();
            $table->string('status', 32)->default('prospective')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['first_name_ar', 'last_name_ar']);
            $table->index(['first_name_en', 'last_name_en']);
            $table->index('date_of_birth');
        });

        // 08.05 Guardians
        Schema::create('guardians', function (Blueprint $table): void {
            $table->id();
            $table->string('first_name_ar', 120)->nullable();
            $table->string('middle_name_ar', 120)->nullable();
            $table->string('last_name_ar', 120)->nullable();
            $table->string('first_name_en', 120)->nullable();
            $table->string('middle_name_en', 120)->nullable();
            $table->string('last_name_en', 120)->nullable();
            $table->string('profile_photo_path', 500)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('primary_phone', 40)->index();
            $table->string('secondary_phone', 40)->nullable();
            $table->string('email', 191)->nullable()->index();
            $table->string('occupation', 150)->nullable();
            $table->string('workplace', 191)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('country', 120)->nullable();
            $table->string('preferred_locale', 8)->default('ar');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // 08.06 Student-Guardian Relationships
        Schema::create('student_guardians', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('guardian_id')->constrained('guardians')->restrictOnDelete();
            $table->string('relationship_type', 64);
            $table->boolean('is_primary_contact')->default(false);
            $table->boolean('has_legal_custody')->default(true);
            $table->boolean('can_receive_school_communications')->default(true);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'guardian_id']);
        });

        // 08.07 Emergency Contacts
        Schema::create('student_emergency_contacts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('guardian_id')->nullable()->constrained('guardians')->nullOnDelete();
            $table->string('contact_name', 191);
            $table->string('relationship', 80);
            $table->string('primary_phone', 40);
            $table->string('secondary_phone', 40)->nullable();
            $table->unsignedSmallInteger('priority_order')->default(1);
            $table->text('notes')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        // 08.08 Previous Schools
        Schema::create('student_previous_schools', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->string('school_name', 191);
            $table->string('school_type', 64)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('last_stage_name', 120)->nullable();
            $table->string('last_grade_name', 120)->nullable();
            $table->string('last_academic_year', 64)->nullable();
            $table->date('leaving_date')->nullable();
            $table->string('leaving_reason', 255)->nullable();
            $table->string('previous_education_system', 120)->nullable();
            $table->string('transfer_certificate_reference', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 08.09 Admission Periods & Eligible Grade Levels
        Schema::create('admission_periods', function (Blueprint $table): void {
            $table->id();
            $table->string('name_en', 191);
            $table->string('name_ar', 191);
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('application_capacity')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['academic_year_id', 'branch_id', 'status'], 'adm_period_yr_br_st_idx');
        });

        Schema::create('admission_period_grade_levels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_period_id')->constrained('admission_periods')->cascadeOnDelete();
            $table->foreignId('grade_level_id')->constrained('grade_levels')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['admission_period_id', 'grade_level_id'], 'adm_period_grade_uniq');
        });

        // 08.10 Admission Applications
        Schema::create('admission_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('application_number', 64)->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('admission_period_id')->constrained('admission_periods')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('requested_grade_level_id')->constrained('grade_levels')->restrictOnDelete();
            $table->date('application_date');
            $table->string('application_source', 64)->default('walk_in');
            $table->string('status', 32)->default('draft')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'admission_period_id', 'status'], 'adm_app_stu_per_st_idx');
            $table->index(['academic_year_id', 'branch_id', 'status'], 'adm_app_yr_br_st_idx');
        });

        // 08.11 Admission Status Histories & Decisions
        Schema::create('admission_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_application_id')->constrained('admission_applications')->cascadeOnDelete();
            $table->string('old_status', 32)->nullable();
            $table->string('new_status', 32);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('change_reason')->nullable();
            $table->timestamp('changed_at')->useCurrent();
        });

        Schema::create('admission_decisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_application_id')->constrained('admission_applications')->cascadeOnDelete();
            $table->string('decision', 32);
            $table->date('decision_date');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 08.12 & 08.13 Student Document Types, Admission Requirements, and Student Documents
        Schema::create('student_document_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->boolean('requires_expiry_date')->default(false);
            $table->boolean('is_sensitive')->default(false);
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('admission_document_requirements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_period_id')->constrained('admission_periods')->cascadeOnDelete();
            $table->foreignId('grade_level_id')->nullable()->constrained('grade_levels')->nullOnDelete();
            $table->foreignId('document_type_id')->constrained('student_document_types')->restrictOnDelete();
            $table->boolean('is_required')->default(true);
            $table->timestamps();
        });

        Schema::create('student_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('admission_application_id')->nullable()->constrained('admission_applications')->nullOnDelete();
            $table->foreignId('document_type_id')->constrained('student_document_types')->restrictOnDelete();
            $table->string('title', 191);
            $table->string('reference_number', 100)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable()->index();
            $table->string('storage_disk', 32)->default('private');
            $table->string('storage_path', 500);
            $table->string('original_filename', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->string('verification_status', 32)->default('uploaded')->index();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('uploaded_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // 08.15 Student Enrollments (Annual)
        Schema::create('student_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('grade_level_id')->constrained('grade_levels')->restrictOnDelete();
            $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->foreignId('admission_application_id')->nullable()->constrained('admission_applications')->nullOnDelete();
            $table->string('enrollment_number', 64)->unique();
            $table->string('enrollment_source', 32)->default('admission'); // admission | direct
            $table->date('enrollment_date');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('enrollment_status', 32)->default('active')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'academic_year_id', 'enrollment_status'], 'stu_enr_stu_yr_st_idx');
            $table->index(['school_class_id', 'enrollment_status'], 'stu_enr_cls_st_idx');
            $table->index(['academic_year_id', 'branch_id', 'grade_level_id'], 'stu_enr_yr_br_gr_idx');
        });

        // 08.17 Student Enrollment Movements (Class & Branch Transfers)
        Schema::create('student_enrollment_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->restrictOnDelete();
            $table->string('movement_type', 32); // class_transfer | branch_transfer
            $table->foreignId('from_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('to_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('from_grade_level_id')->nullable()->constrained('grade_levels')->nullOnDelete();
            $table->foreignId('to_grade_level_id')->nullable()->constrained('grade_levels')->nullOnDelete();
            $table->foreignId('from_school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->foreignId('to_school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->date('effective_date');
            $table->text('reason');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('approval_status', 32)->default('pending')->index(); // pending | approved | rejected
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 08.18 Student Status History
        Schema::create('student_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('old_status', 32)->nullable();
            $table->string('new_status', 32);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason');
            $table->timestamp('changed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_status_histories');
        Schema::dropIfExists('student_enrollment_movements');
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('student_documents');
        Schema::dropIfExists('admission_document_requirements');
        Schema::dropIfExists('student_document_types');
        Schema::dropIfExists('admission_decisions');
        Schema::dropIfExists('admission_status_histories');
        Schema::dropIfExists('admission_applications');
        Schema::dropIfExists('admission_period_grade_levels');
        Schema::dropIfExists('admission_periods');
        Schema::dropIfExists('student_previous_schools');
        Schema::dropIfExists('student_emergency_contacts');
        Schema::dropIfExists('student_guardians');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('students');
    }
};
