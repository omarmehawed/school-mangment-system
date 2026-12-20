<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Models\Role;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use App\Shared\Enums\Locale;
use Illuminate\Database\Seeder;

class SchoolAdminSeeder extends Seeder
{
    /**
     * Seed a local development School Administrator account for testing.
     * Refuses to run in production environments.
     */
    public function run(SchoolSetupService $schoolSetup): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('SchoolAdminSeeder is disabled in production. Use "php artisan school:admin:create" instead.');

            return;
        }

        $this->call(RolesAndPermissionsSeeder::class);
        $schoolSetup->getOrInitializeSchool();

        $username = 'admin';
        $email = 'admin@school.local';
        $password = 'Admin@12345';

        $admin = User::query()->updateOrCreate(
            ['username' => $username],
            [
                'name' => 'School Administrator',
                'email' => $email,
                'email_verified_at' => now(),
                'password' => $password,
                'status' => AccountStatus::Active,
                'preferred_locale' => Locale::En,
                'password_changed_at' => now(),
                'must_change_password' => false,
            ],
        );

        $admin->syncRoles([Role::SCHOOL_ADMINISTRATOR]);

        $this->command?->info("Local School Administrator ready: username='{$admin->username}', email='{$admin->email}'");
    }
}
