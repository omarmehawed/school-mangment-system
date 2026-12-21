<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 07.03 Configurable Classifications
        Schema::create('staff_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('job_positions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_category_id')->constrained('staff_categories')->restrictOnDelete();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->foreignId('default_school_department_id')->nullable()->constrained('school_departments')->nullOnDelete();
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('employment_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        // 07.05 Employment Records (Historical Employment Timeline)
        Schema::create('employment_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_profile_id')->constrained('staff_profiles')->restrictOnDelete();
            $table->foreignId('job_position_id')->constrained('job_positions')->restrictOnDelete();
            $table->foreignId('employment_type_id')->constrained('employment_types')->restrictOnDelete();
            $table->foreignId('school_department_id')->nullable()->constrained('school_departments')->nullOnDelete();
            $table->foreignId('reporting_to_staff_id')->nullable()->constrained('staff_profiles')->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->date('probation_start_date')->nullable();
            $table->date('probation_end_date')->nullable();
            $table->string('employment_status', 32)->default('active')->index();
            $table->text('termination_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['staff_profile_id', 'employment_status']);
        });

        // 07.06 Employee Branch Assignments (Work Locations — separate from user_branch_assignments)
        Schema::create('employee_branch_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_profile_id')->constrained('staff_profiles')->restrictOnDelete();
            $table->foreignId('employment_record_id')->nullable()->constrained('employment_records')->nullOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['staff_profile_id', 'is_primary', 'status'], 'emp_branch_primary_status_idx');
            $table->index(['branch_id', 'status']);
        });

        // 07.08 Teacher Profile Additive Metadata
        Schema::table('teacher_profiles', function (Blueprint $table): void {
            $table->string('teacher_code', 64)->nullable()->unique()->after('academic_department_id');
            $table->text('professional_bio')->nullable()->after('qualifications_summary');
            $table->text('teaching_philosophy')->nullable()->after('professional_bio');
            $table->string('preferred_teaching_language', 16)->nullable()->after('teaching_philosophy');
            $table->string('teaching_license_number', 100)->nullable()->after('preferred_teaching_language');
            $table->date('teaching_license_expiry_date')->nullable()->after('teaching_license_number');
            $table->string('profile_status', 32)->default('active')->index()->after('teaching_license_expiry_date');
        });

        // 07.09 Teacher Academic Specializations (NOT teaching assignments)
        Schema::create('teacher_subject_specializations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_profile_id')->constrained('teacher_profiles')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignId('grade_level_id')->nullable()->constrained('grade_levels')->nullOnDelete();
            $table->foreignId('educational_stage_id')->nullable()->constrained('educational_stages')->nullOnDelete();
            $table->unsignedTinyInteger('experience_years')->nullable();
            $table->string('proficiency_level', 32)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['teacher_profile_id', 'subject_id'], 'teacher_spec_prof_subj_idx');
        });

        // 07.10 Employee Academic Qualifications
        Schema::create('employee_qualifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_profile_id')->constrained('staff_profiles')->restrictOnDelete();
            $table->string('qualification_name', 191);
            $table->string('qualification_type', 64);
            $table->string('institution_name', 191);
            $table->string('field_of_study', 191)->nullable();
            $table->string('country', 100)->nullable();
            $table->date('start_date')->nullable();
            $table->date('graduation_date')->nullable();
            $table->string('grade_or_result', 100)->nullable();
            $table->string('verification_status', 32)->default('pending')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        // 07.11 Employee Previous Work Experience
        Schema::create('employee_experiences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_profile_id')->constrained('staff_profiles')->restrictOnDelete();
            $table->string('organization_name', 191);
            $table->string('job_title', 150);
            $table->string('employment_type', 64)->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->text('description')->nullable();
            $table->text('responsibilities')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 07.12 Employee Certifications & Training
        Schema::create('employee_certifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_profile_id')->constrained('staff_profiles')->restrictOnDelete();
            $table->string('certificate_name', 191);
            $table->string('issuing_organization', 191);
            $table->string('certificate_number', 100)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable()->index();
            $table->string('verification_status', 32)->default('pending')->index();
            $table->text('description')->nullable();
            $table->foreignId('related_document_id')->nullable()->constrained('staff_documents')->nullOnDelete();
            $table->timestamps();
        });

        // 07.14 Employee Document Types + Additive Columns on staff_documents & staff_contracts
        Schema::create('employee_document_types', function (Blueprint $table): void {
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

        Schema::table('staff_documents', function (Blueprint $table): void {
            $table->foreignId('document_type_id')->nullable()->after('staff_profile_id')->constrained('employee_document_types')->nullOnDelete();
            $table->string('reference_number', 100)->nullable()->after('title');
            $table->date('issue_date')->nullable()->after('reference_number');
            $table->string('storage_disk', 32)->default('private')->after('stored_path');
            $table->string('verification_status', 32)->default('pending')->index()->after('notes');
            $table->timestamp('uploaded_at')->nullable()->after('uploaded_by');
        });

        Schema::table('staff_contracts', function (Blueprint $table): void {
            $table->foreignId('employment_record_id')->nullable()->after('staff_profile_id')->constrained('employment_records')->nullOnDelete();
            $table->date('renewal_date')->nullable()->after('end_date');
            $table->foreignId('contract_document_id')->nullable()->after('document_path')->constrained('staff_documents')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
        });

        // 07.16 Teacher Availability Foundation
        Schema::create('teacher_availability_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_profile_id')->constrained('teacher_profiles')->restrictOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0 = Sunday .. 6 = Saturday
            $table->time('start_time');
            $table->time('end_time');
            $table->string('availability_type', 32)->default('available')->index();
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['teacher_profile_id', 'day_of_week'], 'teacher_avail_prof_day_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_availability_rules');

        Schema::table('staff_contracts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('employment_record_id');
            $table->dropColumn('renewal_date');
            $table->dropConstrainedForeignId('contract_document_id');
            $table->dropConstrainedForeignId('updated_by');
        });

        Schema::table('staff_documents', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('document_type_id');
            $table->dropColumn(['reference_number', 'issue_date', 'storage_disk', 'verification_status', 'uploaded_at']);
        });

        Schema::dropIfExists('employee_document_types');
        Schema::dropIfExists('employee_certifications');
        Schema::dropIfExists('employee_experiences');
        Schema::dropIfExists('employee_qualifications');
        Schema::dropIfExists('teacher_subject_specializations');

        Schema::table('teacher_profiles', function (Blueprint $table): void {
            $table->dropColumn([
                'teacher_code',
                'professional_bio',
                'teaching_philosophy',
                'preferred_teaching_language',
                'teaching_license_number',
                'teaching_license_expiry_date',
                'profile_status',
            ]);
        });

        Schema::dropIfExists('employee_branch_assignments');
        Schema::dropIfExists('employment_records');
        Schema::dropIfExists('employment_types');
        Schema::dropIfExists('job_positions');
        Schema::dropIfExists('staff_categories');
    }
};
