<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('attendance_policies')) {
            return;
        }

        Schema::table('attendance_policies', function (Blueprint $table): void {
            if (! Schema::hasColumn('attendance_policies', 'register_default_mode')) {
                $table->string('register_default_mode', 24)->default('prefill_present')->after('mode');
            }
            if (! Schema::hasColumn('attendance_policies', 'auto_lock_after_minutes')) {
                $table->unsignedSmallInteger('auto_lock_after_minutes')->default(240)->after('approval_required');
            }
            if (! Schema::hasColumn('attendance_policies', 'missing_attendance_alert_minutes')) {
                $table->unsignedSmallInteger('missing_attendance_alert_minutes')->default(60)->after('auto_lock_after_minutes');
            }
            if (! Schema::hasColumn('attendance_policies', 'auto_mark_missing_as_absent')) {
                $table->boolean('auto_mark_missing_as_absent')->default(false)->after('missing_attendance_alert_minutes');
            }
            if (! Schema::hasColumn('attendance_policies', 'repeated_absence_window_days')) {
                $table->unsignedSmallInteger('repeated_absence_window_days')->default(30)->after('repeated_absence_threshold');
            }
            if (! Schema::hasColumn('attendance_policies', 'consecutive_absence_followup_threshold')) {
                $table->unsignedTinyInteger('consecutive_absence_followup_threshold')->default(3)->after('repeated_absence_window_days');
            }
            if (! Schema::hasColumn('attendance_policies', 'parent_early_departure_allowed')) {
                $table->boolean('parent_early_departure_allowed')->default(true)->after('parent_excuse_allowed');
            }
            if (! Schema::hasColumn('attendance_policies', 'guardian_daily_digest_enabled')) {
                $table->boolean('guardian_daily_digest_enabled')->default(true)->after('guardian_notification_enabled');
            }
            if (! Schema::hasColumn('attendance_policies', 'day_close_cutoff_time')) {
                $table->time('day_close_cutoff_time')->nullable()->after('guardian_daily_digest_enabled');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('attendance_policies')) {
            return;
        }

        Schema::table('attendance_policies', function (Blueprint $table): void {
            $cols = [
                'register_default_mode',
                'auto_lock_after_minutes',
                'missing_attendance_alert_minutes',
                'auto_mark_missing_as_absent',
                'repeated_absence_window_days',
                'consecutive_absence_followup_threshold',
                'parent_early_departure_allowed',
                'guardian_daily_digest_enabled',
                'day_close_cutoff_time',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('attendance_policies', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
