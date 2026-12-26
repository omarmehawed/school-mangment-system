<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'avatar_path')) {
            Schema::table('users', static function (Blueprint $table): void {
                $table->string('avatar_path')->nullable()->after('phone');
            });
        }

        if (Schema::hasTable('students') && ! Schema::hasColumn('students', 'photo_path')) {
            Schema::table('students', static function (Blueprint $table): void {
                $table->string('photo_path')->nullable()->after('profile_photo_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'avatar_path')) {
            Schema::table('users', static function (Blueprint $table): void {
                $table->dropColumn('avatar_path');
            });
        }

        if (Schema::hasTable('students') && Schema::hasColumn('students', 'photo_path')) {
            Schema::table('students', static function (Blueprint $table): void {
                $table->dropColumn('photo_path');
            });
        }
    }
};
