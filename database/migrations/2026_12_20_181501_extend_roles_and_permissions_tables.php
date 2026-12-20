<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->string('display_name_en', 120)->nullable()->after('guard_name');
            $table->string('display_name_ar', 120)->nullable()->after('display_name_en');
            $table->text('description_en')->nullable()->after('display_name_ar');
            $table->text('description_ar')->nullable()->after('description_en');
            $table->boolean('is_system')->default(false)->after('description_ar')->index();
            $table->boolean('is_protected')->default(false)->after('is_system');
            $table->boolean('is_active')->default(true)->after('is_protected')->index();
            $table->string('scope', 32)->default('school_wide')->after('is_active')->index();
        });

        Schema::table('permissions', function (Blueprint $table): void {
            $table->string('module', 64)->default('core')->after('guard_name')->index();
            $table->string('display_name_en', 150)->nullable()->after('module');
            $table->string('display_name_ar', 150)->nullable()->after('display_name_en');
            $table->text('description_en')->nullable()->after('display_name_ar');
            $table->text('description_ar')->nullable()->after('description_en');
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->dropColumn([
                'display_name_en',
                'display_name_ar',
                'description_en',
                'description_ar',
                'is_system',
                'is_protected',
                'is_active',
                'scope',
            ]);
        });

        Schema::table('permissions', function (Blueprint $table): void {
            $table->dropColumn([
                'module',
                'display_name_en',
                'display_name_ar',
                'description_en',
                'description_ar',
            ]);
        });
    }
};
