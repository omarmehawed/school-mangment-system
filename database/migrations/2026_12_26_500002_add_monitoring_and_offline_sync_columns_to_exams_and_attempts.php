<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exams')) {
            Schema::table('exams', function (Blueprint $table): void {
                if (! Schema::hasColumn('exams', 'shuffle_questions')) {
                    $table->boolean('shuffle_questions')->default(true)->after('instructions');
                }
                if (! Schema::hasColumn('exams', 'shuffle_options')) {
                    $table->boolean('shuffle_options')->default(true)->after('shuffle_questions');
                }
                if (! Schema::hasColumn('exams', 'fullscreen_required')) {
                    $table->boolean('fullscreen_required')->default(false)->after('shuffle_options');
                }
                if (! Schema::hasColumn('exams', 'copy_paste_restricted')) {
                    $table->boolean('copy_paste_restricted')->default(false)->after('fullscreen_required');
                }
                if (! Schema::hasColumn('exams', 'warnings_enabled')) {
                    $table->boolean('warnings_enabled')->default(false)->after('copy_paste_restricted');
                }
                if (! Schema::hasColumn('exams', 'max_warnings')) {
                    $table->unsignedTinyInteger('max_warnings')->default(0)->after('warnings_enabled');
                }
                if (! Schema::hasColumn('exams', 'warning_action')) {
                    $table->string('warning_action', 20)->default('flag_only')->after('max_warnings');
                }
            });
        }

        if (Schema::hasTable('exam_attempts')) {
            Schema::table('exam_attempts', function (Blueprint $table): void {
                if (! Schema::hasColumn('exam_attempts', 'pending_sync_at')) {
                    $table->timestamp('pending_sync_at')->nullable()->after('submitted_at');
                }
                if (! Schema::hasColumn('exam_attempts', 'local_finalized_at')) {
                    $table->timestamp('local_finalized_at')->nullable()->after('pending_sync_at');
                }
                if (! Schema::hasColumn('exam_attempts', 'warning_count')) {
                    $table->unsignedTinyInteger('warning_count')->default(0)->after('last_sequence_number');
                }
                if (! Schema::hasColumn('exam_attempts', 'flagged_for_review')) {
                    $table->boolean('flagged_for_review')->default(false)->after('warning_count');
                }
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
