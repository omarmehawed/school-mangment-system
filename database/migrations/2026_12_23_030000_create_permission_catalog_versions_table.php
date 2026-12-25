<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permission_catalog_versions')) {
            Schema::create('permission_catalog_versions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedInteger('version')->unique();
                $table->json('applied_permissions');
                $table->timestamp('applied_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
