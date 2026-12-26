<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('staff_salary_profiles')) {
            Schema::create('staff_salary_profiles', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('staff_profile_id')->unique()->constrained('staff_profiles')->cascadeOnDelete();
                $table->decimal('base_salary', 12, 2)->default(0);
                $table->decimal('housing_allowance', 12, 2)->default(0);
                $table->decimal('transport_allowance', 12, 2)->default(0);
                $table->decimal('other_allowances', 12, 2)->default(0);
                $table->decimal('social_insurance_deduction', 12, 2)->default(0);
                $table->decimal('tax_deduction', 12, 2)->default(0);
                $table->string('default_payment_method', 30)->default('cash'); // cash, bank_transfer, cheque
                $table->string('bank_name')->nullable();
                $table->string('bank_account_number')->nullable();
                $table->date('effective_from')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('payroll_runs')) {
            Schema::create('payroll_runs', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('month');
                $table->string('title');
                $table->string('status', 20)->default('draft'); // draft, approved, paid
                $table->decimal('total_gross', 12, 2)->default(0);
                $table->decimal('total_allowances', 12, 2)->default(0);
                $table->decimal('total_deductions', 12, 2)->default(0);
                $table->decimal('total_net', 12, 2)->default(0);
                $table->string('currency_code', 3)->default('EGP');
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('paid_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['branch_id', 'year', 'month']);
            });
        }

        if (! Schema::hasTable('payroll_items')) {
            Schema::create('payroll_items', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
                $table->foreignId('staff_profile_id')->constrained('staff_profiles')->cascadeOnDelete();
                $table->string('role_type', 20)->default('staff'); // teacher, admin, staff
                $table->decimal('base_salary', 12, 2)->default(0);
                $table->decimal('allowances_total', 12, 2)->default(0);
                $table->decimal('bonuses', 12, 2)->default(0);
                $table->decimal('deductions_total', 12, 2)->default(0);
                $table->decimal('absence_deduction', 12, 2)->default(0);
                $table->decimal('net_salary', 12, 2)->default(0);
                $table->string('payment_status', 20)->default('pending'); // pending, paid
                $table->string('payment_method', 30)->default('cash');
                $table->timestamp('paid_at')->nullable();
                $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('payment_reference', 120)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['payroll_run_id', 'staff_profile_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('staff_salary_profiles');
    }
};
