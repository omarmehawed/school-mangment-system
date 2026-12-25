<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_methods')) {
            Schema::create('payment_methods', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 60)->unique();
                $table->string('name_en');
                $table->string('name_ar');
                $table->string('channel_type', 30)->default('manual_cash');
                $table->string('gateway_driver', 60)->default('manual_cash');
                $table->boolean('requires_verification')->default(false);
                $table->boolean('requires_cash_drawer')->default(false);
                $table->boolean('is_active')->default(true);
                $table->string('external_account_code', 60)->nullable();
                $table->json('config_json')->nullable();
                $table->timestamps();

                $table->index(['is_active', 'channel_type']);
            });
        }

        if (! Schema::hasTable('cash_drawer_sessions')) {
            Schema::create('cash_drawer_sessions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->foreignId('cashier_user_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('session_number', 60)->unique();
                $table->char('currency_code', 3)->default('USD');
                $table->decimal('opening_float', 12, 2)->default(0.00);
                $table->decimal('expected_cash_total', 12, 2)->default(0.00);
                $table->decimal('counted_cash_total', 12, 2)->nullable();
                $table->decimal('variance_amount', 12, 2)->nullable();
                $table->string('status', 30)->default('open');
                $table->text('close_notes')->nullable();
                $table->timestamp('opened_at')->useCurrent();
                $table->timestamp('closed_at')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();

                $table->index(['branch_id', 'status']);
                $table->index(['cashier_user_id', 'status']);
            });
        }

        if (! Schema::hasTable('payment_transactions')) {
            Schema::create('payment_transactions', function (Blueprint $table): void {
                $table->id();
                $table->string('reference', 80)->unique();
                $table->string('idempotency_key', 120)->nullable()->unique();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->foreignId('student_financial_account_id')->nullable()->constrained('student_financial_accounts')->restrictOnDelete();
                $table->foreignId('guardian_id')->nullable()->constrained('guardians')->nullOnDelete();
                $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
                $table->foreignId('cash_drawer_session_id')->nullable()->constrained('cash_drawer_sessions')->nullOnDelete();
                $table->string('gateway_code', 60);
                $table->string('provider_reference', 120)->nullable();
                $table->decimal('amount', 12, 2);
                $table->decimal('allocated_amount', 12, 2)->default(0.00);
                $table->decimal('refunded_amount', 12, 2)->default(0.00);
                $table->char('currency_code', 3)->default('USD');
                $table->string('status', 30)->default('pending');
                $table->string('verification_source', 30)->default('none');
                $table->string('external_bank_reference', 120)->nullable();
                $table->text('under_review_reason')->nullable();
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['branch_id', 'status']);
                $table->index(['student_financial_account_id', 'status'], 'ptx_account_status_idx');
                $table->index(['gateway_code', 'provider_reference'], 'ptx_gateway_provider_ref_idx');
                $table->index(['status', 'created_at']);
            });
        }

        if (! Schema::hasTable('payment_attempts')) {
            Schema::create('payment_attempts', function (Blueprint $table): void {
                $table->id();
                $table->string('attempt_reference', 80)->unique();
                $table->foreignId('payment_transaction_id')->constrained('payment_transactions')->cascadeOnDelete();
                $table->unsignedInteger('attempt_number')->default(1);
                $table->string('gateway_code', 60);
                $table->string('provider_reference', 120)->nullable();
                $table->string('idempotency_key', 120)->unique();
                $table->string('checkout_url', 500)->nullable();
                $table->string('status', 30)->default('initiated');
                $table->string('failure_reason')->nullable();
                $table->json('safe_metadata')->nullable();
                $table->timestamp('initiated_at')->useCurrent();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['payment_transaction_id', 'attempt_number'], 'pat_tx_num_idx');
                $table->index(['gateway_code', 'provider_reference'], 'pat_gateway_ref_idx');
            });
        }

        if (! Schema::hasTable('payment_events')) {
            Schema::create('payment_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('payment_transaction_id')->constrained('payment_transactions')->cascadeOnDelete();
                $table->string('event_type', 60);
                $table->string('from_status', 30)->nullable();
                $table->string('to_status', 30)->nullable();
                $table->string('source', 40)->default('system');
                $table->string('external_event_id', 120)->nullable();
                $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('reason')->nullable();
                $table->json('payload_snapshot')->nullable();
                $table->timestamp('occurred_at')->useCurrent();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['payment_transaction_id', 'occurred_at'], 'pe_tx_occurred_idx');
                $table->index(['source', 'external_event_id'], 'pe_source_ext_id_idx');
            });
        }

        if (! Schema::hasTable('payment_allocations')) {
            Schema::create('payment_allocations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('payment_transaction_id')->constrained('payment_transactions')->restrictOnDelete();
                $table->foreignId('charge_id')->constrained('charges')->restrictOnDelete();
                $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
                $table->foreignId('installment_id')->nullable()->constrained('installments')->nullOnDelete();
                $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
                $table->string('entry_type', 20)->default('allocation');
                $table->foreignId('reverses_allocation_id')->nullable()->constrained('payment_allocations')->nullOnDelete();
                $table->decimal('amount', 12, 2);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['payment_transaction_id', 'entry_type'], 'pa_tx_type_idx');
                $table->index(['charge_id', 'entry_type'], 'pa_charge_type_idx');
                $table->index('student_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('payment_attempts');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('cash_drawer_sessions');
        Schema::dropIfExists('payment_methods');
    }
};
