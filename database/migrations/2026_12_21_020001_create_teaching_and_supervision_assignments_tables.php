<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teaching_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_profile_id')->constrained('teacher_profiles')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
            $table->unsignedTinyInteger('weekly_periods')->nullable();
            $table->boolean('is_co_teacher')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['school_class_id', 'subject_id', 'academic_year_id', 'is_active'], 'ta_class_subject_year_active_idx');
            $table->index(['teacher_profile_id', 'academic_year_id', 'is_active'], 'ta_teacher_year_active_idx');
        });

        Schema::create('class_teacher_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('teacher_profile_id')->constrained('teacher_profiles')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['school_class_id', 'academic_year_id', 'is_active'], 'cta_class_year_active_idx');
        });

        Schema::create('floor_supervisor_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_profile_id')->constrained('staff_profiles')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->string('scope_type', 24); // floor | classes
            $table->string('floor_label', 120)->nullable();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'academic_year_id', 'is_active'], 'fsa_branch_year_active_idx');
        });

        Schema::create('floor_supervisor_classes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('floor_supervisor_assignment_id')->constrained('floor_supervisor_assignments')->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['floor_supervisor_assignment_id', 'school_class_id'], 'fsc_assignment_class_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('floor_supervisor_classes');
        Schema::dropIfExists('floor_supervisor_assignments');
        Schema::dropIfExists('class_teacher_assignments');
        Schema::dropIfExists('teaching_assignments');
    }
};
