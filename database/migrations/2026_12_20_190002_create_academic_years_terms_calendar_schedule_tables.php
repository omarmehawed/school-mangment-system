<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_profile_id')->constrained('school_profiles')->cascadeOnDelete();
            $table->string('name_en', 150);
            $table->string('name_ar', 150);
            $table->string('code', 64)->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 32)->default('draft')->index();
            $table->boolean('is_current')->default(false)->index();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('academic_terms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->string('name_en', 150);
            $table->string('name_ar', 150);
            $table->string('code', 64);
            $table->unsignedSmallInteger('sequence')->default(1);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 32)->default('draft')->index();
            $table->timestamps();

            $table->unique(['academic_year_id', 'code']);
        });

        Schema::create('school_calendar_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_profile_id')->constrained('school_profiles')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->string('name_en', 191);
            $table->string('name_ar', 191);
            $table->string('event_type', 40)->default('school_event')->index();
            $table->date('start_date')->index();
            $table->date('end_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->timestamps();
        });

        Schema::create('school_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_profile_id')->constrained('school_profiles')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
            $table->json('working_days'); // e.g. [0,1,2,3,4]
            $table->time('opening_time')->default('07:30:00');
            $table->time('closing_time')->default('14:30:00');
            $table->time('arrival_time')->nullable();
            $table->time('dismissal_time')->nullable();
            $table->json('breaks')->nullable();
            $table->timestamps();

            $table->unique(['school_profile_id', 'branch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_schedules');
        Schema::dropIfExists('school_calendar_events');
        Schema::dropIfExists('academic_terms');
        Schema::dropIfExists('academic_years');
    }
};
