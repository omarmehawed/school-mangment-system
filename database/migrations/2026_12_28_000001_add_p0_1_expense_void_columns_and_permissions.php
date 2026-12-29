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
        if (Schema::hasTable('school_expenses') && ! Schema::hasColumn('school_expenses', 'voided_at')) {
            Schema::table('school_expenses', static function (Blueprint $table): void {
                $table->timestamp('voided_at')->nullable()->after('deleted_at');
                $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
                $table->string('void_reason', 500)->nullable()->after('voided_by');
                $table->index(['branch_id', 'voided_at'], 'school_expenses_branch_voided_idx');
            });
        }

        if (Schema::hasTable('school_expense_payments') && ! Schema::hasColumn('school_expense_payments', 'voided_at')) {
            Schema::table('school_expense_payments', static function (Blueprint $table): void {
                $table->timestamp('voided_at')->nullable()->after('deleted_at');
                $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
                $table->string('void_reason', 500)->nullable()->after('voided_by');
                $table->index(['branch_id', 'period_year', 'voided_at'], 'school_exp_pay_branch_yr_void_idx');
            });
        }

        // Seed new P0-1 permissions on existing installations (idempotent).
        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('role_has_permissions')) {
            $now = now();
            $newPermissions = [
                [
                    'name' => 'finance.expenses.void',
                    'guard_name' => 'web',
                    'module' => 'finance',
                    'display_name_en' => 'Void Paid School Operating Expenses',
                    'display_name_ar' => 'إلغاء مدفوعات المصروفات التشغيلية',
                ],
                [
                    'name' => 'finance.payments.reconcile',
                    'guard_name' => 'web',
                    'module' => 'finance',
                    'display_name_en' => 'Reconcile Payment Transactions',
                    'display_name_ar' => 'تسوية المعاملات المالية',
                ],
                [
                    'name' => 'announcements.publish',
                    'guard_name' => 'web',
                    'module' => 'school_administration',
                    'display_name_en' => 'Publish School Announcements',
                    'display_name_ar' => 'نشر الإعلانات المدرسية',
                ],
            ];

            $permIds = [];
            foreach ($newPermissions as $perm) {
                $existing = DB::table('permissions')
                    ->where('name', $perm['name'])
                    ->where('guard_name', $perm['guard_name'])
                    ->value('id');

                if ($existing !== null) {
                    $permIds[$perm['name']] = (int) $existing;
                } else {
                    $payload = [
                        'name' => $perm['name'],
                        'guard_name' => $perm['guard_name'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    if (Schema::hasColumn('permissions', 'module')) {
                        $payload['module'] = $perm['module'];
                    }
                    if (Schema::hasColumn('permissions', 'display_name_en')) {
                        $payload['display_name_en'] = $perm['display_name_en'];
                    }
                    if (Schema::hasColumn('permissions', 'display_name_ar')) {
                        $payload['display_name_ar'] = $perm['display_name_ar'];
                    }
                    $permIds[$perm['name']] = (int) DB::table('permissions')->insertGetId($payload);
                }
            }

            $roleMap = [
                'School Administrator' => ['finance.expenses.void', 'finance.payments.reconcile', 'announcements.publish'],
                'Finance Manager' => ['finance.expenses.void', 'finance.payments.reconcile'],
                'Accountant' => ['finance.payments.reconcile'],
                'Principal' => ['announcements.publish'],
                'Vice Principal' => ['announcements.publish'],
                'Branch Manager' => ['announcements.publish'],
            ];

            foreach ($roleMap as $roleName => $perms) {
                $roleId = DB::table('roles')
                    ->where('name', $roleName)
                    ->where('guard_name', 'web')
                    ->value('id');

                if ($roleId === null) {
                    continue;
                }

                foreach ($perms as $permName) {
                    $pid = $permIds[$permName] ?? null;
                    if ($pid === null) {
                        continue;
                    }
                    DB::table('role_has_permissions')->insertOrIgnore([
                        'permission_id' => $pid,
                        'role_id' => (int) $roleId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('school_expense_payments') && Schema::hasColumn('school_expense_payments', 'voided_at')) {
            Schema::table('school_expense_payments', static function (Blueprint $table): void {
                $table->dropIndex('school_exp_pay_branch_yr_void_idx');
                $table->dropConstrainedForeignId('voided_by');
                $table->dropColumn(['voided_at', 'void_reason']);
            });
        }

        if (Schema::hasTable('school_expenses') && Schema::hasColumn('school_expenses', 'voided_at')) {
            Schema::table('school_expenses', static function (Blueprint $table): void {
                $table->dropIndex('school_expenses_branch_voided_idx');
                $table->dropConstrainedForeignId('voided_by');
                $table->dropColumn(['voided_at', 'void_reason']);
            });
        }
    }
};
