<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->foreignId('subject_category_id')->nullable()->constrained('subject_categories')->restrictOnDelete();
            $table->foreignId('academic_department_id')->nullable()->constrained('academic_departments')->restrictOnDelete();
            $table->string('subject_type', 32)->default('core')->index();
            $table->string('display_color', 20)->nullable();
            $table->unsignedSmallInteger('display_order')->default(1)->index();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('subject_offerings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('grade_level_id')->constrained('grade_levels')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->string('offering_type', 32)->default('required');
            $table->unsignedSmallInteger('display_order')->default(1);
            $table->text('notes')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();

            $table->unique(['academic_year_id', 'branch_id', 'grade_level_id', 'subject_id'], 'uq_subject_offering_scope');
        });

        Schema::create('curricula', function (Blueprint $table): void {
            $table->id();
            $table->string('name_ar', 191);
            $table->string('name_en', 191);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->foreignId('educational_stage_id')->constrained('educational_stages')->restrictOnDelete();
            $table->foreignId('grade_level_id')->constrained('grade_levels')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->string('education_system_reference', 120)->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('curriculum_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('curriculum_id')->constrained('curricula')->restrictOnDelete();
            $table->string('version_number', 32);
            $table->string('version_name', 191);
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->text('change_notes')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->timestamps();

            $table->unique(['curriculum_id', 'version_number'], 'uq_curriculum_version_number');
        });

        Schema::create('curriculum_units', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('curriculum_version_id')->constrained('curriculum_versions')->restrictOnDelete();
            $table->string('name_ar', 191);
            $table->string('name_en', 191);
            $table->string('code', 64);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sequence_number')->default(1);
            $table->string('estimated_duration', 64)->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();

            $table->unique(['curriculum_version_id', 'code'], 'uq_curriculum_unit_code');
        });

        Schema::create('curriculum_learning_objectives', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('curriculum_unit_id')->constrained('curriculum_units')->restrictOnDelete();
            $table->string('name_ar', 255);
            $table->string('name_en', 255);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sequence_number')->default(1);
            $table->text('assessment_indicator')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum_learning_objectives');
        Schema::dropIfExists('curriculum_units');
        Schema::dropIfExists('curriculum_versions');
        Schema::dropIfExists('curricula');
        Schema::dropIfExists('subject_offerings');
        Schema::dropIfExists('subjects');
    }
};
