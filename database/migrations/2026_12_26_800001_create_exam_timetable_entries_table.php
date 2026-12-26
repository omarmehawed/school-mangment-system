<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exam_timetable_entries')) {
            return;
        }

        Schema::create('exam_timetable_entries', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('grade_level_id')->constrained('grade_levels')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->date('exam_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('room_or_committee', 150)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['branch_id', 'academic_year_id', 'grade_level_id', 'exam_date'], 'exam_tt_branch_year_grade_date_idx');
            $table->index(['academic_year_id', 'subject_id', 'exam_date'], 'exam_tt_year_subject_date_idx');
            $table->index(['status', 'exam_date'], 'exam_tt_status_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_timetable_entries');
    }
};
