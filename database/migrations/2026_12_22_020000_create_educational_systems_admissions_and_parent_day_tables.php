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
        // 1. Educational Systems (Arabic, Languages, British, IG, American, etc.)
        if (! Schema::hasTable('educational_systems')) {
            Schema::create('educational_systems', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_profile_id')->constrained('school_profiles')->cascadeOnDelete();
                $table->string('name_en', 150);
                $table->string('name_ar', 150);
                $table->string('code', 64)->unique();
                $table->text('description')->nullable();
                $table->unsignedSmallInteger('display_order')->default(1);
                $table->string('status', 32)->default('active')->index();
                $table->timestamps();
            });
        }

        // 2. Link Grade Levels & School Classes to Educational Systems & Classrooms
        Schema::table('grade_levels', function (Blueprint $table): void {
            if (! Schema::hasColumn('grade_levels', 'educational_system_id')) {
                $table->foreignId('educational_system_id')
                    ->nullable()
                    ->after('educational_stage_id')
                    ->constrained('educational_systems')
                    ->nullOnDelete();
            }
        });

        Schema::table('school_classes', function (Blueprint $table): void {
            if (! Schema::hasColumn('school_classes', 'educational_system_id')) {
                $table->foreignId('educational_system_id')
                    ->nullable()
                    ->after('grade_level_id')
                    ->constrained('educational_systems')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('school_classes', 'classroom_id')) {
                $table->foreignId('classroom_id')
                    ->nullable()
                    ->after('educational_system_id')
                    ->constrained('classrooms')
                    ->nullOnDelete();
            }
        });

        // 3. Per-Academic-Year Open Grades for Admissions
        if (! Schema::hasTable('academic_year_open_grades')) {
            Schema::create('academic_year_open_grades', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->foreignId('grade_level_id')->constrained('grade_levels')->cascadeOnDelete();
                $table->foreignId('educational_system_id')->nullable()->constrained('educational_systems')->nullOnDelete();
                $table->boolean('is_open_for_admission')->default(true)->index();
                $table->unsignedInteger('capacity')->nullable();
                $table->timestamps();

                $table->unique(['academic_year_id', 'grade_level_id'], 'ay_open_grade_uq');
            });
        }

        // 4. Configurable Admission Form Settings (Terms, Sections, Required Documents)
        if (! Schema::hasTable('admission_form_settings')) {
            Schema::create('admission_form_settings', function (Blueprint $table): void {
                $table->id();
                $table->unsignedTinyInteger('singleton_key')->default(1)->unique();
                $table->json('enabled_sections')->nullable();
                $table->string('terms_version', 32)->default('1.0');
                $table->text('consent_data_collection_en')->nullable();
                $table->text('consent_data_collection_ar')->nullable();
                $table->text('consent_privacy_en')->nullable();
                $table->text('consent_privacy_ar')->nullable();
                $table->text('consent_school_rules_en')->nullable();
                $table->text('consent_school_rules_ar')->nullable();
                $table->text('consent_photos_en')->nullable();
                $table->text('consent_photos_ar')->nullable();
                $table->json('configured_documents')->nullable();
                $table->json('second_language_options')->nullable();
                $table->json('heard_about_options')->nullable();
                $table->timestamps();
            });
        }

        // 5. Students table extensions (single name + father_full_name + address + health + bus)
        Schema::table('students', function (Blueprint $table): void {
            if (! Schema::hasColumn('students', 'first_name')) {
                $table->string('first_name', 120)->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('students', 'last_name')) {
                $table->string('last_name', 120)->nullable()->after('first_name');
            }
            if (! Schema::hasColumn('students', 'father_full_name')) {
                $table->string('father_full_name', 191)->nullable()->after('last_name');
            }
            if (! Schema::hasColumn('students', 'blood_type')) {
                $table->string('blood_type', 16)->nullable()->after('religion');
            }
            if (! Schema::hasColumn('students', 'second_language')) {
                $table->string('second_language', 64)->nullable()->after('blood_type');
            }
            if (! Schema::hasColumn('students', 'enrollment_type')) {
                $table->string('enrollment_type', 32)->default('new')->after('second_language');
            }
            if (! Schema::hasColumn('students', 'area')) {
                $table->string('area', 120)->nullable()->after('city');
            }
            if (! Schema::hasColumn('students', 'street_name')) {
                $table->string('street_name', 191)->nullable()->after('area');
            }
            if (! Schema::hasColumn('students', 'building_number')) {
                $table->string('building_number', 40)->nullable()->after('street_name');
            }
            if (! Schema::hasColumn('students', 'floor_number')) {
                $table->string('floor_number', 40)->nullable()->after('building_number');
            }
            if (! Schema::hasColumn('students', 'apartment_number')) {
                $table->string('apartment_number', 40)->nullable()->after('floor_number');
            }
            if (! Schema::hasColumn('students', 'nearest_landmark')) {
                $table->string('nearest_landmark', 191)->nullable()->after('apartment_number');
            }
            if (! Schema::hasColumn('students', 'requires_special_support')) {
                $table->boolean('requires_special_support')->default(false)->after('medical_emergency_notes');
            }
            if (! Schema::hasColumn('students', 'special_support_summary')) {
                $table->text('special_support_summary')->nullable()->after('requires_special_support');
            }
            if (! Schema::hasColumn('students', 'wants_bus_service')) {
                $table->boolean('wants_bus_service')->default(false)->after('special_support_summary');
            }
            if (! Schema::hasColumn('students', 'bus_pickup_point')) {
                $table->string('bus_pickup_point', 255)->nullable()->after('wants_bus_service');
            }
            if (! Schema::hasColumn('students', 'heard_about_school')) {
                $table->string('heard_about_school', 120)->nullable()->after('bus_pickup_point');
            }
        });

        DB::table('students')->whereNull('first_name')->update([
            'first_name' => DB::raw('COALESCE(NULLIF(first_name_en, ""), first_name_ar)'),
            'last_name' => DB::raw('COALESCE(NULLIF(last_name_en, ""), last_name_ar)'),
        ]);

        // 6. Guardians & Student-Guardian extensions
        Schema::table('guardians', function (Blueprint $table): void {
            if (! Schema::hasColumn('guardians', 'first_name')) {
                $table->string('first_name', 120)->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('guardians', 'last_name')) {
                $table->string('last_name', 120)->nullable()->after('first_name');
            }
            if (! Schema::hasColumn('guardians', 'full_four_part_name')) {
                $table->string('full_four_part_name', 255)->nullable()->after('last_name');
            }
            if (! Schema::hasColumn('guardians', 'nationality')) {
                $table->string('nationality', 100)->nullable()->after('national_id');
            }
            if (! Schema::hasColumn('guardians', 'religion')) {
                $table->string('religion', 64)->nullable()->after('nationality');
            }
            if (! Schema::hasColumn('guardians', 'marital_status')) {
                $table->string('marital_status', 32)->nullable()->after('religion');
            }
            if (! Schema::hasColumn('guardians', 'educational_qualification')) {
                $table->string('educational_qualification', 150)->nullable()->after('marital_status');
            }
            if (! Schema::hasColumn('guardians', 'job_title')) {
                $table->string('job_title', 150)->nullable()->after('occupation');
            }
            if (! Schema::hasColumn('guardians', 'company_name')) {
                $table->string('company_name', 191)->nullable()->after('workplace');
            }
            if (! Schema::hasColumn('guardians', 'company_address')) {
                $table->string('company_address', 500)->nullable()->after('company_name');
            }
            if (! Schema::hasColumn('guardians', 'whatsapp_number')) {
                $table->string('whatsapp_number', 40)->nullable()->after('secondary_phone');
            }
            if (! Schema::hasColumn('guardians', 'landline_number')) {
                $table->string('landline_number', 40)->nullable()->after('whatsapp_number');
            }
            if (! Schema::hasColumn('guardians', 'same_address_as_student')) {
                $table->boolean('same_address_as_student')->default(true)->after('country');
            }
            if (! Schema::hasColumn('guardians', 'is_deceased')) {
                $table->boolean('is_deceased')->default(false)->after('same_address_as_student');
            }
        });

        DB::table('guardians')->whereNull('first_name')->update([
            'first_name' => DB::raw('COALESCE(NULLIF(first_name_en, ""), first_name_ar)'),
            'last_name' => DB::raw('COALESCE(NULLIF(last_name_en, ""), last_name_ar)'),
        ]);

        Schema::table('student_guardians', function (Blueprint $table): void {
            if (! Schema::hasColumn('student_guardians', 'is_primary_communicator')) {
                $table->boolean('is_primary_communicator')->default(false)->after('is_primary_contact');
            }
            if (! Schema::hasColumn('student_guardians', 'is_financial_responsible')) {
                $table->boolean('is_financial_responsible')->default(false)->after('is_primary_communicator');
            }
        });

        // 7. Admission Applications rework (no required admission_period, draft payload, public resume)
        Schema::table('admission_applications', function (Blueprint $table): void {
            $table->unsignedBigInteger('student_id')->nullable()->change();
            $table->unsignedBigInteger('admission_period_id')->nullable()->change();
            $table->unsignedBigInteger('requested_grade_level_id')->nullable()->change();

            if (! Schema::hasColumn('admission_applications', 'educational_system_id')) {
                $table->foreignId('educational_system_id')
                    ->nullable()
                    ->after('branch_id')
                    ->constrained('educational_systems')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('admission_applications', 'contact_phone')) {
                $table->string('contact_phone', 40)->nullable()->index()->after('application_source');
            }
            if (! Schema::hasColumn('admission_applications', 'contact_email')) {
                $table->string('contact_email', 191)->nullable()->index()->after('contact_phone');
            }
            if (! Schema::hasColumn('admission_applications', 'documents_pending')) {
                $table->boolean('documents_pending')->default(false)->index()->after('waitlist_position');
            }
            if (! Schema::hasColumn('admission_applications', 'linked_sibling_student_id')) {
                $table->foreignId('linked_sibling_student_id')
                    ->nullable()
                    ->after('student_id')
                    ->constrained('students')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('admission_applications', 'applicant_photo_path')) {
                $table->string('applicant_photo_path', 500)->nullable()->after('documents_pending');
            }
            if (! Schema::hasColumn('admission_applications', 'accepted_terms_version')) {
                $table->string('accepted_terms_version', 32)->nullable()->after('applicant_photo_path');
            }
            if (! Schema::hasColumn('admission_applications', 'consents_accepted_at')) {
                $table->timestamp('consents_accepted_at')->nullable()->after('accepted_terms_version');
            }
            if (! Schema::hasColumn('admission_applications', 'form_payload')) {
                $table->json('form_payload')->nullable()->after('notes');
            }
        });

        // 8. Admission Application Documents (10 MB max, PDF/JPG/JPEG/PNG, supports front/back)
        if (! Schema::hasTable('admission_application_documents')) {
            Schema::create('admission_application_documents', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('admission_application_id')->constrained('admission_applications')->cascadeOnDelete();
                $table->string('document_code', 64)->index();
                $table->string('label', 191);
                $table->string('side', 16)->default('single'); // single | front | back
                $table->string('original_filename', 255);
                $table->string('storage_path', 500);
                $table->string('storage_disk', 32)->default('private');
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('file_size');
                $table->string('verification_status', 32)->default('uploaded');
                $table->timestamp('uploaded_at')->useCurrent();
                $table->timestamps();

                $table->index(['admission_application_id', 'document_code'], 'aad_app_code_idx');
            });
        }

        // 9. Behavioral Incidents: free-text incident type
        Schema::table('behavioral_incidents', function (Blueprint $table): void {
            $table->unsignedBigInteger('incident_category_id')->nullable()->change();
            if (! Schema::hasColumn('behavioral_incidents', 'incident_type_text')) {
                $table->string('incident_type_text', 191)->nullable()->after('incident_category_id');
            }
        });

        // 10. Parent Days & Teacher Slot Booking
        if (! Schema::hasTable('parent_days')) {
            Schema::create('parent_days', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('title_en', 191);
                $table->string('title_ar', 191);
                $table->date('event_date')->index();
                $table->time('start_time');
                $table->time('end_time');
                $table->unsignedSmallInteger('slot_duration_minutes')->default(15);
                $table->string('location', 191)->nullable();
                $table->text('description')->nullable();
                $table->string('status', 32)->default('draft')->index(); // draft | published | completed | cancelled
                $table->timestamp('notified_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('parent_day_slots')) {
            Schema::create('parent_day_slots', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('parent_day_id')->constrained('parent_days')->cascadeOnDelete();
                $table->foreignId('teacher_profile_id')->constrained('teacher_profiles')->restrictOnDelete();
                $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
                $table->foreignId('guardian_id')->nullable()->constrained('guardians')->nullOnDelete();
                $table->time('start_time');
                $table->time('end_time');
                $table->string('status', 32)->default('available')->index(); // available | booked | attended | no_show | cancelled
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['parent_day_id', 'teacher_profile_id', 'status'], 'pds_day_teacher_st_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_day_slots');
        Schema::dropIfExists('parent_days');
        Schema::dropIfExists('admission_application_documents');
        Schema::dropIfExists('admission_form_settings');
        Schema::dropIfExists('academic_year_open_grades');
        Schema::dropIfExists('educational_systems');
    }
};
