<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exam_papers')) {
            Schema::create('exam_papers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
                $table->string('title')->nullable();
                $table->text('instructions')->nullable();
                $table->unsignedSmallInteger('current_version_number')->default(1);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('exam_id', 'exam_papers_exam_idx');
            });
        }

        if (! Schema::hasTable('exam_paper_versions')) {
            Schema::create('exam_paper_versions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_paper_id')->nullable()->constrained('exam_papers')->cascadeOnDelete();
                $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
                $table->unsignedSmallInteger('version_number')->default(1);
                $table->string('status', 20)->default('draft'); // draft | approved | archived
                $table->json('sections_layout')->nullable();
                $table->boolean('normalize_to_max_score')->default(true);
                $table->decimal('total_points', 8, 2)->default(0.00);
                $table->longText('frozen_snapshot')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();

                $table->unique(['exam_id', 'version_number'], 'exam_paper_versions_exam_ver_uq');
                $table->index(['exam_id', 'status'], 'exam_paper_versions_exam_status_idx');
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
