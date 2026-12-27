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
        $this->addIndexIfMissing('system_audit_logs', ['branch_id', 'created_at', 'id'], 'sal_branch_created_id_idx');
        $this->addIndexIfMissing('system_audit_logs', ['action', 'created_at', 'id'], 'sal_action_created_id_idx');
        $this->addIndexIfMissing('system_audit_logs', ['actor_id', 'created_at', 'id'], 'sal_actor_created_id_idx');
        $this->addIndexIfMissing('system_audit_logs', ['auditable_type', 'auditable_id'], 'sal_auditable_pair_idx');

        $this->addIndexIfMissing('payment_attempts', ['status', 'created_at', 'id'], 'pa_status_created_id_idx');
        $this->addIndexIfMissing('payment_attempts', ['payment_gateway_id', 'created_at', 'id'], 'pa_gateway_created_id_idx');

        $this->addIndexIfMissing('school_expenses', ['branch_id', 'frequency', 'is_active'], 'se_branch_freq_active_idx');
        $this->addIndexIfMissing('school_expense_payments', ['branch_id', 'period_year', 'period_month'], 'sep_branch_period_idx');
        $this->addIndexIfMissing('school_expense_payments', ['school_expense_id', 'period_year', 'period_month'], 'sep_expense_period_idx');

        $this->addIndexIfMissing('school_other_fees', ['branch_id', 'academic_year_id', 'obligation_type', 'expires_at'], 'sof_branch_year_type_exp_idx');

        $this->addIndexIfMissing('consent_forms', ['branch_id', 'academic_year_id', 'status'], 'cf_branch_year_status_idx');
        $this->addIndexIfMissing('consent_form_responses', ['consent_form_id', 'decision'], 'cfr_form_decision_idx');
        $this->addIndexIfMissing('consent_form_responses', ['student_id', 'decision'], 'cfr_student_decision_idx');

        $this->addIndexIfMissing('students', ['deleted_at', 'id'], 'students_deleted_id_idx');
        $this->addIndexIfMissing('users', ['deleted_at', 'id'], 'users_deleted_id_idx');
    }

    public function down(): void
    {
        $drops = [
            'system_audit_logs' => ['sal_branch_created_id_idx', 'sal_action_created_id_idx', 'sal_actor_created_id_idx', 'sal_auditable_pair_idx'],
            'payment_attempts' => ['pa_status_created_id_idx', 'pa_gateway_created_id_idx'],
            'school_expenses' => ['se_branch_freq_active_idx'],
            'school_expense_payments' => ['sep_branch_period_idx', 'sep_expense_period_idx'],
            'school_other_fees' => ['sof_branch_year_type_exp_idx'],
            'consent_forms' => ['cf_branch_year_status_idx'],
            'consent_form_responses' => ['cfr_form_decision_idx', 'cfr_student_decision_idx'],
            'students' => ['students_deleted_id_idx'],
            'users' => ['users_deleted_id_idx'],
        ];

        foreach ($drops as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($indexes as $indexName) {
                if ($this->indexExists($table, $indexName)) {
                    Schema::table($table, static fn (Blueprint $t) => $t->dropIndex($indexName));
                }
            }
        }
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
        if ($this->indexExists($table, $indexName)) {
            return;
        }

        Schema::table($table, static fn (Blueprint $t) => $t->index($columns, $indexName));
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            $rows = DB::select("PRAGMA index_list('{$table}')");
            foreach ($rows as $row) {
                if (($row->name ?? null) === $indexName) {
                    return true;
                }
            }

            return false;
        }

        if ($driver === 'mysql') {
            $rows = DB::select('SHOW INDEX FROM `'.$table.'` WHERE Key_name = ?', [$indexName]);

            return count($rows) > 0;
        }

        return false;
    }
};
