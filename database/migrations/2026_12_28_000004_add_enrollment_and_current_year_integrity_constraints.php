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
        $driver = DB::connection()->getDriverName();

        // EN-1: Prevent duplicate non-cancelled/non-withdrawn enrollments per (student_id, academic_year_id).
        if (Schema::hasTable('student_enrollments')) {
            $dupes = DB::table('student_enrollments')
                ->select('student_id', 'academic_year_id', DB::raw('COUNT(*) as cnt'))
                ->whereNotIn('enrollment_status', ['cancelled', 'withdrawn'])
                ->groupBy('student_id', 'academic_year_id')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            if ($dupes->isNotEmpty()) {
                $pairs = $dupes->map(static fn ($d): string => "student={$d->student_id}/year={$d->academic_year_id}")->implode(', ');
                throw new RuntimeException("Cannot apply EN-1 unique enrollment constraint; resolve existing duplicates first: {$pairs}");
            }

            if ($driver === 'mysql' || $driver === 'mariadb') {
                if (! Schema::hasColumn('student_enrollments', 'active_enrollment_guard')) {
                    DB::statement(
                        "ALTER TABLE `student_enrollments` ADD COLUMN `active_enrollment_guard` TINYINT GENERATED ALWAYS AS (CASE WHEN `enrollment_status` NOT IN ('cancelled', 'withdrawn') THEN 1 ELSE NULL END) STORED"
                    );
                }
                Schema::table('student_enrollments', static function (Blueprint $table): void {
                    $table->unique(
                        ['student_id', 'academic_year_id', 'active_enrollment_guard'],
                        'student_enrollments_active_year_uk'
                    );
                });
            } elseif ($driver === 'sqlite') {
                DB::statement(
                    "CREATE UNIQUE INDEX IF NOT EXISTS student_enrollments_active_year_uk ON student_enrollments (student_id, academic_year_id) WHERE enrollment_status NOT IN ('cancelled', 'withdrawn')"
                );
            }
        }

        // EN-4: Enforce at most one current academic year per school_profile_id.
        if (Schema::hasTable('academic_years')) {
            $currentDupes = DB::table('academic_years')
                ->select('school_profile_id', DB::raw('COUNT(*) as cnt'))
                ->where('is_current', true)
                ->groupBy('school_profile_id')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            if ($currentDupes->isNotEmpty()) {
                throw new RuntimeException('Cannot apply EN-4 single current academic year constraint; multiple years are marked is_current=1.');
            }

            if ($driver === 'mysql' || $driver === 'mariadb') {
                if (! Schema::hasColumn('academic_years', 'current_year_guard')) {
                    DB::statement(
                        'ALTER TABLE `academic_years` ADD COLUMN `current_year_guard` TINYINT GENERATED ALWAYS AS (CASE WHEN `is_current` = 1 THEN 1 ELSE NULL END) STORED'
                    );
                }
                Schema::table('academic_years', static function (Blueprint $table): void {
                    $table->unique(
                        ['school_profile_id', 'current_year_guard'],
                        'academic_years_single_current_uk'
                    );
                });
            } elseif ($driver === 'sqlite') {
                DB::statement(
                    'CREATE UNIQUE INDEX IF NOT EXISTS academic_years_single_current_uk ON academic_years (school_profile_id) WHERE is_current = 1'
                );
            }
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if (Schema::hasTable('academic_years')) {
            if ($driver === 'mysql' || $driver === 'mariadb') {
                Schema::table('academic_years', static function (Blueprint $table): void {
                    $table->dropUnique('academic_years_single_current_uk');
                });
                if (Schema::hasColumn('academic_years', 'current_year_guard')) {
                    DB::statement('ALTER TABLE `academic_years` DROP COLUMN `current_year_guard`');
                }
            } elseif ($driver === 'sqlite') {
                DB::statement('DROP INDEX IF EXISTS academic_years_single_current_uk');
            }
        }

        if (Schema::hasTable('student_enrollments')) {
            if ($driver === 'mysql' || $driver === 'mariadb') {
                Schema::table('student_enrollments', static function (Blueprint $table): void {
                    $table->dropUnique('student_enrollments_active_year_uk');
                });
                if (Schema::hasColumn('student_enrollments', 'active_enrollment_guard')) {
                    DB::statement('ALTER TABLE `student_enrollments` DROP COLUMN `active_enrollment_guard`');
                }
            } elseif ($driver === 'sqlite') {
                DB::statement('DROP INDEX IF EXISTS student_enrollments_active_year_uk');
            }
        }
    }
};
