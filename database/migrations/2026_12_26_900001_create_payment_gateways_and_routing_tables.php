<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_gateways')) {
            Schema::create('payment_gateways', static function (Blueprint $table): void {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name_en', 120);
                $table->string('name_ar', 120);
                $table->string('provider_type', 20)->default('online'); // online | offline
                $table->boolean('is_active')->default(false);
                $table->boolean('is_default')->default(false);
                $table->string('allowed_methods', 30)->default('card_and_wallet'); // card_only | wallet_only | card_and_wallet
                $table->text('credentials')->nullable(); // Laravel encrypted:array cast
                $table->json('config')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('payment_gateway_category_routes')) {
            Schema::create('payment_gateway_category_routes', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('billable_category_id')->unique()->constrained('billable_categories')->cascadeOnDelete();
                $table->foreignId('payment_gateway_id')->constrained('payment_gateways')->cascadeOnDelete();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('payment_attempts')) {
            Schema::table('payment_attempts', static function (Blueprint $table): void {
                if (! Schema::hasColumn('payment_attempts', 'payment_gateway_id')) {
                    $table->foreignId('payment_gateway_id')->nullable()->after('payment_transaction_id')->constrained('payment_gateways')->nullOnDelete();
                }
                if (! Schema::hasColumn('payment_attempts', 'payment_channel')) {
                    $table->string('payment_channel', 50)->nullable()->after('gateway_code');
                }
                if (! Schema::hasColumn('payment_attempts', 'initiated_by_user_id')) {
                    $table->foreignId('initiated_by_user_id')->nullable()->after('payment_channel')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('payment_attempts', 'failure_reason')) {
                    $table->text('failure_reason')->nullable()->after('error_message');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payment_attempts')) {
            Schema::table('payment_attempts', static function (Blueprint $table): void {
                if (Schema::hasColumn('payment_attempts', 'initiated_by_user_id')) {
                    $table->dropConstrainedForeignId('initiated_by_user_id');
                }
                if (Schema::hasColumn('payment_attempts', 'payment_gateway_id')) {
                    $table->dropConstrainedForeignId('payment_gateway_id');
                }
                foreach (['failure_reason', 'payment_channel'] as $col) {
                    if (Schema::hasColumn('payment_attempts', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('payment_gateway_category_routes');
        Schema::dropIfExists('payment_gateways');
    }
};
