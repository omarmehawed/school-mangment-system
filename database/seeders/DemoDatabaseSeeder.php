<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Demo\DemoAcademicSeeder;
use Database\Seeders\Demo\DemoSchoolSetupSeeder;
use Database\Seeders\Demo\DemoStaffSeeder;
use Database\Seeders\Demo\DemoStudentAffairsSeeder;
use Database\Seeders\Demo\DemoStudentsSeeder;
use Database\Seeders\Demo\DemoTimetableSeeder;
use Database\Seeders\Demo\DemoUsersSeeder;
use Illuminate\Database\Seeder;

/**
 * Full-system bilingual (EN/AR) demo database seeder covering all completed modules:
 * Auth & RBAC, School Setup, Academic Structure, Staff & Teachers,
 * Students & Admissions, Student Affairs, and Timetable & Scheduling.
 *
 * Refuses to run in production environments. Safe to re-run (idempotent).
 */
final class DemoDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoDatabaseSeeder cannot run in production.');

            return;
        }

        // 1. Baseline catalogs & local admin
        $this->call([
            RolesAndPermissionsSeeder::class,
            SchoolAdminSeeder::class,
            LeaveTypeSeeder::class,
            StaffClassificationSeeder::class,
            StudentDocumentTypeSeeder::class,
            StudentAffairsCatalogSeeder::class,
        ]);

        // 2. Full-system demo datasets in strict dependency order
        $this->call([
            DemoSchoolSetupSeeder::class,
            DemoUsersSeeder::class,
            DemoAcademicSeeder::class,
            DemoStaffSeeder::class,
            DemoStudentsSeeder::class,
            DemoStudentAffairsSeeder::class,
            DemoTimetableSeeder::class,
        ]);

        $this->command?->info('DemoDatabaseSeeder completed successfully across all modules.');
    }
}
