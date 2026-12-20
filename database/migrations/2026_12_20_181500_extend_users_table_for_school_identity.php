<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 100)->after('name')->unique();
            $table->string('email')->nullable()->change();
            $table->string('status', 32)->default('active')->after('password')->index();
            $table->string('phone', 30)->nullable()->after('status');
            $table->string('preferred_locale', 5)->default('en')->after('phone');
            $table->timestamp('last_login_at')->nullable()->after('preferred_locale')->index();
            $table->timestamp('password_changed_at')->nullable()->after('last_login_at');
            $table->boolean('must_change_password')->default(false)->after('password_changed_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'username',
                'status',
                'phone',
                'preferred_locale',
                'last_login_at',
                'password_changed_at',
                'must_change_password',
            ]);
            $table->string('email')->nullable(false)->change();
        });
    }
};
