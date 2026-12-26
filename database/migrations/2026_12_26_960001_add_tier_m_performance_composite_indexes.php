<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndexIfMissing('attendance_records', ['student_id', 'recorded_at'], 'att_rec_student_recorded_at_idx');
        $this->addIndexIfMissing('notifications', ['notifiable_type', 'notifiable_id', 'read_at', 'created_at'], 'notif_notifiable_read_created_idx');
        $this->addIndexIfMissing('payment_attempts', ['payment_gateway_id', 'status', 'created_at'], 'pat_gateway_status_created_idx');
        $this->addIndexIfMissing('payment_attempts', ['status', 'created_at'], 'pat_status_created_idx');
        $this->addIndexIfMissing('payment_events', ['payment_transaction_id', 'created_at'], 'pe_tx_created_idx');
        $this->addIndexIfMissing('charges', ['student_financial_account_id', 'status', 'due_date'], 'charges_acct_status_due_idx');
        $this->addIndexIfMissing('charges', ['branch_id', 'status', 'created_at'], 'charges_branch_status_created_idx');
        $this->addIndexIfMissing('invoices', ['student_financial_account_id', 'status', 'due_date'], 'invoices_acct_status_due_idx');
        $this->addIndexIfMissing('invoices', ['branch_id', 'status', 'created_at'], 'invoices_branch_status_created_idx');
        $this->addIndexIfMissing('authentication_logs', ['user_id', 'created_at'], 'auth_logs_user_created_idx');
    }

    public function down(): void
    {
        $this->dropIndexIfExists('attendance_records', 'att_rec_student_recorded_at_idx');
        $this->dropIndexIfExists('notifications', 'notif_notifiable_read_created_idx');
        $this->dropIndexIfExists('payment_attempts', 'pat_gateway_status_created_idx');
        $this->dropIndexIfExists('payment_attempts', 'pat_status_created_idx');
        $this->dropIndexIfExists('payment_events', 'pe_tx_created_idx');
        $this->dropIndexIfExists('charges', 'charges_acct_status_due_idx');
        $this->dropIndexIfExists('charges', 'charges_branch_status_created_idx');
        $this->dropIndexIfExists('invoices', 'invoices_acct_status_due_idx');
        $this->dropIndexIfExists('invoices', 'invoices_branch_status_created_idx');
        $this->dropIndexIfExists('authentication_logs', 'auth_logs_user_created_idx');
    }

    /**
     * @param  list<string>  $columns
     */
    private function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }
        foreach ($columns as $col) {
            if (! Schema::hasColumn($table, $col)) {
                return;
            }
        }
        $existing = array_map(static fn (array $idx): string => (string) ($idx['name'] ?? ''), Schema::getIndexes($table));
        if (in_array($indexName, $existing, true)) {
            return;
        }
        Schema::table($table, static function (Blueprint $blueprint) use ($columns, $indexName): void {
            $blueprint->index($columns, $indexName);
        });
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }
        $existing = array_map(static fn (array $idx): string => (string) ($idx['name'] ?? ''), Schema::getIndexes($table));
        if (! in_array($indexName, $existing, true)) {
            return;
        }
        Schema::table($table, static function (Blueprint $blueprint) use ($indexName): void {
            $blueprint->dropIndex($indexName);
        });
    }
};
