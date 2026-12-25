<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('examination_settings')) {
            Schema::table('examination_settings', function (Blueprint $table): void {
                if (! Schema::hasColumn('examination_settings', 'autosave_grace_seconds')) {
                    $table->unsignedSmallInteger('autosave_grace_seconds')
                        ->default(15)
                        ->after('auto_normalize_paper_points');
                }

                if (! Schema::hasColumn('examination_settings', 'focus_loss_logging_enabled')) {
                    $table->boolean('focus_loss_logging_enabled')
                        ->default(false)
                        ->after('autosave_grace_seconds');
                }
            });
        }

        if (Schema::hasTable('exam_scores') && ! Schema::hasColumn('exam_scores', 'exam_attempt_id')) {
            Schema::table('exam_scores', function (Blueprint $table): void {
                $table->foreignId('exam_attempt_id')
                    ->nullable()
                    ->after('student_id')
                    ->constrained('exam_attempts')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
