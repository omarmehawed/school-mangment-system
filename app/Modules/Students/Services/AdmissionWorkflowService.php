<?php

declare(strict_types=1);

namespace App\Modules\Students\Services;

use App\Models\User;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Enums\AdmissionApplicationStatus;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\AdmissionApplication;
use App\Modules\Students\Models\AdmissionDecision;
use App\Modules\Students\Models\AdmissionFormSetting;
use App\Modules\Students\Models\AdmissionStatusHistory;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEmergencyContact;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use App\Modules\Students\Models\StudentPreviousSchool;
use App\Modules\Students\Models\StudentStatusHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AdmissionWorkflowService
{
    public function generateApplicationNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "APP-{$year}-";
        $seq = (int) AdmissionApplication::query()->max('id') + 1;

        do {
            $candidate = sprintf('%s%05d', $prefix, $seq);
            $seq++;
        } while (AdmissionApplication::query()->where('application_number', $candidate)->exists());

        return $candidate;
    }

    public function generateStudentNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "STU-{$year}-";
        $seq = (int) Student::withTrashed()->max('id') + 1;

        do {
            $candidate = sprintf('%s%04d', $prefix, $seq);
            $seq++;
        } while (Student::withTrashed()->where('student_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * Save or update an admission application draft (public or internal).
     *
     * @param  array<string, mixed>  $payload
     */
    public function saveDraft(
        array $payload,
        AcademicYear $academicYear,
        Branch $branch,
        ?AdmissionApplication $existing = null,
        ?User $actor = null,
        string $source = 'online',
    ): AdmissionApplication {
        $contactPhone = $this->extractPrimaryPhone($payload);
        $contactEmail = $this->extractPrimaryEmail($payload);
        $gradeId = isset($payload['requested_grade_level_id']) && $payload['requested_grade_level_id'] !== ''
            ? (int) $payload['requested_grade_level_id']
            : null;
        $systemId = isset($payload['educational_system_id']) && $payload['educational_system_id'] !== ''
            ? (int) $payload['educational_system_id']
            : null;
        $siblingId = isset($payload['linked_sibling_student_id']) && $payload['linked_sibling_student_id'] !== ''
            ? (int) $payload['linked_sibling_student_id']
            : null;

        // Prevent duplicate application rows for the same student (National ID + Date of Birth) in the same academic year
        if ($existing === null) {
            $nid = trim((string) ($payload['student']['national_id'] ?? ''));
            $dob = trim((string) ($payload['student']['date_of_birth'] ?? ''));
            $existing = $this->findDuplicateByIdentity($academicYear->id, $nid, $dob);
        }

        if ($existing !== null) {
            $existing->update([
                'academic_year_id' => $academicYear->id,
                'branch_id' => $branch->id,
                'educational_system_id' => $systemId,
                'requested_grade_level_id' => $gradeId,
                'linked_sibling_student_id' => $siblingId,
                'contact_phone' => $contactPhone,
                'contact_email' => $contactEmail,
                'form_payload' => $payload,
            ]);

            return $existing->refresh();
        }

        return AdmissionApplication::query()->create([
            'application_number' => $this->generateApplicationNumber(),
            'academic_year_id' => $academicYear->id,
            'branch_id' => $branch->id,
            'educational_system_id' => $systemId,
            'requested_grade_level_id' => $gradeId,
            'linked_sibling_student_id' => $siblingId,
            'application_date' => now()->toDateString(),
            'application_source' => $source,
            'contact_phone' => $contactPhone,
            'contact_email' => $contactEmail,
            'status' => AdmissionApplicationStatus::Draft,
            'documents_pending' => false,
            'form_payload' => $payload,
            'created_by' => $actor?->id,
        ]);
    }

    /**
     * Check if an application already exists for the same student (National ID + Date of Birth) in the academic year.
     */
    public function findDuplicateByIdentity(
        int $academicYearId,
        ?string $nationalId,
        ?string $dateOfBirth,
        ?string $excludeApplicationNumber = null,
    ): ?AdmissionApplication {
        $nid = trim((string) ($nationalId ?? ''));
        $dob = trim((string) ($dateOfBirth ?? ''));

        if ($nid === '' || $dob === '') {
            return null;
        }

        return AdmissionApplication::query()
            ->where('academic_year_id', $academicYearId)
            ->where('form_payload->student->national_id', $nid)
            ->where('form_payload->student->date_of_birth', $dob)
            ->when(
                $excludeApplicationNumber !== null && $excludeApplicationNumber !== '',
                static fn ($q) => $q->where('application_number', '!=', $excludeApplicationNumber),
            )
            ->latest('id')
            ->first();
    }

    /**
     * Find an existing application by application number, student ID, national ID, phone, or email.
     */
    public function findForResume(string $identifier): ?AdmissionApplication
    {
        $needle = trim($identifier);
        if ($needle === '') {
            return null;
        }

        return AdmissionApplication::query()
            ->with(['applicationDocuments', 'requestedGradeLevel', 'educationalSystem', 'academicYear'])
            ->where(static function ($q) use ($needle): void {
                $q->where('application_number', $needle)
                    ->orWhere('contact_phone', $needle)
                    ->orWhere('contact_email', $needle)
                    ->orWhere('form_payload->student->national_id', $needle)
                    ->orWhereHas('student', static fn ($s) => $s->where('student_number', $needle));
            })
            ->latest('id')
            ->first();
    }

    /**
     * Submit a draft application after verifying consents and checking pending documents.
     *
     * @param  array<string, mixed>  $payload
     */
    public function submit(AdmissionApplication $application, array $payload, ?User $actor = null): AdmissionApplication
    {
        $settings = AdmissionFormSetting::singleton();
        $consents = (array) ($payload['consents'] ?? []);

        foreach (['data_collection', 'privacy', 'school_rules', 'photos'] as $key) {
            if (empty($consents[$key])) {
                throw ValidationException::withMessages([
                    "consents.{$key}" => __('All required declarations must be confirmed before submission.'),
                ]);
            }
        }

        // At least one parent email is required
        $fatherEmail = trim((string) ($payload['contacts']['father_email'] ?? ''));
        $motherEmail = trim((string) ($payload['contacts']['mother_email'] ?? ''));
        $guardianEmail = trim((string) ($payload['guardians'][0]['email'] ?? ''));
        if ($fatherEmail === '' && $motherEmail === '' && $guardianEmail === '') {
            throw ValidationException::withMessages([
                'contacts.father_email' => __('At least one parent or guardian email address is required.'),
            ]);
        }

        $missingRequiredDocs = $this->computeMissingRequiredDocuments($application, $payload, $settings);

        return DB::transaction(function () use ($application, $payload, $settings, $missingRequiredDocs, $actor): AdmissionApplication {
            $oldStatus = $application->status->value;
            $application->update([
                'contact_phone' => $this->extractPrimaryPhone($payload),
                'contact_email' => $this->extractPrimaryEmail($payload),
                'requested_grade_level_id' => ! empty($payload['requested_grade_level_id']) ? (int) $payload['requested_grade_level_id'] : $application->requested_grade_level_id,
                'educational_system_id' => ! empty($payload['educational_system_id']) ? (int) $payload['educational_system_id'] : $application->educational_system_id,
                'linked_sibling_student_id' => ! empty($payload['linked_sibling_student_id']) ? (int) $payload['linked_sibling_student_id'] : $application->linked_sibling_student_id,
                'status' => AdmissionApplicationStatus::Submitted,
                'submitted_at' => now(),
                'documents_pending' => $missingRequiredDocs !== [],
                'accepted_terms_version' => $settings->terms_version,
                'consents_accepted_at' => now(),
                'form_payload' => $payload,
            ]);

            AdmissionStatusHistory::query()->create([
                'admission_application_id' => $application->id,
                'old_status' => $oldStatus,
                'new_status' => AdmissionApplicationStatus::Submitted->value,
                'changed_by' => $actor?->id,
                'change_reason' => 'Application submitted.',
            ]);

            return $application->refresh();
        });
    }

    /**
     * Accept an application: generates a brand-new unrelated Student ID, creates the Student profile,
     * creates or reuses Guardian records (including sibling family link), and creates an unassigned Enrollment
     * ready for Class Distribution.
     */
    public function acceptAndMaterialize(AdmissionApplication $application, User $actor, ?string $reason = null): Student
    {
        return DB::transaction(function () use ($application, $actor, $reason): Student {
            $payload = $application->form_payload ?? [];
            $studentData = (array) ($payload['student'] ?? []);
            $addressData = (array) ($payload['address'] ?? []);
            $contactsData = (array) ($payload['contacts'] ?? []);
            $healthData = (array) ($payload['health'] ?? []);
            $servicesData = (array) ($payload['services'] ?? []);
            $prevSchoolData = (array) ($payload['previous_school'] ?? []);
            $guardiansList = (array) ($payload['guardians'] ?? []);
            $emergencyData = (array) ($payload['emergency_contact'] ?? []);

            $firstName = trim((string) ($studentData['first_name'] ?? ''));
            $fatherFullName = trim((string) ($studentData['father_full_name'] ?? ''));
            $lastName = trim((string) ($studentData['last_name'] ?? ''));
            if ($lastName === '' && $fatherFullName !== '') {
                $parts = preg_split('/\s+/', $fatherFullName) ?: [];
                $lastName = (string) end($parts);
            }

            $student = $application->student;
            if ($student === null) {
                $studentNumber = $this->generateStudentNumber();
                $student = Student::query()->create([
                    'student_number' => $studentNumber,
                    'first_name' => $firstName !== '' ? $firstName : 'Applicant',
                    'last_name' => $lastName,
                    'father_full_name' => $fatherFullName !== '' ? $fatherFullName : null,
                    'first_name_en' => $firstName !== '' ? $firstName : 'Applicant',
                    'last_name_en' => $lastName,
                    'first_name_ar' => $firstName !== '' ? $firstName : 'Applicant',
                    'last_name_ar' => $lastName,
                    'profile_photo_path' => $application->applicant_photo_path,
                    'date_of_birth' => $studentData['date_of_birth'] ?? null,
                    'gender' => $studentData['gender'] ?? null,
                    'nationality' => $studentData['nationality'] ?? 'Egyptian',
                    'religion' => $studentData['religion'] ?? null,
                    'blood_type' => $healthData['blood_type'] ?? null,
                    'second_language' => $studentData['second_language'] ?? null,
                    'enrollment_type' => $studentData['enrollment_type'] ?? 'new',
                    'place_of_birth' => $studentData['place_of_birth'] ?? null,
                    'identification_type' => 'national_id',
                    'identification_number' => $studentData['national_id'] ?? null,
                    'primary_phone' => $contactsData['father_phone'] ?? $contactsData['mother_phone'] ?? $application->contact_phone,
                    'personal_email' => $contactsData['student_email'] ?? null,
                    'country' => $addressData['country'] ?? 'Egypt',
                    'state_or_governorate' => $addressData['governorate'] ?? null,
                    'city' => $addressData['city'] ?? null,
                    'area' => $addressData['area'] ?? null,
                    'street_name' => $addressData['street_name'] ?? null,
                    'building_number' => $addressData['building_number'] ?? null,
                    'floor_number' => $addressData['floor_number'] ?? null,
                    'apartment_number' => $addressData['apartment_number'] ?? null,
                    'nearest_landmark' => $addressData['nearest_landmark'] ?? null,
                    'postal_code' => $addressData['postal_code'] ?? null,
                    'address' => implode(', ', array_filter([
                        $addressData['street_name'] ?? null,
                        $addressData['area'] ?? null,
                        $addressData['city'] ?? null,
                        $addressData['governorate'] ?? null,
                    ])),
                    'medical_allergies' => $healthData['allergies_or_chronic'] ?? null,
                    'has_chronic_conditions' => ! empty($healthData['allergies_or_chronic']),
                    'requires_special_support' => (bool) ($healthData['requires_special_support'] ?? false),
                    'special_support_summary' => $healthData['special_support_summary'] ?? null,
                    'wants_bus_service' => (bool) ($servicesData['wants_bus_service'] ?? false),
                    'bus_pickup_point' => $servicesData['bus_pickup_point'] ?? null,
                    'heard_about_school' => $servicesData['heard_about_school'] ?? null,
                    'status' => StudentStatus::Active,
                    'admission_application_id' => $application->id,
                    'admitted_at' => now(),
                    'created_by' => $actor->id,
                ]);
            } else {
                $student->update([
                    'student_number' => $student->student_number ?: $this->generateStudentNumber(),
                    'status' => StudentStatus::Active,
                    'admission_application_id' => $application->id,
                    'admitted_at' => now(),
                    'updated_by' => $actor->id,
                ]);
            }

            // Link sibling's existing guardians if sibling was linked
            if ($application->linked_sibling_student_id !== null) {
                $siblingLinks = StudentGuardian::query()
                    ->where('student_id', $application->linked_sibling_student_id)
                    ->get();

                foreach ($siblingLinks as $link) {
                    StudentGuardian::query()->firstOrCreate(
                        ['student_id' => $student->id, 'guardian_id' => $link->guardian_id],
                        [
                            'relationship_type' => $link->relationship_type,
                            'is_primary_contact' => $link->is_primary_contact,
                            'is_primary_communicator' => $link->is_primary_communicator ?? $link->is_primary_contact,
                            'is_financial_responsible' => $link->is_financial_responsible ?? $link->is_primary_contact,
                            'is_emergency_contact' => $link->is_emergency_contact,
                            'has_legal_custody' => $link->has_legal_custody,
                            'can_receive_school_communications' => true,
                            'effective_from' => now()->toDateString(),
                        ],
                    );
                }
            }

            // Create/link guardians from application form payload
            foreach ($guardiansList as $gData) {
                if (! is_array($gData)) {
                    continue;
                }
                $gName = trim((string) ($gData['full_four_part_name'] ?? $gData['first_name'] ?? ''));
                $gPhone = trim((string) ($gData['primary_phone'] ?? ''));
                if ($gName === '' && $gPhone === '') {
                    continue;
                }

                $parts = preg_split('/\s+/', $gName) ?: [];
                $gFirst = $gData['first_name'] ?? ($parts[0] ?? $gName);
                $gLast = $gData['last_name'] ?? (count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '');

                $guardian = $gPhone !== ''
                    ? Guardian::query()->where('primary_phone', $gPhone)->first()
                    : null;

                if ($guardian === null) {
                    $guardian = Guardian::query()->create([
                        'first_name' => $gFirst,
                        'last_name' => $gLast,
                        'full_four_part_name' => $gName,
                        'first_name_en' => $gFirst,
                        'last_name_en' => $gLast,
                        'first_name_ar' => $gFirst,
                        'last_name_ar' => $gLast,
                        'national_id' => $gData['national_id'] ?? null,
                        'nationality' => $gData['nationality'] ?? 'Egyptian',
                        'religion' => $gData['religion'] ?? null,
                        'marital_status' => $gData['marital_status'] ?? null,
                        'educational_qualification' => $gData['educational_qualification'] ?? null,
                        'occupation' => $gData['occupation'] ?? null,
                        'job_title' => $gData['job_title'] ?? null,
                        'workplace' => $gData['employer'] ?? null,
                        'company_name' => $gData['company_name'] ?? null,
                        'company_address' => $gData['company_address'] ?? null,
                        'primary_phone' => $gPhone !== '' ? $gPhone : 'N/A',
                        'secondary_phone' => $gData['secondary_phone'] ?? null,
                        'whatsapp_number' => $gData['whatsapp_number'] ?? null,
                        'landline_number' => $gData['landline_number'] ?? null,
                        'email' => $gData['email'] ?? null,
                        'same_address_as_student' => (bool) ($gData['same_address_as_student'] ?? true),
                        'address' => ! empty($gData['same_address_as_student']) ? $student->address : ($gData['address'] ?? null),
                        'is_deceased' => (bool) ($gData['is_deceased'] ?? false),
                    ]);
                }

                StudentGuardian::query()->updateOrCreate(
                    ['student_id' => $student->id, 'guardian_id' => $guardian->id],
                    [
                        'relationship_type' => $gData['relationship_type'] ?? 'guardian',
                        'is_primary_contact' => (bool) ($gData['is_primary_communicator'] ?? false),
                        'is_primary_communicator' => (bool) ($gData['is_primary_communicator'] ?? false),
                        'is_financial_responsible' => (bool) ($gData['is_financial_responsible'] ?? false),
                        'has_legal_custody' => true,
                        'can_receive_school_communications' => true,
                        'effective_from' => now()->toDateString(),
                    ],
                );
            }

            // Emergency Contact
            if (! empty($emergencyData['contact_name']) && ! empty($emergencyData['primary_phone'])) {
                StudentEmergencyContact::query()->firstOrCreate(
                    ['student_id' => $student->id, 'primary_phone' => (string) $emergencyData['primary_phone']],
                    [
                        'contact_name' => (string) $emergencyData['contact_name'],
                        'relationship' => (string) ($emergencyData['relationship'] ?? 'Relative'),
                        'priority_order' => 1,
                        'status' => 'active',
                    ],
                );
            }

            // Previous School
            if (! empty($prevSchoolData['school_name'])) {
                StudentPreviousSchool::query()->firstOrCreate(
                    ['student_id' => $student->id, 'school_name' => (string) $prevSchoolData['school_name']],
                    [
                        'school_type' => $prevSchoolData['school_type'] ?? null,
                        'last_grade_name' => $prevSchoolData['last_grade_name'] ?? null,
                        'last_academic_year' => $prevSchoolData['last_academic_year'] ?? null,
                        'leaving_reason' => $prevSchoolData['leaving_reason'] ?? null,
                    ],
                );
            }

            // Create unassigned annual Enrollment for Class Distribution
            if ($application->requested_grade_level_id !== null) {
                $existingEnroll = StudentEnrollment::query()
                    ->where('student_id', $student->id)
                    ->where('academic_year_id', $application->academic_year_id)
                    ->first();

                if ($existingEnroll === null) {
                    $enrSeq = (int) StudentEnrollment::query()->max('id') + 1;
                    StudentEnrollment::query()->create([
                        'student_id' => $student->id,
                        'academic_year_id' => $application->academic_year_id,
                        'branch_id' => $application->branch_id,
                        'grade_level_id' => $application->requested_grade_level_id,
                        'school_class_id' => null, // assigned later in Class Distribution
                        'admission_application_id' => $application->id,
                        'enrollment_number' => sprintf('ENR-%s-%04d', now()->format('Y'), $enrSeq),
                        'enrollment_source' => 'admission',
                        'enrollment_date' => now()->toDateString(),
                        'start_date' => now()->toDateString(),
                        'enrollment_status' => EnrollmentStatus::Active,
                        'created_by' => $actor->id,
                    ]);
                }
            }

            $settings = AdmissionFormSetting::singleton();
            $missingDocs = $this->computeMissingRequiredDocuments($application, $payload, $settings);

            $oldStatus = $application->status->value;
            $application->update([
                'student_id' => $student->id,
                'status' => AdmissionApplicationStatus::Accepted,
                'documents_pending' => $missingDocs !== [],
            ]);

            AdmissionDecision::query()->create([
                'admission_application_id' => $application->id,
                'decision' => 'accepted',
                'decision_date' => now()->toDateString(),
                'reviewed_by' => $actor->id,
                'reason' => $reason ?? 'Application accepted and student ID generated.',
            ]);

            AdmissionStatusHistory::query()->create([
                'admission_application_id' => $application->id,
                'old_status' => $oldStatus,
                'new_status' => AdmissionApplicationStatus::Accepted->value,
                'changed_by' => $actor->id,
                'change_reason' => $reason ?? 'Accepted and student profile created.',
            ]);

            StudentStatusHistory::query()->create([
                'student_id' => $student->id,
                'old_status' => 'prospective',
                'new_status' => StudentStatus::Active->value,
                'changed_by' => $actor->id,
                'reason' => "Admitted via application {$application->application_number}",
            ]);

            return $student;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<string>
     */
    public function computeMissingRequiredDocuments(
        AdmissionApplication $application,
        array $payload,
        AdmissionFormSetting $settings,
    ): array {
        $uploadedCodes = $application->applicationDocuments()->pluck('document_code')->all();
        $isTransfer = (($payload['student']['enrollment_type'] ?? 'new') === 'transfer');
        $hasSpecialNeeds = (bool) ($payload['health']['requires_special_support'] ?? false)
            || ! empty($payload['health']['allergies_or_chronic']);
        $guardians = (array) ($payload['guardians'] ?? []);
        $hasDeceased = false;
        $hasNonParent = false;
        foreach ($guardians as $g) {
            if (is_array($g)) {
                if (! empty($g['is_deceased'])) {
                    $hasDeceased = true;
                }
                if (! in_array($g['relationship_type'] ?? '', ['father', 'mother', 'grandfather', 'grandmother', ''], true)) {
                    $hasNonParent = true;
                }
            }
        }
        $hasSibling = ! empty($payload['linked_sibling_student_id']) || ! empty($payload['siblings']['has_siblings']);

        $missing = [];
        foreach (($settings->configured_documents ?? []) as $doc) {
            if (empty($doc['enabled']) || empty($doc['is_required'])) {
                continue;
            }
            $cond = (string) ($doc['condition'] ?? 'always');
            $applies = match ($cond) {
                'always' => true,
                'transfer' => $isTransfer,
                'special_needs' => $hasSpecialNeeds,
                'deceased_parent' => $hasDeceased,
                'non_parent_guardian' => $hasNonParent,
                'has_sibling' => $hasSibling,
                default => false,
            };
            if ($applies && ! in_array($doc['code'], $uploadedCodes, true)) {
                $missing[] = (string) $doc['code'];
            }
        }

        return $missing;
    }

    /** @param  array<string, mixed>  $payload */
    private function extractPrimaryPhone(array $payload): ?string
    {
        $candidates = [
            $payload['contacts']['father_phone'] ?? null,
            $payload['contacts']['mother_phone'] ?? null,
            $payload['guardians'][0]['primary_phone'] ?? null,
        ];
        foreach ($candidates as $c) {
            if (is_string($c) && trim($c) !== '') {
                return trim($c);
            }
        }

        return null;
    }

    /** @param  array<string, mixed>  $payload */
    private function extractPrimaryEmail(array $payload): ?string
    {
        $candidates = [
            $payload['contacts']['father_email'] ?? null,
            $payload['contacts']['mother_email'] ?? null,
            $payload['guardians'][0]['email'] ?? null,
        ];
        foreach ($candidates as $c) {
            if (is_string($c) && trim($c) !== '') {
                return trim($c);
            }
        }

        return null;
    }
}
