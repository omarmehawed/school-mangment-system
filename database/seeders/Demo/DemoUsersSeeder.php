<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Enums\AuthEventType;
use App\Modules\Auth\Models\AuthenticationLog;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolDepartment;
use App\Shared\Enums\Locale;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DemoUsersSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'Demo@12345';

    public function run(): void
    {
        $mainBranch = Branch::query()->where('code', 'MAIN')->firstOrFail();
        $eastBranch = Branch::query()->where('code', 'EAST')->firstOrFail();

        $usersSpec = [
            // Administration & Operations
            ['username' => 'principal', 'name' => 'Dr. Khaled El-Masry', 'email' => 'principal@school.local', 'phone' => '+20 100 100 0001', 'role' => 'Principal', 'branches' => [$mainBranch->id, $eastBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::En, 'status' => AccountStatus::Active],
            ['username' => 'branch.east', 'name' => 'Mona Abdelrahman', 'email' => 'east.manager@school.local', 'phone' => '+20 100 100 0002', 'role' => 'Branch Manager', 'branches' => [$eastBranch->id], 'primary' => $eastBranch->id, 'locale' => Locale::Ar, 'status' => AccountStatus::Active],
            ['username' => 'hr.manager', 'name' => 'Rania Farouk', 'email' => 'hr@school.local', 'phone' => '+20 100 100 0003', 'role' => 'HR Manager', 'branches' => [$mainBranch->id, $eastBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::En, 'status' => AccountStatus::Active],
            ['username' => 'affairs.officer', 'name' => 'Tarek Soliman', 'email' => 'affairs@school.local', 'phone' => '+20 100 100 0004', 'role' => 'Student Affairs Officer', 'branches' => [$mainBranch->id, $eastBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::Ar, 'status' => AccountStatus::Active],
            ['username' => 'admissions.officer', 'name' => 'Nourhan Adel', 'email' => 'admissions@school.local', 'phone' => '+20 100 100 0005', 'role' => 'Admission Officer', 'branches' => [$mainBranch->id, $eastBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::En, 'status' => AccountStatus::Active],
            ['username' => 'floor.sup', 'name' => 'Mahmoud Hassan', 'email' => 'supervisor@school.local', 'phone' => '+20 100 100 0006', 'role' => 'Floor Supervisor', 'branches' => [$mainBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::Ar, 'status' => AccountStatus::Active],

            // Teachers (8 subject specialists)
            ['username' => 'teacher.math', 'name' => 'Ahmed El-Sayed', 'email' => 'math.teacher@school.local', 'phone' => '+20 100 200 0001', 'role' => 'Teacher', 'branches' => [$mainBranch->id, $eastBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::En, 'status' => AccountStatus::Active],
            ['username' => 'teacher.english', 'name' => 'Sarah Mansour', 'email' => 'english.teacher@school.local', 'phone' => '+20 100 200 0002', 'role' => 'Teacher', 'branches' => [$mainBranch->id, $eastBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::En, 'status' => AccountStatus::Active],
            ['username' => 'teacher.arabic', 'name' => 'Mustafa Kamel', 'email' => 'arabic.teacher@school.local', 'phone' => '+20 100 200 0003', 'role' => 'Teacher', 'branches' => [$mainBranch->id, $eastBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::Ar, 'status' => AccountStatus::Active],
            ['username' => 'teacher.science', 'name' => 'Dina Ibrahim', 'email' => 'science.teacher@school.local', 'phone' => '+20 100 200 0004', 'role' => 'Teacher', 'branches' => [$mainBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::En, 'status' => AccountStatus::Active],
            ['username' => 'teacher.cs', 'name' => 'Omar Sherif', 'email' => 'cs.teacher@school.local', 'phone' => '+20 100 200 0005', 'role' => 'Teacher', 'branches' => [$mainBranch->id, $eastBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::En, 'status' => AccountStatus::Active],
            ['username' => 'teacher.islamic', 'name' => 'Yasser Nabil', 'email' => 'islamic.teacher@school.local', 'phone' => '+20 100 200 0006', 'role' => 'Teacher', 'branches' => [$mainBranch->id, $eastBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::Ar, 'status' => AccountStatus::Active],
            ['username' => 'teacher.history', 'name' => 'Heba El-Gamal', 'email' => 'history.teacher@school.local', 'phone' => '+20 100 200 0007', 'role' => 'Teacher', 'branches' => [$mainBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::Ar, 'status' => AccountStatus::Active],
            ['username' => 'teacher.art', 'name' => 'Laila Tarek', 'email' => 'art.teacher@school.local', 'phone' => '+20 100 200 0008', 'role' => 'Teacher', 'branches' => [$eastBranch->id, $mainBranch->id], 'primary' => $eastBranch->id, 'locale' => Locale::En, 'status' => AccountStatus::Active],

            // Guardian Portal Accounts
            ['username' => 'parent.hassan', 'name' => 'Eng. Hassan El-Shazly', 'email' => 'parent.hassan@school.local', 'phone' => '+20 100 300 0001', 'role' => 'Parent', 'branches' => [$mainBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::Ar, 'status' => AccountStatus::Active],
            ['username' => 'parent.mansour', 'name' => 'Dr. Amal Mansour', 'email' => 'parent.mansour@school.local', 'phone' => '+20 100 300 0002', 'role' => 'Parent', 'branches' => [$eastBranch->id], 'primary' => $eastBranch->id, 'locale' => Locale::En, 'status' => AccountStatus::Active],

            // Student Portal Accounts
            ['username' => 'student.youssef', 'name' => 'Youssef Hassan El-Shazly', 'email' => 'youssef.shazly@school.local', 'phone' => '+20 100 400 0001', 'role' => 'Student', 'branches' => [$mainBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::En, 'status' => AccountStatus::Active],
            ['username' => 'student.salma', 'name' => 'Salma Hassan El-Shazly', 'email' => 'salma.shazly@school.local', 'phone' => '+20 100 400 0002', 'role' => 'Student', 'branches' => [$mainBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::Ar, 'status' => AccountStatus::Active],

            // Status showcase accounts for /admin/users
            ['username' => 'pending.staff', 'name' => 'Karim Wagdy (Pending)', 'email' => 'pending.staff@school.local', 'phone' => '+20 100 500 0001', 'role' => 'Assistant Teacher', 'branches' => [$mainBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::En, 'status' => AccountStatus::PendingActivation],
            ['username' => 'suspended.user', 'name' => 'Samir Fouad (Suspended)', 'email' => 'suspended@school.local', 'phone' => '+20 100 500 0002', 'role' => 'Accountant', 'branches' => [$mainBranch->id], 'primary' => $mainBranch->id, 'locale' => Locale::En, 'status' => AccountStatus::Suspended],
        ];

        $admin = User::query()->where('username', 'admin')->first();
        if ($admin !== null) {
            foreach ([$mainBranch->id, $eastBranch->id] as $branchId) {
                DB::table('user_branch_assignments')->updateOrInsert(
                    ['user_id' => $admin->id, 'branch_id' => $branchId],
                    ['is_primary' => $branchId === $mainBranch->id, 'created_at' => now(), 'updated_at' => now()],
                );
            }
        }

        $createdUsers = [];
        foreach ($usersSpec as $spec) {
            $user = User::query()->updateOrCreate(
                ['username' => $spec['username']],
                [
                    'name' => $spec['name'],
                    'email' => $spec['email'],
                    'phone' => $spec['phone'],
                    'email_verified_at' => now(),
                    'password' => self::DEMO_PASSWORD,
                    'status' => $spec['status'],
                    'preferred_locale' => $spec['locale'],
                    'password_changed_at' => now()->subDays(10),
                    'must_change_password' => false,
                ],
            );

            $user->syncRoles([$spec['role']]);
            $createdUsers[$spec['username']] = $user;

            foreach ($spec['branches'] as $branchId) {
                DB::table('user_branch_assignments')->updateOrInsert(
                    ['user_id' => $user->id, 'branch_id' => $branchId],
                    [
                        'is_primary' => $branchId === $spec['primary'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            }
        }

        // Wire branch managers & department heads now that users exist
        $principalId = ($createdUsers['principal'] ?? null)?->id;
        $eastManagerId = ($createdUsers['branch.east'] ?? null)?->id;
        $mathTeacherId = ($createdUsers['teacher.math'] ?? null)?->id;
        $affairsOfficerId = ($createdUsers['affairs.officer'] ?? null)?->id;
        $hrManagerId = ($createdUsers['hr.manager'] ?? null)?->id;
        $suspendedUserId = ($createdUsers['suspended.user'] ?? null)?->id;
        $parentHassanId = ($createdUsers['parent.hassan'] ?? null)?->id;

        $mainBranch->update(['manager_user_id' => $principalId]);
        $eastBranch->update(['manager_user_id' => $eastManagerId]);

        SchoolDepartment::query()->where('code', 'DEPT-EXEC')->update(['head_user_id' => $principalId]);
        SchoolDepartment::query()->where('code', 'DEPT-ACAD')->update(['head_user_id' => $mathTeacherId]);
        SchoolDepartment::query()->where('code', 'DEPT-STAF')->update(['head_user_id' => $affairsOfficerId]);
        SchoolDepartment::query()->where('code', 'DEPT-HR')->update(['head_user_id' => $hrManagerId]);
        SchoolDepartment::query()->where('code', 'DEPT-EAST')->update(['head_user_id' => $eastManagerId]);

        // Seed sample authentication logs (idempotent guard)
        if (AuthenticationLog::query()->count() < 5 && $admin !== null) {
            $logEntries = [
                ['user_id' => $admin->id, 'attempted_identifier' => 'admin', 'event_type' => AuthEventType::LoginSucceeded, 'result' => 'success', 'ip_address' => '127.0.0.1', 'user_agent' => 'Mozilla/5.0 (Demo Seed)', 'created_at' => now()->subHours(6)],
                ['user_id' => $principalId, 'attempted_identifier' => 'principal', 'event_type' => AuthEventType::AccountCreated, 'result' => 'success', 'ip_address' => '127.0.0.1', 'user_agent' => 'Mozilla/5.0 (Demo Seed)', 'created_at' => now()->subDays(5)],
                ['user_id' => $mathTeacherId, 'attempted_identifier' => 'teacher.math', 'event_type' => AuthEventType::LoginSucceeded, 'result' => 'success', 'ip_address' => '127.0.0.1', 'user_agent' => 'Mozilla/5.0 (Demo Seed)', 'created_at' => now()->subHours(3)],
                ['user_id' => $suspendedUserId, 'attempted_identifier' => 'suspended.user', 'event_type' => AuthEventType::AccountSuspended, 'result' => 'blocked', 'ip_address' => '127.0.0.1', 'user_agent' => 'Mozilla/5.0 (Demo Seed)', 'created_at' => now()->subDays(2)],
                ['user_id' => $parentHassanId, 'attempted_identifier' => 'parent.hassan', 'event_type' => AuthEventType::LoginSucceeded, 'result' => 'success', 'ip_address' => '127.0.0.1', 'user_agent' => 'Mozilla/5.0 (Demo Seed)', 'created_at' => now()->subHours(1)],
            ];

            foreach ($logEntries as $entry) {
                AuthenticationLog::query()->create($entry);
            }
        }
    }
}
