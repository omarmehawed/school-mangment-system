<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('questions')) {
            Schema::table('questions', function (Blueprint $table): void {
                if (! Schema::hasColumn('questions', 'learning_unit_id')) {
                    $table->foreignId('learning_unit_id')
                        ->nullable()
                        ->after('subject_id')
                        ->constrained('learning_units')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('questions', 'lesson_id')) {
                    $table->foreignId('lesson_id')
                        ->nullable()
                        ->after('learning_unit_id')
                        ->constrained('lessons')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('questions', 'difficulty')) {
                    $table->string('difficulty', 20)
                        ->default('medium')
                        ->after('type');
                    $table->index(['subject_id', 'difficulty', 'status'], 'questions_subject_difficulty_status_idx');
                }
            });
        }

        if (! Schema::hasTable('question_tags')) {
            Schema::create('question_tags', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 100)->unique();
                $table->string('slug', 120)->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('question_tag_pivot')) {
            Schema::create('question_tag_pivot', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
                $table->foreignId('question_tag_id')->constrained('question_tags')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['question_id', 'question_tag_id'], 'question_tag_pivot_q_tag_uq');
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
