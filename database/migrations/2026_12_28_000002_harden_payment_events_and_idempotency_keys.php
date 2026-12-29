<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payment_events')) {
            Schema::table('payment_events', static function (Blueprint $table): void {
                if (! Schema::hasColumn('payment_events', 'payment_attempt_id')) {
                    $table->foreignId('payment_attempt_id')
                        ->nullable()
                        ->after('payment_transaction_id')
                        ->constrained('payment_attempts')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('payment_events', 'gateway_code')) {
                    $table->string('gateway_code', 60)->nullable()->after('payment_attempt_id');
                }
                if (! Schema::hasColumn('payment_events', 'signature_verified')) {
                    $table->boolean('signature_verified')->default(false)->after('external_event_id');
                }
                if (! Schema::hasColumn('payment_events', 'processed_at')) {
                    $table->timestamp('processed_at')->nullable()->after('occurred_at');
                }

                $table->unique(['gateway_code', 'external_event_id'], 'payment_events_gateway_ext_event_uk');
            });
        }

        if (! Schema::hasTable('financial_idempotency_keys')) {
            Schema::create('financial_idempotency_keys', static function (Blueprint $table): void {
                $table->id();
                $table->string('operation', 80);
                $table->string('idempotency_key', 120);
                $table->string('resource_type', 120)->nullable();
                $table->unsignedBigInteger('resource_id')->nullable();
                $table->json('response_payload')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['operation', 'idempotency_key'], 'fin_idemp_op_key_uk');
                $table->index(['resource_type', 'resource_id'], 'fin_idemp_resource_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_idempotency_keys');

        if (Schema::hasTable('payment_events')) {
            Schema::table('payment_events', static function (Blueprint $table): void {
                $table->dropUnique('payment_events_gateway_ext_event_uk');
                if (Schema::hasColumn('payment_events', 'processed_at')) {
                    $table->dropColumn('processed_at');
                }
                if (Schema::hasColumn('payment_events', 'signature_verified')) {
                    $table->dropColumn('signature_verified');
                }
                if (Schema::hasColumn('payment_events', 'gateway_code')) {
                    $table->dropColumn('gateway_code');
                }
                if (Schema::hasColumn('payment_events', 'payment_attempt_id')) {
                    $table->dropConstrainedForeignId('payment_attempt_id');
                }
            });
        }
    }
};
