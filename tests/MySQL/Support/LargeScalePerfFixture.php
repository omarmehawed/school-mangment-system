<?php

declare(strict_types=1);

namespace Tests\MySQL\Support;

use App\Models\User;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Seeds a realistic large-scale MySQL 8.4 fixture (5,000 students, 5,000 financial accounts,
 * 50,000 charges, a 3-child parent family, and 20 exam timetable entries) for T-PERF baselines.
 */
final class LargeScalePerfFixture
{
    public const SCHOOL_CODE = 'PERF-5K-SCH';

    public const STUDENT_COUNT = 5000;

    public const CHARGES_PER_STUDENT = 10;

    /**
     * @return array{admin_id: int, parent_id: int, branch_id: int, academic_year_id: int}
     */
    public static function ensureSeeded(): array
    {
        $existingSchool = DB::table('school_profiles')->where('code', self::SCHOOL_CODE)->first();
        if ($existingSchool !== null) {
            $adminId = (int) DB::table('users')->where('email', 'perf.admin@school.test')->value('id');
            $parentId = (int) DB::table('users')->where('email', 'perf.parent@school.test')->value('id');
            $branchId = (int) DB::table('branches')->where('school_profile_id', $existingSchool->id)->value('id');
            $yearId = (int) DB::table('academic_years')->where('school_profile_id', $existingSchool->id)->value('id');
            $expectedCharges = self::STUDENT_COUNT * self::CHARGES_PER_STUDENT;
            $actualCharges = DB::table('charges')->where('charge_number', 'like', 'PERF-CHG-%')->count();

            if ($adminId > 0 && $parentId > 0 && $branchId > 0 && $yearId > 0 && $actualCharges === $expectedCharges) {
                return [
                    'admin_id' => $adminId,
                    'parent_id' => $parentId,
                    'branch_id' => $branchId,
                    'academic_year_id' => $yearId,
                ];
            }

            // Partial seed from an interrupted run: wipe and re-seed cleanly.
            Artisan::call('migrate:fresh', ['--database' => 'mysql', '--force' => true]);
        }

        Artisan::call('db:seed', ['--class' => RolesAndPermissionsSeeder::class, '--force' => true]);

        $now = '2026-12-27 12:00:00';

        $schoolId = DB::table('school_profiles')->insertGetId([
            'name_en' => 'Performance Benchmark School',
            'name_ar' => 'مدرسة قياس الأداء',
            'code' => self::SCHOOL_CODE,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        SchoolModuleSetting::query()->updateOrCreate(
            ['school_profile_id' => $schoolId, 'module_key' => 'finance'],
            ['is_enabled' => true]
        );

        $branchId = DB::table('branches')->insertGetId([
            'school_profile_id' => $schoolId,
            'name_en' => 'Main Campus',
            'name_ar' => 'الفرع الرئيسي',
            'code' => 'PERF-BR-1',
            'is_default' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $yearId = DB::table('academic_years')->insertGetId([
            'school_profile_id' => $schoolId,
            'name_en' => '2026-2027',
            'name_ar' => '٢٠٢٦-٢٠٢٧',
            'code' => 'PERF-AY-26',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
            'is_current' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $stageId = DB::table('educational_stages')->insertGetId([
            'name_en' => 'Primary',
            'name_ar' => 'الابتدائية',
            'code' => 'PERF-STG-1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $gradeId = DB::table('grade_levels')->insertGetId([
            'educational_stage_id' => $stageId,
            'name_en' => 'Grade 5',
            'name_ar' => 'الصف الخامس',
            'code' => 'PERF-GRD-5',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $subjectId = DB::table('subjects')->insertGetId([
            'name_en' => 'Mathematics',
            'name_ar' => 'الرياضيات',
            'code' => 'PERF-SUB-M',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $roomId = DB::table('classrooms')->insertGetId([
            'branch_id' => $branchId,
            'name' => 'Hall 1',
            'code' => 'PERF-RM-1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $categoryId = DB::table('billable_categories')->insertGetId([
            'code' => 'PERF-TUI',
            'name_en' => 'Tuition',
            'name_ar' => 'المصروفات',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $billableItemId = DB::table('billable_items')->insertGetId([
            'billable_category_id' => $categoryId,
            'code' => 'PERF-TUI-G5',
            'name_en' => 'Grade 5 Tuition',
            'name_ar' => 'مصروفات الصف الخامس',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $admin = User::factory()->create([
            'name' => 'Perf Admin',
            'email' => 'perf.admin@school.test',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('School Administrator');

        $parent = User::factory()->create([
            'name' => 'Perf Parent',
            'email' => 'perf.parent@school.test',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $parent->assignRole('Parent');

        $guardianId = DB::table('guardians')->insertGetId([
            'user_id' => $parent->id,
            'first_name' => 'Perf',
            'last_name' => 'Parent',
            'first_name_en' => 'Perf',
            'last_name_en' => 'Parent',
            'first_name_ar' => 'ولي',
            'last_name_ar' => 'أمر',
            'primary_phone' => '01099990001',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Bulk insert 5,000 students in chunks of 1,000.
        for ($offset = 0; $offset < self::STUDENT_COUNT; $offset += 1000) {
            $batch = [];
            for ($i = 1; $i <= 1000; $i++) {
                $n = $offset + $i;
                $batch[] = [
                    'student_number' => sprintf('PERF-STU-%05d', $n),
                    'first_name' => 'Student',
                    'last_name' => (string) $n,
                    'first_name_en' => 'Student',
                    'last_name_en' => (string) $n,
                    'first_name_ar' => 'طالب',
                    'last_name_ar' => (string) $n,
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('students')->insert($batch);
        }

        $studentIds = DB::table('students')
            ->where('student_number', 'like', 'PERF-STU-%')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        // Link first 3 students to the benchmark parent.
        $guardianLinks = [];
        foreach (array_slice($studentIds, 0, 3) as $idx => $sid) {
            $guardianLinks[] = [
                'student_id' => $sid,
                'guardian_id' => $guardianId,
                'relationship_type' => 'father',
                'is_primary_contact' => $idx === 0 ? 1 : 0,
                'is_financial_responsible' => 1,
                'can_view_financial' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('student_guardians')->insert($guardianLinks);

        // Bulk insert 5,000 student financial accounts.
        $accountChunks = array_chunk($studentIds, 1000);
        $accSeq = 1;
        foreach ($accountChunks as $chunk) {
            $batch = [];
            foreach ($chunk as $sid) {
                $batch[] = [
                    'student_id' => $sid,
                    'branch_id' => $branchId,
                    'account_number' => sprintf('PERF-ACC-%05d', $accSeq++),
                    'currency_code' => 'EGP',
                    'balance' => '10000.00',
                    'total_charged' => '10000.00',
                    'total_discounted' => '0.00',
                    'total_paid' => '0.00',
                    'total_refunded' => '0.00',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('student_financial_accounts')->insert($batch);
        }

        $accounts = DB::table('student_financial_accounts')
            ->where('account_number', 'like', 'PERF-ACC-%')
            ->orderBy('id')
            ->get(['id', 'student_id']);

        // Bulk insert 50,000 charges (10 per student) in chunks of 2,000.
        $chargeBatch = [];
        $chgSeq = 1;
        foreach ($accounts as $acc) {
            for ($c = 1; $c <= self::CHARGES_PER_STUDENT; $c++) {
                $seq = $chgSeq++;
                $chargeBatch[] = [
                    'student_financial_account_id' => $acc->id,
                    'student_id' => $acc->student_id,
                    'academic_year_id' => $yearId,
                    'branch_id' => $branchId,
                    'billable_item_id' => $billableItemId,
                    'charge_number' => sprintf('PERF-CHG-%06d', $seq),
                    'source_type' => 'perf_fixture',
                    'source_id' => $seq,
                    'description_en_snapshot' => 'Tuition Installment '.$c,
                    'description_ar_snapshot' => 'قسط مصروفات '.$c,
                    'quantity' => 1,
                    'unit_amount' => '1000.00',
                    'original_amount' => '1000.00',
                    'discount_amount' => '0.00',
                    'tax_amount' => '0.00',
                    'final_amount' => '1000.00',
                    'paid_amount' => '0.00',
                    'remaining_amount' => '1000.00',
                    'currency_code' => 'EGP',
                    'status' => 'open',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($chargeBatch) >= 2000) {
                    DB::table('charges')->insert($chargeBatch);
                    $chargeBatch = [];
                }
            }
        }
        if ($chargeBatch !== []) {
            DB::table('charges')->insert($chargeBatch);
        }

        // Seed 20 published exam timetable entries.
        $examRows = [];
        for ($e = 1; $e <= 20; $e++) {
            $day = min(28, $e);
            $examRows[] = [
                'academic_year_id' => $yearId,
                'branch_id' => $branchId,
                'grade_level_id' => $gradeId,
                'subject_id' => $subjectId,
                'exam_date' => sprintf('2027-01-%02d', $day),
                'start_time' => '09:00:00',
                'end_time' => '11:00:00',
                'room_or_committee' => 'Hall 1',
                'room_ids' => json_encode([$roomId]),
                'status' => 'published',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('exam_timetable_entries')->insert($examRows);

        return [
            'admin_id' => $admin->id,
            'parent_id' => $parent->id,
            'branch_id' => $branchId,
            'academic_year_id' => $yearId,
        ];
    }
}
