<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_profile_id')->constrained('school_profiles')->cascadeOnDelete();
            $table->string('name_en', 191);
            $table->string('name_ar', 191);
            $table->string('code', 64)->unique();
            $table->string('branch_type', 40)->default('main');
            $table->string('address', 255)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 191)->nullable();
            $table->foreignId('manager_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 32)->default('active')->index();
            $table->boolean('is_default')->default(false)->index();
            $table->json('settings_overrides')->nullable();
            $table->timestamps();
        });

        Schema::create('user_branch_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'branch_id']);
        });

        Schema::create('school_departments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_profile_id')->constrained('school_profiles')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('name_en', 191);
            $table->string('name_ar', 191);
            $table->string('code', 64)->unique();
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->foreignId('head_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_departments');
        Schema::dropIfExists('user_branch_assignments');
        Schema::dropIfExists('branches');
    }
};
