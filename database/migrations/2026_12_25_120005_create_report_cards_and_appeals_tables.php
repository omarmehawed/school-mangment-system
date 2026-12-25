<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('report_card_templates')) {
            Schema::create('report_card_templates', function (Blueprint $table): void {
                $table->id();
                $table->string('name_en', 150);
                $table->string('name_ar', 150);
                $table->foreignId('educational_stage_id')->nullable()->constrained('educational_stages')->nullOnDelete();
                $table->string('document_type', 40); // term_report_card | annual_report_card | transcript | statement_of_results | promotion_certificate | graduation_certificate
                $table->unsignedInteger('version')->default(1);
                $table->json('layout_config');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['document_type', 'is_active'], 'rct_type_active_idx');
            });
        }

        if (! Schema::hasTable('issued_academic_documents')) {
            Schema::create('issued_academic_documents', function (Blueprint $table): void {
                $table->id();
                $table->string('document_number', 100)->unique();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
                $table->foreignId('template_id')->constrained('report_card_templates')->cascadeOnDelete();
                $table->unsignedInteger('template_version');
                $table->string('document_type', 40);
                $table->string('verification_token', 64)->unique();
                $table->longText('data_snapshot');
                $table->string('pdf_path')->nullable();
                $table->string('status', 20)->default('issued'); // issued | revoked
                $table->text('revoked_reason')->nullable();
                $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('revoked_at')->nullable();
                $table->foreignId('reissued_from_id')->nullable()->constrained('issued_academic_documents')->nullOnDelete();
                $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('issued_at')->useCurrent();
                $table->timestamps();

                $table->index(['student_id', 'academic_year_id', 'document_type'], 'iad_student_year_type_idx');
                $table->index(['status', 'issued_at'], 'iad_status_issued_idx');
            });
        }

        if (! Schema::hasTable('grade_appeals')) {
            Schema::create('grade_appeals', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('subject_result_id')->constrained('subject_results')->cascadeOnDelete();
                $table->foreignId('exam_score_id')->nullable()->constrained('exam_scores')->nullOnDelete();
                $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
                $table->text('reason');
                $table->string('attachment_path')->nullable();
                $table->foreignId('assigned_to_staff_id')->nullable()->constrained('staff_profiles')->nullOnDelete();
                $table->string('status', 20)->default('submitted'); // submitted | under_review | approved | rejected
                $table->text('decision_note')->nullable();
                $table->decimal('adjusted_score', 8, 2)->nullable();
                $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();

                $table->index(['student_id', 'status'], 'ga_student_status_idx');
                $table->index(['subject_result_id', 'status'], 'ga_result_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_appeals');
        Schema::dropIfExists('issued_academic_documents');
        Schema::dropIfExists('report_card_templates');
    }
};
