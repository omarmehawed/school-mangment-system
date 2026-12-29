<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('school_gate_devices')) {
            Schema::create('school_gate_devices', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->string('name', 120);
                $table->string('type', 30)->default('qr_scanner'); // turnstile, rfid, qr_scanner, manual_desk
                $table->string('api_token_hash', 64)->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();

                $table->index(['branch_id', 'is_active'], 'gate_devices_branch_active_idx');
            });
        }

        if (! Schema::hasTable('student_gate_movements')) {
            Schema::create('student_gate_movements', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->foreignId('device_id')->nullable()->constrained('school_gate_devices')->nullOnDelete();
                $table->string('direction', 10); // in, out
                $table->timestamp('occurred_at');
                $table->timestamp('received_at')->useCurrent();
                $table->string('source', 20)->default('device'); // device, manual
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reason', 500)->nullable();
                $table->string('idempotency_key', 120)->nullable();
                $table->timestamps();

                $table->unique(['device_id', 'idempotency_key'], 'gate_movements_device_idem_unique');
                $table->index(['student_id', 'occurred_at'], 'gate_movements_student_occurred_idx');
                $table->index(['branch_id', 'occurred_at'], 'gate_movements_branch_occurred_idx');
            });
        }

        // Seed attendance.gate.record and attendance.gate.view permissions
        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('role_has_permissions')) {
            $now = now();
            $perms = ['attendance.gate.view', 'attendance.gate.record'];

            foreach ($perms as $permName) {
                $exists = DB::table('permissions')
                    ->where('name', $permName)
                    ->where('guard_name', 'web')
                    ->exists();

                if (! $exists) {
                    DB::table('permissions')->insert([
                        'name' => $permName,
                        'guard_name' => 'web',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $permIds = DB::table('permissions')
                ->whereIn('name', $perms)
                ->where('guard_name', 'web')
                ->pluck('id', 'name');

            $roleGrants = [
                'School Administrator' => ['attendance.gate.view', 'attendance.gate.record'],
                'Branch Manager' => ['attendance.gate.view', 'attendance.gate.record'],
                'Student Affairs Officer' => ['attendance.gate.view', 'attendance.gate.record'],
                'Receptionist' => ['attendance.gate.view', 'attendance.gate.record'],
            ];

            foreach ($roleGrants as $roleName => $grantedPerms) {
                $roleId = DB::table('roles')->where('name', $roleName)->where('guard_name', 'web')->value('id');
                if ($roleId === null) {
                    continue;
                }
                foreach ($grantedPerms as $pName) {
                    $pid = $permIds[$pName] ?? null;
                    if ($pid !== null) {
                        DB::table('role_has_permissions')->insertOrIgnore([
                            'permission_id' => $pid,
                            'role_id' => $roleId,
                        ]);
                    }
                }
            }

            if (class_exists(PermissionRegistrar::class)) {
                app(PermissionRegistrar::class)->forgetCachedPermissions();
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_gate_movements');
        Schema::dropIfExists('school_gate_devices');
    }
};
