<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reconciliation_runs')) {
            Schema::create('reconciliation_runs', function (Blueprint $table): void {
                $table->id();
                $table->string('run_number', 60)->unique();
                $table->string('gateway_code', 60);
                $table->string('trigger_type', 20)->default('scheduled');
                $table->timestamp('window_from')->useCurrent();
                $table->timestamp('window_to')->useCurrent();
                $table->unsignedInteger('checked_count')->default(0);
                $table->unsignedInteger('resolved_count')->default(0);
                $table->unsignedInteger('discrepancy_count')->default(0);
                $table->string('status', 30)->default('running');
                $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('started_at')->useCurrent();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();

                $table->index(['gateway_code', 'status']);
            });
        }

        if (! Schema::hasTable('reconciliation_items')) {
            Schema::create('reconciliation_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('reconciliation_run_id')->constrained('reconciliation_runs')->cascadeOnDelete();
                $table->foreignId('payment_transaction_id')->constrained('payment_transactions')->restrictOnDelete();
                $table->string('local_status', 30);
                $table->string('gateway_status', 30)->nullable();
                $table->decimal('local_amount', 12, 2);
                $table->decimal('gateway_amount', 12, 2)->nullable();
                $table->char('gateway_currency', 3)->nullable();
                $table->string('resolution_action', 40)->default('no_change');
                $table->text('discrepancy_notes')->nullable();
                $table->json('raw_query_response')->nullable();
                $table->timestamp('checked_at')->useCurrent();

                $table->index(['reconciliation_run_id', 'resolution_action'], 'rec_items_run_action_idx');
                $table->index('payment_transaction_id');
            });
        }

        if (! Schema::hasTable('refunds')) {
            Schema::create('refunds', function (Blueprint $table): void {
                $table->id();
                $table->string('refund_number', 60)->unique();
                $table->string('idempotency_key', 120)->nullable()->unique();
                $table->foreignId('payment_transaction_id')->constrained('payment_transactions')->restrictOnDelete();
                $table->foreignId('student_financial_account_id')->nullable()->constrained('student_financial_accounts')->restrictOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->string('refund_type', 20)->default('full');
                $table->string('refund_method', 30)->default('original_gateway');
                $table->char('currency_code', 3)->default('USD');
                $table->decimal('amount', 12, 2);
                $table->text('reason');
                $table->string('status', 30)->default('requested');
                $table->string('gateway_refund_reference', 120)->nullable();
                $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['payment_transaction_id', 'status']);
                $table->index(['branch_id', 'status']);
            });
        }

        if (! Schema::hasTable('financial_adjustments')) {
            Schema::create('financial_adjustments', function (Blueprint $table): void {
                $table->id();
                $table->string('adjustment_number', 60)->unique();
                $table->foreignId('student_financial_account_id')->constrained('student_financial_accounts')->restrictOnDelete();
                $table->foreignId('charge_id')->nullable()->constrained('charges')->nullOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->string('adjustment_type', 30);
                $table->char('currency_code', 3)->default('USD');
                $table->decimal('amount', 12, 2);
                $table->string('direction', 10)->default('credit');
                $table->string('status', 30)->default('pending');
                $table->text('reason');
                $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['student_financial_account_id', 'status'], 'fin_adj_account_status_idx');
                $table->index(['branch_id', 'status']);
            });
        }

        if (! Schema::hasTable('financial_documents')) {
            Schema::create('financial_documents', function (Blueprint $table): void {
                $table->id();
                $table->string('document_number', 60)->unique();
                $table->string('document_type', 30);
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
                $table->foreignId('student_financial_account_id')->nullable()->constrained('student_financial_accounts')->nullOnDelete();
                $table->foreignId('guardian_id')->nullable()->constrained('guardians')->nullOnDelete();
                $table->foreignId('payment_transaction_id')->nullable()->constrained('payment_transactions')->nullOnDelete();
                $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
                $table->foreignId('refund_id')->nullable()->constrained('refunds')->nullOnDelete();
                $table->string('locale', 10)->default('en');
                $table->json('snapshot')->nullable();
                $table->string('pdf_path')->nullable();
                $table->string('sha256_hash', 64)->nullable();
                $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('issued_at')->useCurrent();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['student_id', 'document_type'], 'fin_docs_student_type_idx');
                $table->index(['document_type', 'issued_at'], 'fin_docs_type_issued_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_documents');
        Schema::dropIfExists('financial_adjustments');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('reconciliation_items');
        Schema::dropIfExists('reconciliation_runs');
    }
};
