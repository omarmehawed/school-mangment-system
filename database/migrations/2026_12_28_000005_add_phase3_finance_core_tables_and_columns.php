<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        // F-7: Concurrency-safe document_sequences table seeded from current table maximums.
        if (! Schema::hasTable('document_sequences')) {
            Schema::create('document_sequences', static function (Blueprint $table): void {
                $table->string('sequence_key', 40)->primary();
                $table->unsignedBigInteger('next_value')->default(1);
                $table->timestamp('updated_at')->nullable();
            });

            $seeds = [
                'ACC' => 'student_financial_accounts',
                'CHG' => 'charges',
                'INV' => 'invoices',
                'PLN' => 'installment_plans',
                'PAY' => 'payment_transactions',
                'RFD' => 'refunds',
            ];
            $now = now();
            foreach ($seeds as $key => $tbl) {
                $max = Schema::hasTable($tbl) ? (int) DB::table($tbl)->max('id') : 0;
                DB::table('document_sequences')->insertOrIgnore([
                    'sequence_key' => $key,
                    'next_value' => $max + 1,
                    'updated_at' => $now,
                ]);
            }
        }

        // F-2: installment_charges pivot for multi-charge installment plans.
        if (! Schema::hasTable('installment_charges')) {
            Schema::create('installment_charges', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('installment_id')->constrained('installments')->cascadeOnDelete();
                $table->foreignId('charge_id')->constrained('charges')->restrictOnDelete();
                $table->decimal('amount', 12, 2);
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['installment_id', 'charge_id'], 'installment_charges_uk');
            });
        }

        // F-2: Enforce at most one active installment plan per invoice.
        if (Schema::hasTable('installment_plans')) {
            if ($driver === 'mysql' || $driver === 'mariadb') {
                if (! Schema::hasColumn('installment_plans', 'active_invoice_plan_guard')) {
                    DB::statement(
                        "ALTER TABLE `installment_plans` ADD COLUMN `active_invoice_plan_guard` BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN `status` = 'active' AND `invoice_id` IS NOT NULL THEN `invoice_id` ELSE NULL END) VIRTUAL"
                    );
                }
                Schema::table('installment_plans', static function (Blueprint $table): void {
                    $table->unique('active_invoice_plan_guard', 'installment_plans_one_active_per_invoice_uk');
                });
            } elseif ($driver === 'sqlite') {
                DB::statement(
                    "CREATE UNIQUE INDEX IF NOT EXISTS installment_plans_one_active_per_invoice_uk ON installment_plans (invoice_id) WHERE status = 'active' AND invoice_id IS NOT NULL"
                );
            }
        }

        // F-2 Backfill: Link legacy installments with null charge_id on single-charge invoices automatically.
        if (Schema::hasTable('installments') && Schema::hasTable('installment_plans') && Schema::hasTable('invoice_items')) {
            $nullInstallments = DB::table('installments')
                ->join('installment_plans', 'installment_plans.id', '=', 'installments.installment_plan_id')
                ->whereNull('installments.charge_id')
                ->whereNotNull('installment_plans.invoice_id')
                ->select('installments.id as installment_id', 'installments.amount_due', 'installment_plans.invoice_id')
                ->get();

            foreach ($nullInstallments as $row) {
                $chargeIds = DB::table('invoice_items')
                    ->where('invoice_id', $row->invoice_id)
                    ->whereNotNull('charge_id')
                    ->pluck('charge_id')
                    ->unique()
                    ->values();

                if ($chargeIds->count() === 1) {
                    $chargeId = (int) $chargeIds->first();
                    DB::table('installments')
                        ->where('id', $row->installment_id)
                        ->update(['charge_id' => $chargeId]);
                    DB::table('installment_charges')->insertOrIgnore([
                        'installment_id' => $row->installment_id,
                        'charge_id' => $chargeId,
                        'amount' => $row->amount_due,
                        'created_at' => now(),
                    ]);
                }
            }
        }

        // F-3: Separate waived_amount from discount_amount and paid_amount on charges.
        if (Schema::hasTable('charges') && ! Schema::hasColumn('charges', 'waived_amount')) {
            Schema::table('charges', static function (Blueprint $table): void {
                $table->decimal('waived_amount', 12, 2)->default(0)->after('discount_amount');
            });
        }

        // F-10: Manual refund recording columns on refunds.
        if (Schema::hasTable('refunds')) {
            Schema::table('refunds', static function (Blueprint $table): void {
                if (! Schema::hasColumn('refunds', 'reason_code')) {
                    $table->string('reason_code', 60)->nullable()->after('reason');
                }
                if (! Schema::hasColumn('refunds', 'refund_date')) {
                    $table->date('refund_date')->nullable()->after('reason_code');
                }
                if (! Schema::hasColumn('refunds', 'external_reference')) {
                    $table->string('external_reference', 160)->nullable()->after('gateway_refund_reference');
                }
                if (! Schema::hasColumn('refunds', 'evidence_file_id')) {
                    $table->foreignId('evidence_file_id')->nullable()->after('external_reference')->constrained('stored_files')->nullOnDelete();
                }
                if (! Schema::hasColumn('refunds', 'confirmed_by')) {
                    $table->foreignId('confirmed_by')->nullable()->after('approved_by')->constrained('users')->nullOnDelete();
                }
            });
        }

        // F-11: Append-only payment_attempt_status_changes audit table.
        if (! Schema::hasTable('payment_attempt_status_changes')) {
            Schema::create('payment_attempt_status_changes', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('payment_attempt_id')->constrained('payment_attempts')->cascadeOnDelete();
                $table->string('from_status', 40)->nullable();
                $table->string('to_status', 40);
                $table->text('reason')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('occurred_at')->useCurrent();

                $table->index(['payment_attempt_id', 'occurred_at'], 'pay_att_status_chg_idx');
            });
        }

        // F-12: Immutable payment_reconciliations table.
        if (! Schema::hasTable('payment_reconciliations')) {
            Schema::create('payment_reconciliations', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('payment_attempt_id')->nullable()->constrained('payment_attempts')->nullOnDelete();
                $table->foreignId('payment_transaction_id')->nullable()->constrained('payment_transactions')->nullOnDelete();
                $table->string('method', 40); // gateway_api, settlement_file, manual_evidence
                $table->string('result', 40); // confirmed_paid, confirmed_failed, inconclusive
                $table->string('provider_reference', 160)->nullable();
                $table->foreignId('evidence_file_id')->nullable()->constrained('stored_files')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->string('status', 30)->default('approved'); // pending_approval, approved, rejected
                $table->foreignId('handled_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();

                $table->index(['payment_attempt_id', 'status'], 'pay_recon_attempt_status_idx');
                $table->index(['payment_transaction_id', 'status'], 'pay_recon_tx_status_idx');
            });
        }

        // F-6: Drop hardcoded 'USD' column defaults on MySQL (new records set currency explicitly via FinanceCurrency).
        if ($driver === 'mysql' || $driver === 'mariadb') {
            foreach (['student_financial_accounts', 'charges', 'invoices', 'payment_transactions', 'refunds'] as $tbl) {
                if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'currency_code')) {
                    DB::statement("ALTER TABLE `{$tbl}` ALTER COLUMN `currency_code` DROP DEFAULT");
                }
            }
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        Schema::dropIfExists('payment_reconciliations');
        Schema::dropIfExists('payment_attempt_status_changes');

        if (Schema::hasTable('refunds')) {
            Schema::table('refunds', static function (Blueprint $table): void {
                if (Schema::hasColumn('refunds', 'confirmed_by')) {
                    $table->dropConstrainedForeignId('confirmed_by');
                }
                if (Schema::hasColumn('refunds', 'evidence_file_id')) {
                    $table->dropConstrainedForeignId('evidence_file_id');
                }
                $cols = array_values(array_filter(
                    ['reason_code', 'refund_date', 'external_reference'],
                    static fn (string $c): bool => Schema::hasColumn('refunds', $c)
                ));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('charges') && Schema::hasColumn('charges', 'waived_amount')) {
            Schema::table('charges', static function (Blueprint $table): void {
                $table->dropColumn('waived_amount');
            });
        }

        if (Schema::hasTable('installment_plans')) {
            if ($driver === 'mysql' || $driver === 'mariadb') {
                Schema::table('installment_plans', static function (Blueprint $table): void {
                    $table->dropUnique('installment_plans_one_active_per_invoice_uk');
                });
                if (Schema::hasColumn('installment_plans', 'active_invoice_plan_guard')) {
                    DB::statement('ALTER TABLE `installment_plans` DROP COLUMN `active_invoice_plan_guard`');
                }
            } elseif ($driver === 'sqlite') {
                DB::statement('DROP INDEX IF EXISTS installment_plans_one_active_per_invoice_uk');
            }
        }

        Schema::dropIfExists('installment_charges');
        Schema::dropIfExists('document_sequences');
    }
};
