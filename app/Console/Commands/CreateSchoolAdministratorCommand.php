<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Enums\AuthEventType;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Services\AuthenticationLogService;
use App\Shared\Enums\Locale;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateSchoolAdministratorCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'school:admin:create
        {--name= : Administrator full name}
        {--username= : Unique login username}
        {--email= : Optional email address}
        {--locale=en : Preferred locale (en or ar)}
        {--force-additional : Explicitly allow creating an additional School Administrator}';

    /**
     * @var string
     */
    protected $description = 'Safely create the initial School Administrator account for this school installation (CLI only)';

    public function handle(AuthenticationLogService $authLogs): int
    {
        if (! $this->laravel->runningInConsole()) {
            $this->error('This command may only be executed from the CLI.');

            return self::FAILURE;
        }

        // Ensure default roles & permissions exist idempotently
        if (! Role::query()->where('name', Role::SCHOOL_ADMINISTRATOR)->exists()) {
            $this->call(RolesAndPermissionsSeeder::class);
        }

        $existingCount = User::role(Role::SCHOOL_ADMINISTRATOR)
            ->where('status', AccountStatus::Active->value)
            ->count();

        if ($existingCount > 0 && ! (bool) $this->option('force-additional')) {
            $this->warn("An active School Administrator account already exists ({$existingCount}).");
            $this->line('Pass --force-additional only when explicitly authorized to create another School Administrator.');

            return self::FAILURE;
        }

        $name = (string) ($this->option('name') ?: $this->ask('Administrator full name'));
        $username = Str::lower(trim((string) ($this->option('username') ?: $this->ask('Unique username'))));
        $emailInput = $this->option('email') !== null
            ? trim((string) $this->option('email'))
            : trim((string) $this->ask('Optional email address (leave blank to skip)', ''));
        $email = $emailInput !== '' ? Str::lower($emailInput) : null;
        $localeInput = (string) ($this->option('locale') ?: 'en');

        $password = (string) $this->secret('Password');
        $passwordConfirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make(
            [
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'preferred_locale' => $localeInput,
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'username' => ['required', 'string', 'min:3', 'max:100', 'alpha_dash:ascii', 'unique:users,username'],
                'email' => ['nullable', 'string', 'email', 'max:255', 'unique:users,email'],
                'preferred_locale' => ['required', 'in:en,ar'],
                'password' => ['required', 'confirmed', Password::defaults()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        /** @var User $admin */
        $admin = DB::transaction(function () use ($name, $username, $email, $localeInput, $password, $authLogs): User {
            $user = User::query()->create([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'email_verified_at' => $email !== null ? now() : null,
                'password' => $password,
                'status' => AccountStatus::Active,
                'preferred_locale' => Locale::from($localeInput),
                'password_changed_at' => now(),
                'must_change_password' => false,
            ]);

            $user->assignRole(Role::SCHOOL_ADMINISTRATOR);

            $authLogs->record(
                eventType: AuthEventType::AdminCreated,
                result: 'success',
                user: $user,
                attemptedIdentifier: $username,
                metadata: ['source' => 'cli:school:admin:create'],
            );

            return $user;
        });

        $this->info("School Administrator '{$admin->username}' created successfully (ID: {$admin->id}).");

        return self::SUCCESS;
    }
}
