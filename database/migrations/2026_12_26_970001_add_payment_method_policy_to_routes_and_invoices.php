<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payment_gateway_category_routes') && ! Schema::hasColumn('payment_gateway_category_routes', 'allowed_online_methods')) {
            Schema::table('payment_gateway_category_routes', static function (Blueprint $table): void {
                $table->string('allowed_online_methods', 20)->default('both')->after('payment_gateway_id');
            });
        }

        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', static function (Blueprint $table): void {
                if (! Schema::hasColumn('invoices', 'payment_gateway_id')) {
                    $table->foreignId('payment_gateway_id')->nullable()->after('currency_code')->constrained('payment_gateways')->nullOnDelete();
                }
                if (! Schema::hasColumn('invoices', 'allowed_online_methods')) {
                    $table->string('allowed_online_methods', 20)->nullable()->after('payment_gateway_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', static function (Blueprint $table): void {
                if (Schema::hasColumn('invoices', 'allowed_online_methods')) {
                    $table->dropColumn('allowed_online_methods');
                }
                if (Schema::hasColumn('invoices', 'payment_gateway_id')) {
                    $table->dropConstrainedForeignId('payment_gateway_id');
                }
            });
        }

        if (Schema::hasTable('payment_gateway_category_routes') && Schema::hasColumn('payment_gateway_category_routes', 'allowed_online_methods')) {
            Schema::table('payment_gateway_category_routes', static function (Blueprint $table): void {
                $table->dropColumn('allowed_online_methods');
            });
        }
    }
};
