<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->unique()->after('student_number')->constrained('users')->nullOnDelete();
            $table->string('religion', 64)->nullable()->after('nationality');
            $table->text('medical_allergies')->nullable()->after('notes'); // encrypted cast
            $table->boolean('has_chronic_conditions')->default(false)->after('medical_allergies');
            $table->text('medical_emergency_notes')->nullable()->after('has_chronic_conditions'); // encrypted cast
            $table->foreignId('admission_application_id')->nullable()->after('status')->constrained('admission_applications')->nullOnDelete();
            $table->timestamp('admitted_at')->nullable()->after('admission_application_id');
        });

        Schema::table('guardians', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->unique()->after('id')->constrained('users')->nullOnDelete();
            $table->text('national_id')->nullable()->after('date_of_birth'); // encrypted cast
        });

        Schema::table('student_guardians', function (Blueprint $table): void {
            $table->boolean('is_emergency_contact')->default(false)->after('is_primary_contact');
            $table->boolean('can_pick_up')->default(true)->after('is_emergency_contact');
            $table->boolean('can_view_academic')->default(true)->after('can_pick_up');
            $table->boolean('can_view_financial')->default(true)->after('can_view_academic');
            $table->boolean('lives_with_student')->default(true)->after('can_receive_school_communications');
        });

        Schema::table('admission_applications', function (Blueprint $table): void {
            $table->unsignedInteger('waitlist_position')->nullable()->after('status');
        });

        Schema::create('admission_interviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_application_id')->constrained('admission_applications')->cascadeOnDelete();
            $table->dateTime('scheduled_at');
            $table->foreignId('interviewer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('location', 191)->nullable();
            $table->string('result', 32)->default('pending'); // pending | passed | failed | no_show | rescheduled
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['admission_application_id', 'scheduled_at'], 'adm_int_app_sched_idx');
        });

        Schema::create('student_import_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_filename', 255);
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('imported_rows')->default(0);
            $table->unsignedInteger('skipped_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->string('status', 32)->default('completed');
            $table->json('report_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_import_batches');
        Schema::dropIfExists('admission_interviews');

        Schema::table('admission_applications', function (Blueprint $table): void {
            $table->dropColumn('waitlist_position');
        });

        Schema::table('student_guardians', function (Blueprint $table): void {
            $table->dropColumn([
                'is_emergency_contact',
                'can_pick_up',
                'can_view_academic',
                'can_view_financial',
                'lives_with_student',
            ]);
        });

        Schema::table('guardians', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('national_id');
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('admission_application_id');
            $table->dropColumn([
                'religion',
                'medical_allergies',
                'has_chronic_conditions',
                'medical_emergency_notes',
                'admitted_at',
            ]);
        });
    }
};
