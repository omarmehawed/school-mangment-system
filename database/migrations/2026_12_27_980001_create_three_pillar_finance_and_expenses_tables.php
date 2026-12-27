<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pillar 3: Dynamic Other Fees (Mandatory vs Optional with Expiry Date)
        if (! Schema::hasTable('school_other_fees')) {
            Schema::create('school_other_fees', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->foreignId('billable_item_id')->nullable()->constrained('billable_items')->nullOnDelete();
                $table->string('name_en');
                $table->string('name_ar');
                $table->decimal('amount', 12, 2);
                $table->string('currency_code', 3)->default('EGP');
                $table->string('obligation_type', 20)->default('mandatory'); // mandatory | optional
                $table->timestamp('expires_at')->nullable();
                $table->string('target_scope', 30)->default('all_grades'); // all_grades | specific_grades | specific_students
                $table->json('target_ids')->nullable();
                $table->foreignId('payment_gateway_id')->nullable()->constrained('payment_gateways')->nullOnDelete();
                $table->string('allowed_online_methods', 20)->default('both'); // card_only | wallet_only | both
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['academic_year_id', 'obligation_type', 'expires_at'], 'other_fees_year_obl_exp_idx');
            });
        }

        // School Operating Expenses (One-Time, Monthly, Annual)
        if (! Schema::hasTable('school_expenses')) {
            Schema::create('school_expenses', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->string('title');
                $table->string('category', 100);
                $table->string('frequency', 20)->default('one_time'); // one_time | monthly | annual
                $table->decimal('default_amount', 12, 2)->default(0);
                $table->unsignedTinyInteger('due_day_of_month')->nullable();
                $table->unsignedTinyInteger('due_month')->nullable();
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['branch_id', 'frequency', 'is_active'], 'expenses_branch_freq_active_idx');
            });
        }

        if (! Schema::hasTable('school_expense_payments')) {
            Schema::create('school_expense_payments', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_expense_id')->constrained('school_expenses')->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->unsignedSmallInteger('period_year');
                $table->unsignedTinyInteger('period_month')->nullable();
                $table->decimal('amount_paid', 12, 2);
                $table->string('payment_method', 30)->default('cash'); // cash | bank_transfer | card | cheque
                $table->timestamp('paid_at');
                $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reference_number', 120)->nullable();
                $table->string('receipt_path')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['branch_id', 'period_year', 'period_month'], 'exp_pay_branch_period_idx');
                $table->index(['branch_id', 'paid_at'], 'exp_pay_branch_paid_at_idx');
            });
        }

        // Additive columns on invoices for 3-pillar classification & actor attribution
        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', static function (Blueprint $table): void {
                if (! Schema::hasColumn('invoices', 'fee_pillar')) {
                    $table->string('fee_pillar', 30)->default('tuition')->after('billing_scope'); // tuition | other_mandatory | other_optional
                }
                if (! Schema::hasColumn('invoices', 'school_other_fee_id')) {
                    $table->foreignId('school_other_fee_id')->nullable()->after('fee_pillar')->constrained('school_other_fees')->nullOnDelete();
                }
            });
        }

        // Additive columns on installment_plans for gateway & online method policy
        if (Schema::hasTable('installment_plans')) {
            Schema::table('installment_plans', static function (Blueprint $table): void {
                if (! Schema::hasColumn('installment_plans', 'payment_gateway_id')) {
                    $table->foreignId('payment_gateway_id')->nullable()->after('status')->constrained('payment_gateways')->nullOnDelete();
                }
                if (! Schema::hasColumn('installment_plans', 'allowed_online_methods')) {
                    $table->string('allowed_online_methods', 20)->default('both')->after('payment_gateway_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('installment_plans')) {
            Schema::table('installment_plans', static function (Blueprint $table): void {
                if (Schema::hasColumn('installment_plans', 'allowed_online_methods')) {
                    $table->dropColumn('allowed_online_methods');
                }
                if (Schema::hasColumn('installment_plans', 'payment_gateway_id')) {
                    $table->dropConstrainedForeignId('payment_gateway_id');
                }
            });
        }

        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', static function (Blueprint $table): void {
                if (Schema::hasColumn('invoices', 'school_other_fee_id')) {
                    $table->dropConstrainedForeignId('school_other_fee_id');
                }
                if (Schema::hasColumn('invoices', 'fee_pillar')) {
                    $table->dropColumn('fee_pillar');
                }
            });
        }

        Schema::dropIfExists('school_expense_payments');
        Schema::dropIfExists('school_expenses');
        Schema::dropIfExists('school_other_fees');
    }
};
