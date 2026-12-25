<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('batch_pdf_jobs')) {
            Schema::create('batch_pdf_jobs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('job_type', 60); // class_cards | report_cards
                $table->string('status', 20)->default('pending'); // pending | processing | completed | failed
                $table->string('title');
                $table->unsignedBigInteger('target_id')->nullable();
                $table->string('locale', 10)->default('en');
                $table->string('disk', 30)->default('local');
                $table->string('disk_path', 500)->nullable();
                $table->string('filename')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status'], 'batch_pdf_jobs_user_status_idx');
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
