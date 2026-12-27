<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exam_timetable_entries') && ! Schema::hasColumn('exam_timetable_entries', 'room_ids')) {
            Schema::table('exam_timetable_entries', static function (Blueprint $table): void {
                $table->json('room_ids')->nullable()->after('room_or_committee');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('exam_timetable_entries') && Schema::hasColumn('exam_timetable_entries', 'room_ids')) {
            Schema::table('exam_timetable_entries', static function (Blueprint $table): void {
                $table->dropColumn('room_ids');
            });
        }
    }
};
