<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lost_and_found_items')) {
            return;
        }

        Schema::table('lost_and_found_items', static function (Blueprint $table): void {
            if (! Schema::hasColumn('lost_and_found_items', 'category')) {
                $table->string('category', 60)->nullable()->after('title');
            }
            if (! Schema::hasColumn('lost_and_found_items', 'internal_notes')) {
                $table->text('internal_notes')->nullable()->after('location_found');
            }
            if (! Schema::hasColumn('lost_and_found_items', 'claimed_by_name')) {
                $table->string('claimed_by_name', 150)->nullable()->after('published_by');
            }
            if (! Schema::hasColumn('lost_and_found_items', 'claimed_by_contact')) {
                $table->string('claimed_by_contact', 150)->nullable()->after('claimed_by_name');
            }
            if (! Schema::hasColumn('lost_and_found_items', 'returned_at')) {
                $table->timestamp('returned_at')->nullable()->after('claimed_by_contact');
            }
            if (! Schema::hasColumn('lost_and_found_items', 'returned_by')) {
                $table->foreignId('returned_by')->nullable()->after('returned_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('lost_and_found_items')) {
            return;
        }

        Schema::table('lost_and_found_items', static function (Blueprint $table): void {
            if (Schema::hasColumn('lost_and_found_items', 'returned_by')) {
                $table->dropConstrainedForeignId('returned_by');
            }
            foreach (['returned_at', 'claimed_by_contact', 'claimed_by_name', 'internal_notes', 'category'] as $col) {
                if (Schema::hasColumn('lost_and_found_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
