<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exam_accommodations')) {
            Schema::create('exam_accommodations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->decimal('extra_time_multiplier', 4, 2)->nullable();
                $table->unsignedSmallInteger('extra_time_minutes')->nullable();
                $table->text('reason');
                $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique('student_id', 'exam_accommodations_student_uq');
                $table->index('is_active', 'exam_accommodations_active_idx');
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
