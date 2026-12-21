<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('employee_number', 64)->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('first_name_en', 120)->nullable();
            $table->string('last_name_en', 120)->nullable();
            $table->string('first_name_ar', 120)->nullable();
            $table->string('last_name_ar', 120)->nullable();
            $table->string('gender', 16)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('nationality', 100)->nullable();
            $table->string('marital_status', 32)->nullable();
            $table->text('national_id')->nullable(); // encrypted cast in model
            $table->string('phone', 40)->nullable();
            $table->string('alternative_phone', 40)->nullable();
            $table->string('personal_email', 191)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('emergency_contact_name', 150)->nullable();
            $table->string('emergency_contact_phone', 40)->nullable();
            $table->string('emergency_contact_relation', 80)->nullable();
            $table->string('photo_path', 500)->nullable();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('school_department_id')->nullable()->constrained('school_departments')->nullOnDelete();
            $table->string('job_title_en', 150);
            $table->string('job_title_ar', 150);
            $table->string('staff_type', 32)->index();
            $table->date('hire_date');
            $table->string('status', 32)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'status']);
            $table->index(['school_department_id', 'status']);
        });

        Schema::create('teacher_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_profile_id')->unique()->constrained('staff_profiles')->cascadeOnDelete();
            $table->foreignId('academic_department_id')->nullable()->constrained('academic_departments')->nullOnDelete();
            $table->string('specialization_en', 191)->nullable();
            $table->string('specialization_ar', 191)->nullable();
            $table->text('qualifications_summary')->nullable();
            $table->unsignedTinyInteger('years_of_experience')->default(0);
            $table->timestamps();
        });

        Schema::create('teacher_qualifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_profile_id')->constrained('teacher_profiles')->cascadeOnDelete();
            $table->string('degree', 150);
            $table->string('institution', 191);
            $table->unsignedSmallInteger('graduation_year')->nullable();
            $table->string('grade_or_honors', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_certifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_profile_id')->constrained('teacher_profiles')->cascadeOnDelete();
            $table->string('name', 191);
            $table->string('issuer', 191);
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('document_path', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_work_experiences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_profile_id')->constrained('teacher_profiles')->cascadeOnDelete();
            $table->string('organization', 191);
            $table->string('role_title', 150);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_profile_id')->constrained('teacher_profiles')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->string('proficiency_level', 32)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['teacher_profile_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_subjects');
        Schema::dropIfExists('teacher_work_experiences');
        Schema::dropIfExists('teacher_certifications');
        Schema::dropIfExists('teacher_qualifications');
        Schema::dropIfExists('teacher_profiles');
        Schema::dropIfExists('staff_profiles');
    }
};
