<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('installment_plans')) {
            Schema::create('installment_plans', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_financial_account_id')->constrained('student_financial_accounts')->restrictOnDelete();
                $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
                $table->string('plan_number', 60)->unique();
                $table->string('name_en');
                $table->string('name_ar');
                $table->string('schedule_type', 30)->default('equal');
                $table->string('allocation_policy', 30)->default('oldest_first');
                $table->unsignedInteger('installment_count');
                $table->unsignedInteger('grace_period_days')->default(0);
                $table->boolean('late_fee_enabled')->default(false);
                $table->decimal('late_fee_amount', 12, 2)->nullable();
                $table->decimal('total_planned_amount', 12, 2);
                $table->string('status', 30)->default('active');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['student_financial_account_id', 'status'], 'inst_plans_account_status_idx');
                $table->index('academic_year_id');
            });
        }

        if (! Schema::hasTable('installments')) {
            Schema::create('installments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('installment_plan_id')->constrained('installment_plans')->cascadeOnDelete();
                $table->foreignId('charge_id')->nullable()->constrained('charges')->nullOnDelete();
                $table->unsignedInteger('sequence_number');
                $table->date('due_date');
                $table->date('grace_until_date')->nullable();
                $table->decimal('amount_due', 12, 2);
                $table->decimal('paid_amount', 12, 2)->default(0.00);
                $table->decimal('remaining_amount', 12, 2);
                $table->string('status', 30)->default('upcoming');
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();

                $table->unique(['installment_plan_id', 'sequence_number'], 'installments_plan_seq_uk');
                $table->index(['status', 'due_date']);
            });
        }

        if (! Schema::hasTable('discounts')) {
            Schema::create('discounts', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 60)->unique();
                $table->string('name_en');
                $table->string('name_ar');
                $table->string('discount_type', 20)->default('percentage');
                $table->string('category', 40)->default('scholarship');
                $table->decimal('value', 12, 2);
                $table->decimal('max_amount', 12, 2)->nullable();
                $table->boolean('is_stackable')->default(false);
                $table->unsignedInteger('stack_priority')->default(100);
                $table->boolean('requires_approval')->default(true);
                $table->unsignedInteger('min_siblings_required')->nullable();
                $table->date('valid_from')->nullable();
                $table->date('valid_to')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['is_active', 'category']);
            });
        }

        if (! Schema::hasTable('charge_discounts')) {
            Schema::create('charge_discounts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('charge_id')->constrained('charges')->cascadeOnDelete();
                $table->foreignId('discount_id')->nullable()->constrained('discounts')->nullOnDelete();
                $table->string('discount_name_en_snapshot');
                $table->string('discount_name_ar_snapshot');
                $table->string('discount_type_snapshot', 20);
                $table->decimal('value_snapshot', 12, 2);
                $table->decimal('calculated_amount', 12, 2);
                $table->string('status', 30)->default('pending');
                $table->text('reason')->nullable();
                $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['charge_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('charge_discounts');
        Schema::dropIfExists('discounts');
        Schema::dropIfExists('installments');
        Schema::dropIfExists('installment_plans');
    }
};
