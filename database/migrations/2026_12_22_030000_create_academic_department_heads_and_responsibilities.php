<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Academic Department Heads (historical appointment timeline; single active head per department)
        if (! Schema::hasTable('academic_department_heads')) {
            Schema::create('academic_department_heads', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('academic_department_id')->constrained('academic_departments', 'id', 'adh_dept_fk')->restrictOnDelete();
                $table->foreignId('teacher_profile_id')->constrained('teacher_profiles', 'id', 'adh_teacher_fk')->restrictOnDelete();
                $table->date('started_at');
                $table->date('ended_at')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->foreignId('assigned_by')->nullable()->constrained('users', 'id', 'adh_assigned_fk')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['academic_department_id', 'is_active'], 'adh_dept_active_idx');
            });
        }

        // 2. Academic Department Responsibilities
        if (! Schema::hasTable('academic_department_responsibilities')) {
            Schema::create('academic_department_responsibilities', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('academic_department_id')->constrained('academic_departments', 'id', 'adr_dept_fk')->cascadeOnDelete();
                $table->string('title', 191);
                $table->text('description')->nullable();
                $table->foreignId('assigned_teacher_id')->nullable()->constrained('teacher_profiles', 'id', 'adr_teacher_fk')->nullOnDelete();
                $table->foreignId('assigned_user_id')->nullable()->constrained('users', 'id', 'adr_user_fk')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users', 'id', 'adr_creator_fk')->nullOnDelete();
                $table->date('due_date')->nullable()->index();
                $table->string('priority', 24)->default('normal')->index(); // low | normal | high | urgent
                $table->string('status', 32)->default('pending')->index(); // pending | in_progress | completed | cancelled
                $table->timestamp('completed_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['academic_department_id', 'status'], 'adr_dept_status_idx');
            });
        }

        // 3. Additive delivery_nature column on subjects (separates requirement type vs delivery nature safely)
        Schema::table('subjects', function (Blueprint $table): void {
            if (! Schema::hasColumn('subjects', 'delivery_nature')) {
                $table->string('delivery_nature', 32)->default('theoretical')->after('subject_type')->index();
            }
        });

        // Safe backfill of delivery_nature from existing subject_type values
        DB::table('subjects')->where('subject_type', 'practical')->update(['delivery_nature' => 'practical']);
        DB::table('subjects')->where('subject_type', 'co_curricular')->update(['delivery_nature' => 'co_curricular']);
        DB::table('subjects')->whereIn('subject_type', ['core', 'elective', 'optional', 'theoretical'])->update(['delivery_nature' => 'theoretical']);
    }

    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table): void {
            if (Schema::hasColumn('subjects', 'delivery_nature')) {
                $table->dropColumn('delivery_nature');
            }
        });

        Schema::dropIfExists('academic_department_responsibilities');
        Schema::dropIfExists('academic_department_heads');
    }
};
