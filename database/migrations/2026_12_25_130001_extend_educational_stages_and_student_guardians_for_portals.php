<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('educational_stages')) {
            Schema::table('educational_stages', function (Blueprint $table): void {
                if (! Schema::hasColumn('educational_stages', 'student_portal_enabled')) {
                    $table->boolean('student_portal_enabled')->default(true)->after('status');
                }
            });
        }

        if (Schema::hasTable('student_guardians')) {
            Schema::table('student_guardians', function (Blueprint $table): void {
                if (! Schema::hasColumn('student_guardians', 'portal_access_blocked')) {
                    $table->boolean('portal_access_blocked')->default(false)->after('notes');
                }
                if (! Schema::hasColumn('student_guardians', 'portal_blocked_by')) {
                    $table->foreignId('portal_blocked_by')
                        ->nullable()
                        ->after('portal_access_blocked')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('student_guardians', 'portal_blocked_at')) {
                    $table->timestamp('portal_blocked_at')->nullable()->after('portal_blocked_by');
                }
                if (! Schema::hasColumn('student_guardians', 'portal_block_reason')) {
                    $table->text('portal_block_reason')->nullable()->after('portal_blocked_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('student_guardians')) {
            Schema::table('student_guardians', function (Blueprint $table): void {
                if (Schema::hasColumn('student_guardians', 'portal_block_reason')) {
                    $table->dropColumn('portal_block_reason');
                }
                if (Schema::hasColumn('student_guardians', 'portal_blocked_at')) {
                    $table->dropColumn('portal_blocked_at');
                }
                if (Schema::hasColumn('student_guardians', 'portal_blocked_by')) {
                    $table->dropConstrainedForeignId('portal_blocked_by');
                }
                if (Schema::hasColumn('student_guardians', 'portal_access_blocked')) {
                    $table->dropColumn('portal_access_blocked');
                }
            });
        }

        if (Schema::hasTable('educational_stages')) {
            Schema::table('educational_stages', function (Blueprint $table): void {
                if (Schema::hasColumn('educational_stages', 'student_portal_enabled')) {
                    $table->dropColumn('student_portal_enabled');
                }
            });
        }
    }
};
