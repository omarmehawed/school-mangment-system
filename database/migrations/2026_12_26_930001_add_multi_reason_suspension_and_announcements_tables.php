<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('students')) {
            Schema::table('students', static function (Blueprint $table): void {
                if (! Schema::hasColumn('students', 'platform_suspension_type')) {
                    $table->string('platform_suspension_type', 40)->nullable()->index()->after('is_platform_suspended');
                }
                if (! Schema::hasColumn('students', 'platform_suspended_until')) {
                    $table->timestamp('platform_suspended_until')->nullable()->after('platform_suspended_reason');
                }
                if (! Schema::hasColumn('students', 'unblock_requested_at')) {
                    $table->timestamp('unblock_requested_at')->nullable()->after('platform_suspended_by');
                }
                if (! Schema::hasColumn('students', 'unblock_request_note')) {
                    $table->text('unblock_request_note')->nullable()->after('unblock_requested_at');
                }
            });
        }

        if (! Schema::hasTable('admin_announcements')) {
            Schema::create('admin_announcements', static function (Blueprint $table): void {
                $table->id();
                $table->string('title_en');
                $table->string('title_ar');
                $table->text('body_en');
                $table->text('body_ar');
                $table->string('priority', 20)->default('normal'); // normal, important, urgent
                $table->string('target_scope', 40)->default('everyone'); // everyone, branch, grade_class, parents, students, staff
                $table->foreignId('target_branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('target_grade_level_id')->nullable()->constrained('grade_levels')->nullOnDelete();
                $table->foreignId('target_school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
                $table->string('attachment_path')->nullable();
                $table->unsignedInteger('recipients_count')->default(0);
                $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_announcements');

        if (Schema::hasTable('students')) {
            Schema::table('students', static function (Blueprint $table): void {
                foreach (['unblock_request_note', 'unblock_requested_at', 'platform_suspended_until', 'platform_suspension_type'] as $col) {
                    if (Schema::hasColumn('students', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
