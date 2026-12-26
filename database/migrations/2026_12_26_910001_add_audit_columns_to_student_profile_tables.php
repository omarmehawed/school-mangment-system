<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('student_documents') && ! Schema::hasColumn('student_documents', 'updated_by')) {
            Schema::table('student_documents', static function (Blueprint $table): void {
                $table->foreignId('updated_by')->nullable()->after('uploaded_by')->constrained('users')->nullOnDelete();
            });
        }

        foreach (['guardians', 'student_guardians'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, static function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'created_by')) {
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn($tableName, 'updated_by')) {
                    $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('student_documents') && Schema::hasColumn('student_documents', 'updated_by')) {
            Schema::table('student_documents', static function (Blueprint $table): void {
                $table->dropConstrainedForeignId('updated_by');
            });
        }

        foreach (['guardians', 'student_guardians'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, static function (Blueprint $table) use ($tableName): void {
                if (Schema::hasColumn($tableName, 'updated_by')) {
                    $table->dropConstrainedForeignId('updated_by');
                }
                if (Schema::hasColumn($tableName, 'created_by')) {
                    $table->dropConstrainedForeignId('created_by');
                }
            });
        }
    }
};
