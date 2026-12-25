<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('learning_settings')) {
            Schema::create('learning_settings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_profile_id')->nullable()->constrained('school_profiles')->nullOnDelete();
                $table->boolean('use_units')->default(true);
                $table->unsignedSmallInteger('max_upload_mb')->default(25);
                $table->unsignedSmallInteger('max_video_mb')->default(100);
                $table->json('allowed_embed_providers')->nullable();
                $table->unsignedSmallInteger('due_date_crowding_threshold')->default(3);
                $table->string('missing_homework_policy', 20)->default('zero'); // zero | excluded
                $table->boolean('daily_digest_enabled')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('learning_content_sets')) {
            Schema::create('learning_content_sets', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('grade_level_id')->constrained('grade_levels')->cascadeOnDelete();
                $table->foreignId('educational_system_id')->nullable()->constrained('educational_systems')->nullOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->foreignId('curriculum_id')->nullable()->constrained('curricula')->nullOnDelete();
                $table->string('title');
                $table->string('status', 20)->default('active'); // draft | active | archived
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['subject_id', 'grade_level_id', 'academic_year_id'], 'lcs_subject_grade_year_idx');
            });
        }

        if (! Schema::hasTable('learning_spaces')) {
            Schema::create('learning_spaces', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('learning_content_set_id')->constrained('learning_content_sets')->cascadeOnDelete();
                $table->string('status', 20)->default('active'); // draft | active | archived
                $table->text('description')->nullable();
                $table->json('settings')->nullable();
                $table->timestamps();

                $table->unique(['school_class_id', 'subject_id', 'academic_year_id'], 'learning_spaces_class_subject_year_uq');
                $table->index(['branch_id', 'academic_year_id', 'status'], 'learning_spaces_branch_year_status_idx');
            });
        }

        if (! Schema::hasTable('learning_units')) {
            Schema::create('learning_units', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('learning_content_set_id')->constrained('learning_content_sets')->cascadeOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->text('objectives')->nullable();
                $table->unsignedSmallInteger('display_order')->default(1);
                $table->string('status', 20)->default('published'); // draft | scheduled | published | archived
                $table->timestamp('available_from')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['learning_content_set_id', 'display_order'], 'learning_units_set_order_idx');
            });
        }

        if (! Schema::hasTable('lessons')) {
            Schema::create('lessons', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('learning_content_set_id')->constrained('learning_content_sets')->cascadeOnDelete();
                $table->foreignId('learning_unit_id')->nullable()->constrained('learning_units')->nullOnDelete();
                $table->string('title');
                $table->text('summary')->nullable();
                $table->longText('body')->nullable();
                $table->text('objectives')->nullable();
                $table->unsignedSmallInteger('estimated_minutes')->nullable();
                $table->unsignedSmallInteger('display_order')->default(1);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['learning_content_set_id', 'learning_unit_id', 'display_order'], 'lessons_set_unit_order_idx');
            });
        }

        if (! Schema::hasTable('lesson_publications')) {
            Schema::create('lesson_publications', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('learning_space_id')->constrained('learning_spaces')->cascadeOnDelete();
                $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
                $table->string('status', 20)->default('draft'); // draft | scheduled | published | hidden
                $table->timestamp('publish_at')->nullable();
                $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();

                $table->unique(['learning_space_id', 'lesson_id'], 'lesson_publications_space_lesson_uq');
                $table->index(['status', 'publish_at'], 'lesson_publications_status_publish_at_idx');
            });
        }

        if (! Schema::hasTable('learning_resources')) {
            Schema::create('learning_resources', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('category', 40)->default('general');
                $table->string('type', 20)->default('file'); // file | external_link
                $table->string('external_url', 1000)->nullable();
                $table->string('disk', 30)->default('local');
                $table->string('disk_path', 500)->nullable();
                $table->string('original_name')->nullable();
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('size_bytes')->nullable();
                $table->string('status', 20)->default('active'); // active | archived
                $table->timestamps();

                $table->index(['subject_id', 'status'], 'learning_resources_subject_status_idx');
            });
        }

        if (! Schema::hasTable('lesson_resources')) {
            Schema::create('lesson_resources', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
                $table->foreignId('learning_resource_id')->constrained('learning_resources')->cascadeOnDelete();
                $table->unsignedSmallInteger('display_order')->default(1);
                $table->timestamps();

                $table->unique(['lesson_id', 'learning_resource_id'], 'lesson_resources_lesson_resource_uq');
            });
        }

        if (! Schema::hasTable('lesson_progress')) {
            Schema::create('lesson_progress', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
                $table->timestamp('first_viewed_at')->nullable();
                $table->timestamp('last_viewed_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->string('completion_source', 20)->nullable(); // student | teacher
                $table->timestamps();

                $table->unique(['student_id', 'lesson_id'], 'lesson_progress_student_lesson_uq');
            });
        }
    }

    public function down(): void
    {
        // Additive only
    }
};
