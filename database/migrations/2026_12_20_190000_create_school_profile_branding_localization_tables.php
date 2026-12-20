<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('singleton_key')->default(1)->unique();
            $table->string('name_en', 191);
            $table->string('name_ar', 191);
            $table->string('official_name', 191)->nullable();
            $table->string('display_name', 191)->nullable();
            $table->string('code', 64)->unique();
            $table->string('classification', 40)->default('private');
            $table->string('educational_system', 120)->nullable();
            $table->unsignedSmallInteger('established_year')->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->json('supported_stages')->nullable();
            $table->string('status', 32)->default('setup_incomplete')->index();

            // Contact information
            $table->string('email', 191)->nullable();
            $table->string('primary_phone', 40)->nullable();
            $table->string('alternative_phone', 40)->nullable();
            $table->string('whatsapp', 40)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('governorate', 100)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('postal_code', 30)->nullable();
            $table->string('website', 255)->nullable();

            // Setup wizard progress persistence
            $table->unsignedTinyInteger('wizard_current_step')->default(1);
            $table->json('wizard_draft')->nullable();
            $table->timestamp('setup_completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('school_branding', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_profile_id')->unique()->constrained('school_profiles')->cascadeOnDelete();
            $table->string('main_logo_path', 255)->nullable();
            $table->string('alt_logo_path', 255)->nullable();
            $table->string('light_logo_path', 255)->nullable();
            $table->string('dark_logo_path', 255)->nullable();
            $table->string('favicon_path', 255)->nullable();
            $table->string('login_logo_path', 255)->nullable();
            $table->string('primary_color', 20)->default('#1d4ed8');
            $table->string('secondary_color', 20)->default('#0284c7');
            $table->string('accent_color', 20)->default('#059669');
            $table->string('background_color', 20)->default('#ffffff');
            $table->string('sidebar_color', 20)->default('#f8fafc');
            $table->string('header_color', 20)->default('#ffffff');
            $table->string('font_en', 80)->default('Instrument Sans');
            $table->string('font_ar', 80)->default('Noto Sans Arabic');
            $table->timestamps();
        });

        Schema::create('school_localization_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_profile_id')->unique()->constrained('school_profiles')->cascadeOnDelete();
            $table->string('default_locale', 5)->default('en');
            $table->json('enabled_locales');
            $table->string('timezone', 64)->default('Africa/Cairo');
            $table->string('date_format', 32)->default('Y-m-d');
            $table->string('time_format', 32)->default('H:i');
            $table->unsignedTinyInteger('week_start_day')->default(0); // 0=Sunday
            $table->string('number_format', 32)->default('western');
            $table->string('decimal_separator', 4)->default('.');
            $table->string('thousands_separator', 4)->default(',');
            $table->string('currency_code', 10)->default('EGP');
            $table->string('secondary_calendar', 32)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_localization_settings');
        Schema::dropIfExists('school_branding');
        Schema::dropIfExists('school_profiles');
    }
};
