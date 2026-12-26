<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('teacher_tasks')) {
            Schema::create('teacher_tasks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('teacher_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('employee_id')->nullable()->constrained('staff_profiles')->nullOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->date('due_date')->nullable();
                $table->string('priority', 20)->default('medium');
                $table->string('status', 30)->default('pending');
                $table->foreignId('related_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
                $table->foreignId('related_subject_id')->nullable()->constrained('subjects')->nullOnDelete();
                $table->timestamps();

                $table->index(['teacher_user_id', 'status']);
                $table->index(['teacher_user_id', 'due_date']);
                $table->index(['branch_id', 'academic_year_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_tasks');
    }
};
