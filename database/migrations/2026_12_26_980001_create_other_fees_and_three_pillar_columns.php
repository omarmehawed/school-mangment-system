<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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
                $table->string('status', 20)->default('active');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['academic_year_id', 'obligation_type', 'status'], 'other_fees_year_type_status_idx');
            });
        }

        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', static function (Blueprint $table): void {
                if (! Schema::hasColumn('invoices', 'fee_pillar')) {
                    $table->string('fee_pillar', 30)->default('tuition')->after('billing_scope');
                }
                if (! Schema::hasColumn('invoices', 'school_other_fee_id')) {
                    $table->foreignId('school_other_fee_id')->nullable()->after('fee_pillar')->constrained('school_other_fees')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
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

        Schema::dropIfExists('school_other_fees');
    }
};
