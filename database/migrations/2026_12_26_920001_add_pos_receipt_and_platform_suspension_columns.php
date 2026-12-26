<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payment_transactions')) {
            Schema::table('payment_transactions', static function (Blueprint $table): void {
                if (! Schema::hasColumn('payment_transactions', 'payment_channel')) {
                    $table->string('payment_channel', 40)->nullable()->after('gateway_code');
                }
                if (! Schema::hasColumn('payment_transactions', 'pos_receipt_path')) {
                    $table->string('pos_receipt_path')->nullable()->after('external_bank_reference');
                }
                if (! Schema::hasColumn('payment_transactions', 'pos_reference_number')) {
                    $table->string('pos_reference_number', 120)->nullable()->after('pos_receipt_path');
                }
            });
        }

        if (Schema::hasTable('students')) {
            Schema::table('students', static function (Blueprint $table): void {
                if (! Schema::hasColumn('students', 'is_platform_suspended')) {
                    $table->boolean('is_platform_suspended')->default(false)->index();
                }
                if (! Schema::hasColumn('students', 'platform_suspended_reason')) {
                    $table->string('platform_suspended_reason')->nullable();
                }
                if (! Schema::hasColumn('students', 'platform_suspended_at')) {
                    $table->timestamp('platform_suspended_at')->nullable();
                }
                if (! Schema::hasColumn('students', 'platform_suspended_by')) {
                    $table->foreignId('platform_suspended_by')->nullable()->constrained('users')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payment_transactions')) {
            Schema::table('payment_transactions', static function (Blueprint $table): void {
                foreach (['pos_reference_number', 'pos_receipt_path', 'payment_channel'] as $col) {
                    if (Schema::hasColumn('payment_transactions', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('students')) {
            Schema::table('students', static function (Blueprint $table): void {
                if (Schema::hasColumn('students', 'platform_suspended_by')) {
                    $table->dropConstrainedForeignId('platform_suspended_by');
                }
                foreach (['platform_suspended_at', 'platform_suspended_reason', 'is_platform_suspended'] as $col) {
                    if (Schema::hasColumn('students', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
