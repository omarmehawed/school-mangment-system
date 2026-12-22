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
        Schema::table('school_departments', function (Blueprint $table): void {
            if (! Schema::hasColumn('school_departments', 'is_academic_affairs')) {
                $table->boolean('is_academic_affairs')->default(false)->after('status');
            }
        });

        Schema::table('staff_categories', function (Blueprint $table): void {
            if (! Schema::hasColumn('staff_categories', 'staff_type')) {
                $table->string('staff_type', 32)->default('administrative')->after('code');
            }
        });

        Schema::table('staff_profiles', function (Blueprint $table): void {
            if (! Schema::hasColumn('staff_profiles', 'first_name')) {
                $table->string('first_name', 120)->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('staff_profiles', 'last_name')) {
                $table->string('last_name', 120)->nullable()->after('first_name');
            }
            if (! Schema::hasColumn('staff_profiles', 'staff_category_id')) {
                $table->foreignId('staff_category_id')
                    ->nullable()
                    ->after('school_department_id')
                    ->constrained('staff_categories')
                    ->nullOnDelete();
            }
            $table->string('job_title_en', 150)->nullable()->change();
            $table->string('job_title_ar', 150)->nullable()->change();
        });

        // Backfill single first_name / last_name from existing EN/AR columns
        DB::table('staff_profiles')->whereNull('first_name')->update([
            'first_name' => DB::raw('COALESCE(NULLIF(first_name_en, ""), first_name_ar)'),
            'last_name' => DB::raw('COALESCE(NULLIF(last_name_en, ""), last_name_ar)'),
        ]);

        // Map existing staff categories to staff_type
        DB::table('staff_categories')->where('code', 'TEACHING')->update(['staff_type' => 'teacher']);
        DB::table('staff_categories')->whereIn('code', ['ADMIN', 'MANAGEMENT'])->update(['staff_type' => 'administrative']);
        DB::table('staff_categories')->whereIn('code', ['OPERATIONS', 'SUPPORT', 'MEDICAL'])->update(['staff_type' => 'support']);

        // Mark Academic Affairs department
        DB::table('school_departments')
            ->where('code', 'DEPT-ACAD')
            ->orWhere('name_en', 'like', '%Academic Affairs%')
            ->update(['is_academic_affairs' => true]);
    }

    public function down(): void
    {
        Schema::table('staff_profiles', function (Blueprint $table): void {
            if (Schema::hasColumn('staff_profiles', 'staff_category_id')) {
                $table->dropConstrainedForeignId('staff_category_id');
            }
            if (Schema::hasColumn('staff_profiles', 'last_name')) {
                $table->dropColumn('last_name');
            }
            if (Schema::hasColumn('staff_profiles', 'first_name')) {
                $table->dropColumn('first_name');
            }
        });

        Schema::table('staff_categories', function (Blueprint $table): void {
            if (Schema::hasColumn('staff_categories', 'staff_type')) {
                $table->dropColumn('staff_type');
            }
        });

        Schema::table('school_departments', function (Blueprint $table): void {
            if (Schema::hasColumn('school_departments', 'is_academic_affairs')) {
                $table->dropColumn('is_academic_affairs');
            }
        });
    }
};
