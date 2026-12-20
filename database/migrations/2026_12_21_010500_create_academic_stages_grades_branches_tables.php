<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('educational_stages', function (Blueprint $table): void {
            $table->id();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('display_order')->default(1)->index();
            $table->unsignedTinyInteger('min_age')->nullable();
            $table->unsignedTinyInteger('max_age')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('grade_levels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('educational_stage_id')->constrained('educational_stages')->restrictOnDelete();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('display_order')->default(1)->index();
            $table->unsignedTinyInteger('min_age')->nullable();
            $table->unsignedTinyInteger('max_age')->nullable();
            $table->unsignedSmallInteger('default_capacity')->default(30);
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('branch_grade_levels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('grade_level_id')->constrained('grade_levels')->restrictOnDelete();
            $table->boolean('is_available')->default(true)->index();
            $table->timestamps();

            $table->unique(['branch_id', 'grade_level_id']);
        });

        Schema::create('academic_departments', function (Blueprint $table): void {
            $table->id();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('display_order')->default(1)->index();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('subject_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('display_order')->default(1)->index();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_categories');
        Schema::dropIfExists('academic_departments');
        Schema::dropIfExists('branch_grade_levels');
        Schema::dropIfExists('grade_levels');
        Schema::dropIfExists('educational_stages');
    }
};
