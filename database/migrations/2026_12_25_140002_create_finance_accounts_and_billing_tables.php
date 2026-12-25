<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('student_financial_accounts')) {
            Schema::create('student_financial_accounts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')->unique()->constrained('students')->restrictOnDelete();
                $table->foreignId('primary_payer_guardian_id')->nullable()->constrained('guardians')->nullOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->string('account_number', 60)->unique();
                $table->char('currency_code', 3)->default('USD');
                $table->decimal('balance', 12, 2)->default(0.00);
                $table->decimal('total_charged', 12, 2)->default(0.00);
                $table->decimal('total_discounted', 12, 2)->default(0.00);
                $table->decimal('total_paid', 12, 2)->default(0.00);
                $table->decimal('total_refunded', 12, 2)->default(0.00);
                $table->decimal('unallocated_credit', 12, 2)->default(0.00);
                $table->string('status', 30)->default('active');
                $table->boolean('portal_access_blocked')->default(false);
                $table->timestamps();

                $table->index(['branch_id', 'status']);
                $table->index('primary_payer_guardian_id');
            });
        }

        if (! Schema::hasTable('charges')) {
            Schema::create('charges', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_financial_account_id')->nullable()->constrained('student_financial_accounts')->restrictOnDelete();
                $table->foreignId('student_id')->nullable()->constrained('students')->restrictOnDelete();
                $table->foreignId('guardian_id')->nullable()->constrained('guardians')->nullOnDelete();
                $table->foreignId('student_enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->foreignId('billable_item_id')->constrained('billable_items')->restrictOnDelete();
                $table->foreignId('price_list_item_id')->nullable()->constrained('price_list_items')->nullOnDelete();
                $table->string('charge_number', 60)->unique();
                $table->string('source_type', 80);
                $table->string('source_id', 100);
                $table->string('description_en_snapshot');
                $table->string('description_ar_snapshot');
                $table->json('price_snapshot')->nullable();
                $table->unsignedInteger('quantity')->default(1);
                $table->decimal('unit_amount', 12, 2);
                $table->decimal('original_amount', 12, 2);
                $table->decimal('discount_amount', 12, 2)->default(0.00);
                $table->decimal('tax_amount', 12, 2)->default(0.00);
                $table->decimal('final_amount', 12, 2);
                $table->decimal('paid_amount', 12, 2)->default(0.00);
                $table->decimal('remaining_amount', 12, 2);
                $table->char('currency_code', 3)->default('USD');
                $table->date('due_date')->nullable();
                $table->string('status', 30)->default('open');
                $table->json('tax_metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamps();

                $table->unique(['source_type', 'source_id'], 'charges_source_idempotency_uk');
                $table->index(['student_id', 'status']);
                $table->index(['student_financial_account_id', 'status'], 'charges_account_status_idx');
                $table->index(['branch_id', 'academic_year_id', 'status'], 'charges_branch_year_status_idx');
            });
        }

        if (! Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $table): void {
                $table->id();
                $table->string('invoice_number', 60)->unique();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->foreignId('student_financial_account_id')->nullable()->constrained('student_financial_accounts')->restrictOnDelete();
                $table->foreignId('student_id')->nullable()->constrained('students')->restrictOnDelete();
                $table->foreignId('guardian_id')->nullable()->constrained('guardians')->nullOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
                $table->string('billing_scope', 20)->default('student');
                $table->date('issue_date');
                $table->date('due_date')->nullable();
                $table->decimal('subtotal', 12, 2)->default(0.00);
                $table->decimal('discount_total', 12, 2)->default(0.00);
                $table->decimal('tax_total', 12, 2)->default(0.00);
                $table->decimal('total_amount', 12, 2)->default(0.00);
                $table->decimal('paid_amount', 12, 2)->default(0.00);
                $table->decimal('outstanding_amount', 12, 2)->default(0.00);
                $table->char('currency_code', 3)->default('USD');
                $table->string('status', 30)->default('draft');
                $table->json('snapshot')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('issued_at')->nullable();
                $table->timestamps();

                $table->index(['branch_id', 'academic_year_id', 'status'], 'invoices_branch_year_status_idx');
                $table->index(['student_id', 'status']);
                $table->index('guardian_id');
            });
        }

        if (! Schema::hasTable('invoice_items')) {
            Schema::create('invoice_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->foreignId('charge_id')->nullable()->constrained('charges')->nullOnDelete();
                $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
                $table->string('description');
                $table->string('description_ar')->nullable();
                $table->unsignedInteger('quantity')->default(1);
                $table->decimal('unit_price', 12, 2);
                $table->decimal('discount_amount', 12, 2)->default(0.00);
                $table->decimal('tax_amount', 12, 2)->default(0.00);
                $table->decimal('line_total', 12, 2);
                $table->json('snapshot')->nullable();
                $table->json('tax_metadata')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index('invoice_id');
                $table->index('charge_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('charges');
        Schema::dropIfExists('student_financial_accounts');
    }
};
