<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolDepartment;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\StudentAffairs\Enums\CaseStatus;
use App\Modules\StudentAffairs\Enums\CertificateStatus;
use App\Modules\StudentAffairs\Enums\DisciplinaryStatus;
use App\Modules\StudentAffairs\Enums\IncidentStatus;
use App\Modules\StudentAffairs\Enums\NoteVisibility;
use App\Modules\StudentAffairs\Enums\RequestStatus;
use App\Modules\StudentAffairs\Enums\SummonsStatus;
use App\Modules\StudentAffairs\Models\BehavioralIncident;
use App\Modules\StudentAffairs\Models\BehavioralIncidentCategory;
use App\Modules\StudentAffairs\Models\DisciplinaryAction;
use App\Modules\StudentAffairs\Models\DisciplinaryActionReview;
use App\Modules\StudentAffairs\Models\DisciplinaryActionType;
use App\Modules\StudentAffairs\Models\FollowUpAction;
use App\Modules\StudentAffairs\Models\ParentDay;
use App\Modules\StudentAffairs\Models\ParentDaySlot;
use App\Modules\StudentAffairs\Models\ParentMeeting;
use App\Modules\StudentAffairs\Models\ParentSummons;
use App\Modules\StudentAffairs\Models\StudentAffairsCase;
use App\Modules\StudentAffairs\Models\StudentAffairsCaseType;
use App\Modules\StudentAffairs\Models\StudentAffairsCaseUpdate;
use App\Modules\StudentAffairs\Models\StudentAffairsNote;
use App\Modules\StudentAffairs\Models\StudentAffairsSetting;
use App\Modules\StudentAffairs\Models\StudentCertificate;
use App\Modules\StudentAffairs\Models\StudentCertificateTemplate;
use App\Modules\StudentAffairs\Models\StudentCertificateType;
use App\Modules\StudentAffairs\Models\StudentRequest;
use App\Modules\StudentAffairs\Models\StudentRequestStatusHistory;
use App\Modules\StudentAffairs\Models\StudentRequestType;
use App\Modules\StudentAffairs\Models\StudentTransferCase;
use App\Modules\StudentAffairs\Models\StudentWithdrawalCase;
use App\Modules\StudentAffairs\Models\StudentWithdrawalClearanceItem;
use App\Modules\StudentAffairs\Models\SummonsStatusHistory;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DemoStudentAffairsSeeder extends Seeder
{
    public function run(): void
    {
        $affairsUser = User::query()->where('username', 'affairs.officer')->first();
        $principalUser = User::query()->where('username', 'principal')->first();
        $floorSupUser = User::query()->where('username', 'floor.sup')->first();
        $affairsStaff = StaffProfile::query()->where('employee_number', 'EMP-0004')->first();
        $floorSupStaff = StaffProfile::query()->where('employee_number', 'EMP-0006')->first();

        $students = Student::query()->whereIn('student_number', [
            'STU-2026-0001', 'STU-2026-0002', 'STU-2026-0003', 'STU-2026-0004',
            'STU-2026-0005', 'STU-2026-0011', 'STU-2026-0013', 'STU-2026-0019',
        ])->get()->keyBy('student_number');

        $enrollments = StudentEnrollment::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        $guardianHassan = Guardian::query()->where('primary_phone', '+20 100 300 0001')->firstOrFail();
        $guardianKhalil = Guardian::query()->where('primary_phone', '+20 100 300 0003')->firstOrFail();
        $guardianFarid = Guardian::query()->where('primary_phone', '+20 100 300 0005')->firstOrFail();

        $caseTypes = StudentAffairsCaseType::query()->get()->keyBy('code');
        $incidentCats = BehavioralIncidentCategory::query()->get()->keyBy('code');
        $actionTypes = DisciplinaryActionType::query()->get()->keyBy('code');
        $requestTypes = StudentRequestType::query()->get()->keyBy('code');
        $certTypes = StudentCertificateType::query()->get()->keyBy('code');
        $schoolDepts = SchoolDepartment::query()->get()->keyBy('code');
        $eastBranch = Branch::query()->where('code', 'EAST')->firstOrFail();
        $g7bClass = SchoolClass::query()->where('code', 'G7-B')->first();

        // 1. Settings Singleton
        StudentAffairsSetting::query()->updateOrCreate(
            ['singleton_key' => 1],
            [
                'summons_approval_required' => false,
                'guardian_reschedule_allowed' => true,
                'guardian_can_submit_requests' => true,
                'default_appointment_duration_minutes' => 30,
                'overdue_grace_hours' => 24,
                'repeated_no_show_threshold' => 2,
                'restricted_incident_default' => false,
                'document_language_policy' => 'both',
            ],
        );

        // 2. Student Affairs Cases
        $youssef = $students['STU-2026-0001'];
        $salma = $students['STU-2026-0002'];
        $adam = $students['STU-2026-0003'];
        $ziad = $students['STU-2026-0005'];
        $karim = $students['STU-2026-0011'];
        $rami = $students['STU-2026-0019'];

        $case1 = StudentAffairsCase::query()->updateOrCreate(
            ['case_number' => 'CASE-2026-0001'],
            [
                'student_id' => $youssef->id,
                'student_enrollment_id' => $enrollments[$youssef->id]->id ?? null,
                'case_type_id' => $caseTypes['ACADEMIC_FOLLOWUP']->id,
                'title' => 'Midterm Mathematics Support Plan',
                'description' => 'Student showed a drop in Quiz 2 scores; coordinated peer tutoring and parent follow-up.',
                'priority' => 'high',
                'assigned_to_staff_id' => $affairsStaff?->id,
                'opened_by' => $affairsUser?->id,
                'opened_at' => now()->subDays(12),
                'due_date' => now()->addDays(5)->toDateString(),
                'status' => CaseStatus::InProgress,
            ],
        );

        $case2 = StudentAffairsCase::query()->updateOrCreate(
            ['case_number' => 'CASE-2026-0002'],
            [
                'student_id' => $adam->id,
                'student_enrollment_id' => $enrollments[$adam->id]->id ?? null,
                'case_type_id' => $caseTypes['BEHAVIORAL_CASE']->id,
                'title' => 'Repeated Classroom Disruption Follow-Up',
                'description' => 'Follow-up behavioral coaching after two classroom disruption reports in November.',
                'priority' => 'urgent',
                'assigned_to_staff_id' => $floorSupStaff?->id,
                'opened_by' => $floorSupUser?->id,
                'opened_at' => now()->subDays(9),
                'due_date' => now()->addDays(3)->toDateString(),
                'status' => CaseStatus::UnderReview,
            ],
        );

        $case3 = StudentAffairsCase::query()->updateOrCreate(
            ['case_number' => 'CASE-2026-0003'],
            [
                'student_id' => $salma->id,
                'student_enrollment_id' => $enrollments[$salma->id]->id ?? null,
                'case_type_id' => $caseTypes['SOCIAL_COUNSELING']->id,
                'title' => 'New Section Transition Check-In',
                'description' => 'Routine counselor check-in after settling into Grade 7-B; student adapted smoothly.',
                'priority' => 'low',
                'assigned_to_staff_id' => $affairsStaff?->id,
                'opened_by' => $affairsUser?->id,
                'opened_at' => now()->subDays(25),
                'status' => CaseStatus::Closed,
                'resolution' => 'Positive adjustment confirmed by homeroom teacher and guardian.',
                'closed_by' => $affairsUser?->id,
                'closed_at' => now()->subDays(10),
            ],
        );

        if (StudentAffairsCaseUpdate::query()->where('student_affairs_case_id', $case1->id)->count() === 0) {
            StudentAffairsCaseUpdate::query()->create([
                'student_affairs_case_id' => $case1->id,
                'old_status' => 'open',
                'new_status' => 'in_progress',
                'note' => 'Met with Math teacher Ahmed El-Sayed; assigned weekly practice sheet.',
                'created_by' => $affairsUser?->id,
            ]);
        }

        // 3. Student Affairs Notes (all visibility levels)
        StudentAffairsNote::query()->updateOrCreate(
            ['student_id' => $youssef->id, 'title' => 'Positive Science Fair Participation'],
            [
                'student_enrollment_id' => $enrollments[$youssef->id]->id ?? null,
                'related_case_id' => $case1->id,
                'record_type' => 'academic',
                'description' => 'Student volunteered to lead the Grade 7-A robotics prototype presentation.',
                'record_date' => now()->subDays(6)->toDateString(),
                'visibility_level' => NoteVisibility::GeneralInternal,
                'created_by' => $affairsUser?->id,
            ],
        );
        StudentAffairsNote::query()->updateOrCreate(
            ['student_id' => $adam->id, 'title' => 'Confidential Counselor Assessment'],
            [
                'student_enrollment_id' => $enrollments[$adam->id]->id ?? null,
                'related_case_id' => $case2->id,
                'record_type' => 'counseling',
                'description' => 'Restricted counseling observation regarding peer dynamics and seating arrangement.',
                'record_date' => now()->subDays(5)->toDateString(),
                'visibility_level' => NoteVisibility::Restricted,
                'created_by' => $affairsUser?->id,
            ],
        );
        StudentAffairsNote::query()->updateOrCreate(
            ['student_id' => $karim->id, 'title' => 'Family Circumstance Sensitivity Note'],
            [
                'student_enrollment_id' => $enrollments[$karim->id]->id ?? null,
                'record_type' => 'welfare',
                'description' => 'Highly restricted administrative note for Principal & Student Affairs leadership only.',
                'record_date' => now()->subDays(14)->toDateString(),
                'visibility_level' => NoteVisibility::HighlyRestricted,
                'created_by' => $principalUser?->id,
            ],
        );

        // 4. Behavioral Incidents + Involved Students
        $inc1 = BehavioralIncident::query()->updateOrCreate(
            ['incident_number' => 'INC-2026-0001'],
            [
                'incident_category_id' => $incidentCats['DISRUPTIVE_BEHAVIOR']->id,
                'incident_type_text' => 'Repeated Classroom Interruption',
                'incident_date' => now()->subDays(8)->toDateString(),
                'incident_time' => '10:55:00',
                'location' => 'Room 201 (Prep Wing)',
                'description' => 'Repeated interruption of Science lesson despite two verbal reminders.',
                'reported_by' => $floorSupUser?->id,
                'reported_at' => now()->subDays(8),
                'severity' => 'medium',
                'initial_action_taken' => 'Moved to front desk and logged floor supervisor report.',
                'status' => IncidentStatus::PendingDecision,
                'is_restricted' => false,
                'related_case_id' => $case2->id,
            ],
        );
        DB::table('behavioral_incident_students')->updateOrInsert(
            ['behavioral_incident_id' => $inc1->id, 'student_id' => $adam->id],
            ['student_enrollment_id' => $enrollments[$adam->id]->id ?? null, 'involvement_type' => 'primary', 'review_status' => 'reviewed', 'created_at' => now(), 'updated_at' => now()],
        );

        $inc2 = BehavioralIncident::query()->updateOrCreate(
            ['incident_number' => 'INC-2026-0002'],
            [
                'incident_category_id' => $incidentCats['STUDENT_CONFLICT']->id,
                'incident_type_text' => 'Recess Verbal Argument',
                'incident_date' => now()->subDays(15)->toDateString(),
                'incident_time' => '10:30:00',
                'location' => 'Main Courtyard',
                'description' => 'Verbal argument during morning recess resolved with supervisor mediation.',
                'reported_by' => $floorSupUser?->id,
                'reported_at' => now()->subDays(15),
                'severity' => 'low',
                'initial_action_taken' => 'Mediation session held; both students apologized.',
                'status' => IncidentStatus::Resolved,
                'is_restricted' => false,
            ],
        );
        DB::table('behavioral_incident_students')->updateOrInsert(
            ['behavioral_incident_id' => $inc2->id, 'student_id' => $ziad->id],
            ['student_enrollment_id' => $enrollments[$ziad->id]->id ?? null, 'involvement_type' => 'involved', 'review_status' => 'resolved', 'created_at' => now(), 'updated_at' => now()],
        );

        // 5. Disciplinary Actions & Review
        $action1 = DisciplinaryAction::query()->updateOrCreate(
            ['student_id' => $adam->id, 'behavioral_incident_id' => $inc1->id],
            [
                'student_enrollment_id' => $enrollments[$adam->id]->id ?? null,
                'action_type_id' => $actionTypes['WRITTEN_WARNING']->id,
                'action_date' => now()->subDays(6)->toDateString(),
                'description' => 'First formal written warning issued with weekly behavior card monitoring.',
                'reason' => 'Repeated classroom disruption in Grade 7-A.',
                'effective_from' => now()->subDays(6)->toDateString(),
                'effective_to' => now()->addDays(14)->toDateString(),
                'approved_by' => $principalUser?->id,
                'recorded_by' => $affairsUser?->id,
                'review_date' => now()->addDays(14)->toDateString(),
                'status' => DisciplinaryStatus::Active,
            ],
        );

        DisciplinaryActionReview::query()->updateOrCreate(
            ['disciplinary_action_id' => $action1->id, 'request_date' => now()->subDays(3)->toDateString()],
            [
                'requested_by' => $affairsUser?->id,
                'reason' => 'Scheduled midpoint review to assess improvement.',
                'reviewed_by' => $principalUser?->id,
                'review_date' => now()->subDays(1)->toDateString(),
                'outcome' => 'upheld_with_monitoring',
                'review_notes' => 'Noticeable improvement over last 4 days; continue card until end of week.',
            ],
        );

        // 6. Parent Summons (including active summons for parent.hassan to test /guardian/summons!)
        $sum1 = ParentSummons::query()->updateOrCreate(
            ['summons_number' => 'SUM-2026-0001'],
            [
                'student_id' => $youssef->id,
                'student_enrollment_id' => $enrollments[$youssef->id]->id ?? null,
                'related_case_id' => $case1->id,
                'summons_reason' => 'Academic Progress Review — Mathematics Support Plan',
                'priority' => 'high',
                'description' => 'Inviting guardian to discuss midterm math support plan and weekly study schedule.',
                'scheduled_date' => now()->addDays(4)->toDateString(),
                'scheduled_time' => '11:00:00',
                'location' => 'Student Affairs Office — Room 105',
                'instructions_to_guardian' => 'Please bring Youssef’s midterm quiz folder and sign in at Gate 1 reception.',
                'issued_by' => $affairsUser?->id,
                'requested_by' => $affairsUser?->id,
                'approved_by' => $principalUser?->id,
                'contact_method' => 'portal_and_phone',
                'delivery_status' => 'sent',
                'sent_at' => now()->subDays(2),
                'summons_status' => SummonsStatus::Sent,
            ],
        );
        DB::table('parent_summons_guardians')->updateOrInsert(
            ['parent_summons_id' => $sum1->id, 'guardian_id' => $guardianHassan->id],
            ['delivery_method' => 'portal_and_phone', 'delivery_status' => 'sent', 'attendance_status' => 'pending', 'created_at' => now(), 'updated_at' => now()],
        );

        $sum2 = ParentSummons::query()->updateOrCreate(
            ['summons_number' => 'SUM-2026-0002'],
            [
                'student_id' => $salma->id,
                'student_enrollment_id' => $enrollments[$salma->id]->id ?? null,
                'related_case_id' => $case3->id,
                'summons_reason' => 'Section Transition & Honors Recognition Meeting',
                'priority' => 'normal',
                'description' => 'Brief congratulatory and progress alignment meeting with homeroom teacher.',
                'scheduled_date' => now()->subDays(12)->toDateString(),
                'scheduled_time' => '10:00:00',
                'location' => 'Principal Conference Room',
                'issued_by' => $affairsUser?->id,
                'approved_by' => $principalUser?->id,
                'contact_method' => 'phone_call',
                'delivery_status' => 'acknowledged',
                'sent_at' => now()->subDays(16),
                'acknowledged_at' => now()->subDays(15),
                'summons_status' => SummonsStatus::Attended,
            ],
        );
        DB::table('parent_summons_guardians')->updateOrInsert(
            ['parent_summons_id' => $sum2->id, 'guardian_id' => $guardianHassan->id],
            ['delivery_method' => 'phone_call', 'delivery_status' => 'acknowledged', 'acknowledged_at' => now()->subDays(15), 'attendance_status' => 'attended', 'created_at' => now(), 'updated_at' => now()],
        );

        $sum3 = ParentSummons::query()->updateOrCreate(
            ['summons_number' => 'SUM-2026-0003'],
            [
                'student_id' => $adam->id,
                'student_enrollment_id' => $enrollments[$adam->id]->id ?? null,
                'related_case_id' => $case2->id,
                'behavioral_incident_id' => $inc1->id,
                'summons_reason' => 'Mandatory Behavioral Conference',
                'priority' => 'urgent',
                'description' => 'Guardian attendance required to co-sign Grade 7 behavioral improvement plan.',
                'scheduled_date' => now()->addDays(2)->toDateString(),
                'scheduled_time' => '09:30:00',
                'location' => 'Student Affairs Office — Room 105',
                'issued_by' => $affairsUser?->id,
                'approved_by' => $principalUser?->id,
                'contact_method' => 'phone_call',
                'delivery_status' => 'acknowledged',
                'sent_at' => now()->subDays(3),
                'acknowledged_at' => now()->subDays(2),
                'summons_status' => SummonsStatus::Acknowledged,
            ],
        );
        DB::table('parent_summons_guardians')->updateOrInsert(
            ['parent_summons_id' => $sum3->id, 'guardian_id' => $guardianKhalil->id],
            ['delivery_method' => 'phone_call', 'delivery_status' => 'acknowledged', 'acknowledged_at' => now()->subDays(2), 'attendance_status' => 'pending', 'created_at' => now(), 'updated_at' => now()],
        );

        if (SummonsStatusHistory::query()->where('parent_summons_id', $sum1->id)->count() === 0) {
            SummonsStatusHistory::query()->create([
                'parent_summons_id' => $sum1->id,
                'old_status' => 'scheduled',
                'new_status' => 'sent',
                'changed_by' => $affairsUser?->id,
                'reason' => 'Summons dispatched to guardian portal and phone.',
            ]);
        }

        // 7. Parent Meetings
        ParentMeeting::query()->updateOrCreate(
            ['meeting_number' => 'MTG-2026-0001'],
            [
                'student_id' => $salma->id,
                'guardian_id' => $guardianHassan->id,
                'related_summons_id' => $sum2->id,
                'related_case_id' => $case3->id,
                'meeting_date' => now()->subDays(12)->toDateString(),
                'meeting_time' => '10:00:00',
                'meeting_location' => 'Principal Conference Room',
                'organizer_staff_id' => $affairsStaff?->id,
                'attendees' => 'Eng. Hassan El-Shazly, Sarah Mansour (Homeroom), Tarek Soliman',
                'meeting_purpose' => 'Confirm smooth section transition and academic goals.',
                'discussion_summary' => 'Salma is excelling in English and Science and participates actively in class.',
                'agreed_actions' => 'Enroll Salma in the upcoming Science & Robotics Fair team.',
                'status' => 'completed',
                'created_by' => $affairsUser?->id,
            ],
        );

        ParentMeeting::query()->updateOrCreate(
            ['meeting_number' => 'MTG-2026-0002'],
            [
                'student_id' => $adam->id,
                'guardian_id' => $guardianKhalil->id,
                'related_summons_id' => $sum3->id,
                'related_case_id' => $case2->id,
                'meeting_date' => now()->addDays(2)->toDateString(),
                'meeting_time' => '09:30:00',
                'meeting_location' => 'Student Affairs Office — Room 105',
                'organizer_staff_id' => $affairsStaff?->id,
                'attendees' => 'Mohamed Khalil, Mahmoud Hassan (Floor Supervisor), Tarek Soliman',
                'meeting_purpose' => 'Review behavioral improvement plan and weekly progress card.',
                'status' => 'scheduled',
                'created_by' => $affairsUser?->id,
            ],
        );

        // 8. Student Requests
        $req1 = StudentRequest::query()->updateOrCreate(
            ['request_number' => 'REQ-2026-0001'],
            [
                'student_id' => $youssef->id,
                'student_enrollment_id' => $enrollments[$youssef->id]->id ?? null,
                'requester_type' => 'guardian',
                'requester_reference' => 'Eng. Hassan El-Shazly',
                'request_type_id' => $requestTypes['ENROLLMENT_CERT']->id,
                'request_date' => now()->subDays(5)->toDateString(),
                'description' => 'Official bilingual enrollment certificate needed for sports club registration.',
                'assigned_to_staff_id' => $affairsStaff?->id,
                'priority' => 'normal',
                'status' => RequestStatus::Completed,
                'resolution' => 'Issued Certificate CERT-2026-0001.',
                'completed_at' => now()->subDays(3),
                'created_by' => $affairsUser?->id,
            ],
        );

        StudentRequest::query()->updateOrCreate(
            ['request_number' => 'REQ-2026-0002'],
            [
                'student_id' => $ziad->id,
                'student_enrollment_id' => $enrollments[$ziad->id]->id ?? null,
                'requester_type' => 'guardian',
                'requester_reference' => 'Sherif Farid',
                'request_type_id' => $requestTypes['DATA_CORRECTION']->id,
                'request_date' => now()->subDays(2)->toDateString(),
                'description' => 'Update secondary residential address and guardian secondary phone number.',
                'assigned_to_staff_id' => $affairsStaff?->id,
                'priority' => 'normal',
                'status' => RequestStatus::UnderReview,
                'created_by' => $affairsUser?->id,
            ],
        );

        if (StudentRequestStatusHistory::query()->where('student_request_id', $req1->id)->count() === 0) {
            StudentRequestStatusHistory::query()->create([
                'student_request_id' => $req1->id,
                'old_status' => 'submitted',
                'new_status' => 'completed',
                'changed_by' => $affairsUser?->id,
                'reason' => 'Enrollment certificate generated and handed to guardian.',
            ]);
        }

        // 9. Student Certificates
        $enrCertType = $certTypes['ENROLLMENT_CERTIFICATE'];
        $enrTemplate = StudentCertificateTemplate::query()->where('certificate_type_id', $enrCertType->id)->first();
        StudentCertificate::query()->updateOrCreate(
            ['certificate_number' => 'CERT-2026-0001'],
            [
                'student_id' => $youssef->id,
                'student_enrollment_id' => $enrollments[$youssef->id]->id ?? null,
                'certificate_type_id' => $enrCertType->id,
                'template_id' => $enrTemplate?->id,
                'issue_date' => now()->subDays(3)->toDateString(),
                'issued_by' => $affairsUser?->id,
                'recipient' => 'Wadi Degla Sporting Club',
                'purpose' => 'Athletic membership verification',
                'rendered_snapshot_en' => 'This is to certify that Youssef El-Shazly (Student No: STU-2026-0001) is officially enrolled at Al-Noor International Academy — Main Campus for Academic Year 2026-2027 in Grade 7 (Grade 7 - Section A).',
                'rendered_snapshot_ar' => 'تشهد أكاديمية النور الدولية — الفرع الرئيسي بأن الطالب يوسف الشاذلي (الرقم الطلابي: STU-2026-0001) مقيد رسمياً للعام الدراسي 2026-2027 في الصف الأول الإعدادي (فصل أ).',
                'status' => CertificateStatus::Issued,
            ],
        );

        $conductType = $certTypes['GOOD_CONDUCT'];
        $conductTemplate = StudentCertificateTemplate::query()->where('certificate_type_id', $conductType->id)->first();
        StudentCertificate::query()->updateOrCreate(
            ['certificate_number' => 'CERT-2026-0002'],
            [
                'student_id' => $salma->id,
                'student_enrollment_id' => $enrollments[$salma->id]->id ?? null,
                'certificate_type_id' => $conductType->id,
                'template_id' => $conductTemplate?->id,
                'issue_date' => now()->toDateString(),
                'issued_by' => $affairsUser?->id,
                'recipient' => 'To Whom It May Concern',
                'purpose' => 'Student leadership award nomination',
                'rendered_snapshot_en' => 'Al-Noor International Academy certifies that Salma El-Shazly (STU-2026-0002) demonstrated exemplary conduct during Academic Year 2026-2027.',
                'rendered_snapshot_ar' => 'تشهد أكاديمية النور الدولية بأن الطالبة سلمى الشاذلي (STU-2026-0002) حسنة السير والسلوك خلال العام الدراسي 2026-2027.',
                'status' => CertificateStatus::Generated,
            ],
        );

        // 10. Transfer & Withdrawal Cases
        if (isset($enrollments[$ziad->id])) {
            StudentTransferCase::query()->updateOrCreate(
                ['case_number' => 'TRF-2026-0001'],
                [
                    'student_id' => $ziad->id,
                    'student_enrollment_id' => $enrollments[$ziad->id]->id,
                    'transfer_type' => 'branch_transfer',
                    'requested_by' => $affairsUser?->id,
                    'reason' => 'Guardian requested transfer to East Campus for Term 2.',
                    'destination_branch_id' => $eastBranch->id,
                    'destination_school_class_id' => $g7bClass?->id,
                    'assigned_to_staff_id' => $affairsStaff?->id,
                    'administrative_status' => 'under_review',
                ],
            );
        }

        if (isset($enrollments[$rami->id])) {
            $wdCase = StudentWithdrawalCase::query()->updateOrCreate(
                ['case_number' => 'WDR-2026-0001'],
                [
                    'student_id' => $rami->id,
                    'student_enrollment_id' => $enrollments[$rami->id]->id,
                    'requested_by' => $affairsUser?->id,
                    'request_date' => '2026-11-15',
                    'effective_withdrawal_date' => '2026-11-30',
                    'withdrawal_reason' => 'Family relocating abroad.',
                    'destination_school' => 'Dubai International Academy',
                    'administrative_status' => 'completed',
                    'approved_by' => $principalUser?->id,
                    'approved_at' => now()->subDays(25),
                    'completed_at' => now()->subDays(21),
                ],
            );

            foreach ([
                ['type' => 'library_clearance', 'dept' => 'DEPT-ACAD', 'status' => 'cleared'],
                ['type' => 'student_affairs_file', 'dept' => 'DEPT-STAF', 'status' => 'cleared'],
                ['type' => 'finance_clearance', 'dept' => 'DEPT-EXEC', 'status' => 'cleared'],
            ] as $ci) {
                StudentWithdrawalClearanceItem::query()->updateOrCreate(
                    ['withdrawal_case_id' => $wdCase->id, 'clearance_type' => $ci['type']],
                    [
                        'assigned_department_id' => $schoolDepts[$ci['dept']]->id ?? null,
                        'responsible_staff_id' => $affairsStaff?->id,
                        'status' => $ci['status'],
                        'reviewed_by' => $affairsUser?->id,
                        'reviewed_at' => now()->subDays(22),
                    ],
                );
            }
        }

        // 11. Follow-Up Actions (including 1 overdue, 2 open/in_progress, 1 completed)
        $followUps = [
            ['student' => $youssef, 'type' => 'case', 'id' => $case1->id, 'title' => 'Verify Week 2 Math Tutoring Attendance', 'due' => now()->subDays(1)->toDateString(), 'priority' => 'high', 'status' => 'open', 'assignee' => $affairsUser?->id],
            ['student' => $adam, 'type' => 'summons', 'id' => $sum3->id, 'title' => 'Prepare Behavior Improvement Contract for Parent Meeting', 'due' => now()->addDays(1)->toDateString(), 'priority' => 'urgent', 'status' => 'in_progress', 'assignee' => $floorSupUser?->id],
            ['student' => $salma, 'type' => 'meeting', 'id' => null, 'title' => 'Confirm Science Fair Team Enrollment', 'due' => now()->subDays(5)->toDateString(), 'priority' => 'normal', 'status' => 'completed', 'assignee' => $affairsUser?->id],
        ];

        foreach ($followUps as $fu) {
            FollowUpAction::query()->updateOrCreate(
                ['student_id' => $fu['student']->id, 'title' => $fu['title']],
                [
                    'related_type' => $fu['type'],
                    'related_id' => $fu['id'],
                    'description' => 'Tracked follow-up task for student affairs coordination.',
                    'assigned_to_user_id' => $fu['assignee'],
                    'due_date' => $fu['due'],
                    'priority' => $fu['priority'],
                    'status' => $fu['status'],
                    'completed_at' => $fu['status'] === 'completed' ? now()->subDays(4) : null,
                    'completion_note' => $fu['status'] === 'completed' ? 'Completed and verified.' : null,
                    'created_by' => $affairsUser?->id,
                ],
            );
        }

        // 12. Parent Day + Bookable Teacher Slots
        $currentYearId = AcademicYear::query()->where('is_current', true)->value('id');
        $mainBranchId = Branch::query()->where('code', 'MAIN')->value('id');
        if ($currentYearId !== null) {
            $pDay = ParentDay::query()->updateOrCreate(
                ['title_en' => 'Monthly Parent Day — December', 'academic_year_id' => $currentYearId],
                [
                    'branch_id' => $mainBranchId,
                    'title_ar' => 'يوم أولياء الأمور الشهري — ديسمبر',
                    'event_date' => now()->addDays(6)->toDateString(),
                    'start_time' => '09:00:00',
                    'end_time' => '12:00:00',
                    'slot_duration_minutes' => 15,
                    'location' => 'Main Campus Classrooms',
                    'description' => 'Meet subject and homeroom teachers to follow up on Term 1 academic progress.',
                    'status' => 'published',
                    'notified_at' => now()->subDays(2),
                    'created_by' => $affairsUser?->id,
                ],
            );

            if (ParentDaySlot::query()->where('parent_day_id', $pDay->id)->count() === 0) {
                $teachers = TeacherProfile::query()->limit(4)->get();
                foreach ($teachers as $tIdx => $teacher) {
                    foreach ([['09:00:00', '09:15:00'], ['09:15:00', '09:30:00'], ['09:30:00', '09:45:00']] as $wIdx => $w) {
                        ParentDaySlot::query()->create([
                            'parent_day_id' => $pDay->id,
                            'teacher_profile_id' => $teacher->id,
                            'student_id' => ($tIdx === 0 && $wIdx === 0) ? $youssef->id : null,
                            'guardian_id' => ($tIdx === 0 && $wIdx === 0) ? $guardianHassan->id : null,
                            'start_time' => $w[0],
                            'end_time' => $w[1],
                            'status' => ($tIdx === 0 && $wIdx === 0) ? 'booked' : 'available',
                        ]);
                    }
                }
            }
        }
    }
}
