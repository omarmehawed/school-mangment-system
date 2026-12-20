<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teaching_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('grade_level_id')->constrained('grade_levels')->restrictOnDelete();
            $table->foreignId('subject_offering_id')->constrained('subject_offerings')->restrictOnDelete();
            $table->foreignId('curriculum_version_id')->constrained('curriculum_versions')->restrictOnDelete();
            $table->string('title', 191);
            $table->text('description')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->timestamps();
        });

        Schema::create('teaching_plan_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teaching_plan_id')->constrained('teaching_plans')->cascadeOnDelete();
            $table->foreignId('curriculum_unit_id')->constrained('curriculum_units')->restrictOnDelete();
            $table->date('planned_start_date');
            $table->date('planned_end_date');
            $table->unsignedSmallInteger('sequence_number')->default(1);
            $table->text('notes')->nullable();
            $table->string('status', 32)->default('planned')->index();
            $table->timestamps();
        });

        Schema::create('school_classes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('grade_level_id')->constrained('grade_levels')->restrictOnDelete();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('code', 64);
            $table->string('section_name', 40);
            $table->unsignedSmallInteger('capacity')->default(30);
            $table->text('notes')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();

            $table->unique(['academic_year_id', 'branch_id', 'code'], 'uq_school_class_year_branch_code');
        });

        Schema::create('classrooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('code', 64);
            $table->string('building', 100)->nullable();
            $table->string('floor', 40)->nullable();
            $table->string('room_number', 40)->nullable();
            $table->string('room_type', 40)->default('standard')->index();
            $table->unsignedSmallInteger('capacity')->default(30);
            $table->json('facilities')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();

            $table->unique(['branch_id', 'code'], 'uq_classroom_branch_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classrooms');
        Schema::dropIfExists('school_classes');
        Schema::dropIfExists('teaching_plan_items');
        Schema::dropIfExists('teaching_plans');
    }
};
