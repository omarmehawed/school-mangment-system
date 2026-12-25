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
        if (Schema::hasTable('attendance_sessions')) {
            Schema::table('attendance_sessions', function (Blueprint $table): void {
                if (! Schema::hasColumn('attendance_sessions', 'session_date')) {
                    $table->date('session_date')->nullable()->index()->after('school_class_id');
                }
                if (! Schema::hasColumn('attendance_sessions', 'calendar_override_reason')) {
                    $table->string('calendar_override_reason', 500)->nullable();
                }
                if (! Schema::hasColumn('attendance_sessions', 'reopen_count')) {
                    $table->unsignedSmallInteger('reopen_count')->default(0);
                }
            });

            if (Schema::hasColumn('attendance_sessions', 'attendance_date')) {
                DB::statement('UPDATE attendance_sessions SET session_date = attendance_date WHERE session_date IS NULL');
                Schema::table('attendance_sessions', function (Blueprint $table): void {
                    $table->date('attendance_date')->nullable()->change();
                });
            }
        }

        if (Schema::hasTable('attendance_records')) {
            Schema::table('attendance_records', function (Blueprint $table): void {
                if (! Schema::hasColumn('attendance_records', 'recorded_status')) {
                    $table->string('recorded_status', 16)->default('present')->index();
                }
                if (! Schema::hasColumn('attendance_records', 'arrival_time')) {
                    $table->time('arrival_time')->nullable();
                }
                if (! Schema::hasColumn('attendance_records', 'delay_minutes')) {
                    $table->unsignedSmallInteger('delay_minutes')->nullable();
                }
                if (! Schema::hasColumn('attendance_records', 'absent_from_period_flag')) {
                    $table->boolean('absent_from_period_flag')->default(false);
                }
                if (! Schema::hasColumn('attendance_records', 'daily_absent_conflict_flag')) {
                    $table->boolean('daily_absent_conflict_flag')->default(false);
                }
                if (! Schema::hasColumn('attendance_records', 'note')) {
                    $table->string('note', 500)->nullable();
                }
                if (! Schema::hasColumn('attendance_records', 'recorded_at')) {
                    $table->timestamp('recorded_at')->nullable();
                }
            });

            if (Schema::hasColumn('attendance_records', 'status')) {
                DB::statement("UPDATE attendance_records SET recorded_status = status WHERE recorded_status IS NULL OR recorded_status = ''");
                Schema::table('attendance_records', function (Blueprint $table): void {
                    $table->string('status', 32)->nullable()->change();
                });
            }
            if (Schema::hasColumn('attendance_records', 'attendance_date')) {
                Schema::table('attendance_records', function (Blueprint $table): void {
                    $table->date('attendance_date')->nullable()->change();
                });
            }
            if (Schema::hasColumn('attendance_records', 'branch_id')) {
                Schema::table('attendance_records', function (Blueprint $table): void {
                    $table->unsignedBigInteger('branch_id')->nullable()->change();
                });
            }
            if (Schema::hasColumn('attendance_records', 'academic_year_id')) {
                Schema::table('attendance_records', function (Blueprint $table): void {
                    $table->unsignedBigInteger('academic_year_id')->nullable()->change();
                });
            }
        }

        if (Schema::hasTable('attendance_excuses')) {
            Schema::table('attendance_excuses', function (Blueprint $table): void {
                if (! Schema::hasColumn('attendance_excuses', 'attachment_path')) {
                    $table->string('attachment_path', 500)->nullable();
                }
                if (! Schema::hasColumn('attendance_excuses', 'attachment_mime')) {
                    $table->string('attachment_mime', 120)->nullable();
                }
                if (! Schema::hasColumn('attendance_excuses', 'review_note')) {
                    $table->text('review_note')->nullable();
                }
            });

            if (Schema::hasColumn('attendance_excuses', 'branch_id')) {
                Schema::table('attendance_excuses', function (Blueprint $table): void {
                    $table->unsignedBigInteger('branch_id')->nullable()->change();
                });
            }
            if (Schema::hasColumn('attendance_excuses', 'academic_year_id')) {
                Schema::table('attendance_excuses', function (Blueprint $table): void {
                    $table->unsignedBigInteger('academic_year_id')->nullable()->change();
                });
            }
            if (Schema::hasColumn('attendance_excuses', 'excuse_type')) {
                Schema::table('attendance_excuses', function (Blueprint $table): void {
                    $table->string('excuse_type', 48)->nullable()->change();
                });
            }
        }
    }

    public function down(): void
    {
        // Additive alignment migration — intentionally non-destructive.
    }
};
