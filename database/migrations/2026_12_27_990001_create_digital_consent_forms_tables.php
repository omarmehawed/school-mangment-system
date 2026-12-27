<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('consent_forms')) {
            Schema::create('consent_forms', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
                $table->string('title_ar', 220);
                $table->string('title_en', 220);
                $table->longText('body_ar');
                $table->longText('body_en');
                $table->string('response_mode', 32)->default('approve_or_decline'); // approve_or_decline | acknowledge_only
                $table->string('target_scope', 32)->default('all_school'); // all_school | specific_grades | specific_students
                $table->json('target_ids')->nullable();
                $table->foreignId('school_other_fee_id')->nullable()->constrained('school_other_fees')->nullOnDelete();
                $table->timestamp('deadline_at')->nullable();
                $table->string('status', 24)->default('draft'); // draft | published | closed
                $table->timestamp('published_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['branch_id', 'status', 'created_at'], 'consent_forms_branch_status_idx');
                $table->index(['academic_year_id', 'status'], 'consent_forms_year_status_idx');
            });
        }

        if (! Schema::hasTable('consent_form_responses')) {
            Schema::create('consent_form_responses', static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('consent_form_id')->constrained('consent_forms')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('guardian_id')->nullable()->constrained('guardians')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('decision', 24)->default('pending'); // pending | approved | declined | acknowledged
                $table->text('notes')->nullable();
                $table->string('signature_path', 500)->nullable();
                $table->timestamp('signed_at')->nullable();
                $table->string('signed_ip', 45)->nullable();
                $table->string('signed_user_agent', 500)->nullable();
                $table->string('verification_code', 64)->nullable()->unique();
                $table->timestamp('reminded_at')->nullable();
                $table->timestamps();

                $table->unique(['consent_form_id', 'student_id'], 'consent_responses_form_student_uniq');
                $table->index(['consent_form_id', 'decision'], 'consent_responses_form_decision_idx');
                $table->index(['student_id', 'decision'], 'consent_responses_student_decision_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('consent_form_responses');
        Schema::dropIfExists('consent_forms');
    }
};
