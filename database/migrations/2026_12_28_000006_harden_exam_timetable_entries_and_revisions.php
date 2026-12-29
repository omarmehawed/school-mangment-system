<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exam_timetable_entries')) {
            Schema::table('exam_timetable_entries', static function (Blueprint $table): void {
                if (! Schema::hasColumn('exam_timetable_entries', 'exam_id')) {
                    $table->foreignId('exam_id')
                        ->nullable()
                        ->after('id')
                        ->constrained('exams')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('exam_timetable_entries', 'updated_by')) {
                    $table->foreignId('updated_by')
                        ->nullable()
                        ->after('created_by')
                        ->constrained('users')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('exam_timetable_entries', 'cancelled_by')) {
                    $table->foreignId('cancelled_by')
                        ->nullable()
                        ->after('updated_by')
                        ->constrained('users')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('exam_timetable_entries', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
                }

                if (! Schema::hasColumn('exam_timetable_entries', 'cancel_reason')) {
                    $table->string('cancel_reason', 500)->nullable()->after('cancelled_at');
                }

                if (! Schema::hasColumn('exam_timetable_entries', 'rescheduled_at')) {
                    $table->timestamp('rescheduled_at')->nullable()->after('cancel_reason');
                }

                if (! Schema::hasColumn('exam_timetable_entries', 'deleted_at')) {
                    $table->softDeletes();
                }
            });

            // X-5: On MySQL, replace cascadeOnDelete FKs on historical exam_timetable_entries with RESTRICT.
            if (DB::getDriverName() === 'mysql') {
                $fkColumns = [
                    'academic_year_id' => 'academic_years',
                    'branch_id' => 'branches',
                    'grade_level_id' => 'grade_levels',
                    'subject_id' => 'subjects',
                ];

                $existingFks = DB::select(
                    "SELECT CONSTRAINT_NAME, COLUMN_NAME
                     FROM information_schema.KEY_COLUMN_USAGE
                     WHERE TABLE_SCHEMA = DATABASE()
                       AND TABLE_NAME = 'exam_timetable_entries'
                       AND REFERENCED_TABLE_NAME IS NOT NULL"
                );

                $fkByCol = [];
                foreach ($existingFks as $fk) {
                    $fkByCol[$fk->COLUMN_NAME] = $fk->CONSTRAINT_NAME;
                }

                foreach ($fkColumns as $col => $refTable) {
                    if (isset($fkByCol[$col])) {
                        $constraint = $fkByCol[$col];
                        DB::statement("ALTER TABLE `exam_timetable_entries` DROP FOREIGN KEY `{$constraint}`");
                    }
                    DB::statement(
                        "ALTER TABLE `exam_timetable_entries`
                         ADD CONSTRAINT `exam_tt_{$col}_restrict_fk`
                         FOREIGN KEY (`{$col}`) REFERENCES `{$refTable}` (`id`) ON DELETE RESTRICT"
                    );
                }
            }
        }

        // X-3: Relational pivot table for exam timetable rooms
        if (! Schema::hasTable('exam_timetable_entry_rooms')) {
            Schema::create('exam_timetable_entry_rooms', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_timetable_entry_id')
                    ->constrained('exam_timetable_entries')
                    ->cascadeOnDelete();
                $table->foreignId('classroom_id')
                    ->constrained('classrooms')
                    ->restrictOnDelete();
                $table->timestamps();

                $table->unique(['exam_timetable_entry_id', 'classroom_id'], 'exam_tt_entry_room_unique');
                $table->index(['classroom_id', 'exam_timetable_entry_id'], 'exam_tt_room_entry_idx');
            });

            // Backfill legacy JSON room_ids into relational pivot
            if (Schema::hasTable('exam_timetable_entries') && Schema::hasColumn('exam_timetable_entries', 'room_ids') && Schema::hasTable('classrooms')) {
                $validRoomIds = DB::table('classrooms')->pluck('id')->flip();
                $entries = DB::table('exam_timetable_entries')->whereNotNull('room_ids')->get(['id', 'room_ids']);
                $now = now();

                foreach ($entries as $entry) {
                    $decoded = is_string($entry->room_ids) ? json_decode($entry->room_ids, true) : null;
                    if (! is_array($decoded)) {
                        continue;
                    }
                    foreach (array_unique(array_map('intval', $decoded)) as $roomId) {
                        if ($roomId > 0 && $validRoomIds->has($roomId)) {
                            DB::table('exam_timetable_entry_rooms')->insertOrIgnore([
                                'exam_timetable_entry_id' => $entry->id,
                                'classroom_id' => $roomId,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                        }
                    }
                }
            }
        }

        // X-4: Append-only revision history for exam timetable entries
        if (! Schema::hasTable('exam_timetable_revisions')) {
            Schema::create('exam_timetable_revisions', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('exam_timetable_entry_id')
                    ->constrained('exam_timetable_entries')
                    ->cascadeOnDelete();
                $table->string('action', 30); // created, updated, published, rescheduled, cancelled, restored
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reason', 500)->nullable();
                $table->json('before_snapshot')->nullable();
                $table->json('after_snapshot')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['exam_timetable_entry_id', 'created_at'], 'exam_tt_rev_entry_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_timetable_revisions');
        Schema::dropIfExists('exam_timetable_entry_rooms');
    }
};
