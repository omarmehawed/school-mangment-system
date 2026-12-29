<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stored_files')) {
            Schema::create('stored_files', static function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('disk', 32);
                $table->string('path', 500);
                $table->string('category', 60);
                $table->string('original_name', 255);
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->string('sha256', 64)->nullable();
                $table->string('owner_type', 160)->nullable();
                $table->unsignedBigInteger('owner_id')->nullable();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['owner_type', 'owner_id'], 'stored_files_owner_idx');
                $table->index(['category', 'branch_id'], 'stored_files_cat_branch_idx');
                $table->unique(['disk', 'path'], 'stored_files_disk_path_uk');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stored_files');
    }
};
