<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\SchoolSetup\Enums\AcademicYearStatus;
use App\Modules\SchoolSetup\Enums\AttendanceMode;
use App\Modules\SchoolSetup\Enums\CalendarEventType;
use App\Modules\SchoolSetup\Enums\GradingSystem;
use App\Modules\SchoolSetup\Enums\SchoolClassification;
use App\Modules\SchoolSetup\Enums\SchoolStatus;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\AttendancePolicy;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\EducationalSystem;
use App\Modules\SchoolSetup\Models\GradingComponent;
use App\Modules\SchoolSetup\Models\GradingPolicy;
use App\Modules\SchoolSetup\Models\GradingScale;
use App\Modules\SchoolSetup\Models\SchoolBranding;
use App\Modules\SchoolSetup\Models\SchoolCalendarEvent;
use App\Modules\SchoolSetup\Models\SchoolDepartment;
use App\Modules\SchoolSetup\Models\SchoolLocalizationSetting;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use App\Modules\SchoolSetup\Support\ModuleRegistry;
use App\Modules\Students\Models\AdmissionFormSetting;
use Illuminate\Database\Seeder;

final class DemoSchoolSetupSeeder extends Seeder
{
    public function run(SchoolSetupService $schoolSetup): void
    {
        $school = $schoolSetup->getOrInitializeSchool();

        $school->update([
            'name_en' => 'Al-Noor International Academy',
            'name_ar' => 'أكاديمية النور الدولية',
            'official_name' => 'Al-Noor International Academy for Modern Education',
            'display_name' => 'Al-Noor Academy',
            'code' => 'ALNOOR-01',
            'classification' => SchoolClassification::International,
            'educational_system' => 'Bilingual National & International (K-12)',
            'established_year' => 2012,
            'description_en' => 'A comprehensive bilingual K-12 academy focused on academic excellence, character development, and digital learning.',
            'description_ar' => 'أكاديمية ثنائية اللغة للمراحل من الابتدائي حتى الثانوي تركز على التميز الأكاديمي وبناء الشخصية والتعلم الرقمي.',
            'supported_stages' => ['primary', 'preparatory', 'secondary'],
            'status' => SchoolStatus::Active,
            'email' => 'info@alnoor-academy.local',
            'primary_phone' => '+20 2 2418 5500',
            'alternative_phone' => '+20 2 2418 5501',
            'whatsapp' => '+20 100 555 0100',
            'address' => '24 Al-Horreya Road, Fifth Settlement',
            'city' => 'New Cairo',
            'governorate' => 'Cairo',
            'country' => 'Egypt',
            'postal_code' => '11835',
            'website' => 'https://alnoor-academy.local',
            'wizard_current_step' => 13,
            'setup_completed_at' => now()->subMonths(3),
        ]);

        SchoolBranding::query()->updateOrCreate(
            ['school_profile_id' => $school->id],
            [
                'primary_color' => '#1d4ed8',
                'secondary_color' => '#0284c7',
                'accent_color' => '#059669',
                'background_color' => '#ffffff',
                'sidebar_color' => '#f8fafc',
                'header_color' => '#ffffff',
                'font_en' => 'Instrument Sans',
                'font_ar' => 'Noto Sans Arabic',
            ],
        );

        SchoolLocalizationSetting::query()->updateOrCreate(
            ['school_profile_id' => $school->id],
            [
                'default_locale' => 'en',
                'enabled_locales' => ['en', 'ar'],
                'timezone' => 'Africa/Cairo',
                'date_format' => 'Y-m-d',
                'time_format' => 'H:i',
                'week_start_day' => 0,
                'number_format' => 'western',
                'decimal_separator' => '.',
                'thousands_separator' => ',',
                'currency_code' => 'EGP',
                'secondary_calendar' => 'hijri',
            ],
        );

        // Branches: Main Campus + East Campus
        $mainBranch = Branch::query()->updateOrCreate(
            ['code' => 'MAIN'],
            [
                'school_profile_id' => $school->id,
                'name_en' => 'Main Campus — New Cairo',
                'name_ar' => 'الفرع الرئيسي — القاهرة الجديدة',
                'branch_type' => 'main',
                'address' => '24 Al-Horreya Road, Fifth Settlement, New Cairo',
                'phone' => '+20 2 2418 5500',
                'email' => 'main@alnoor-academy.local',
                'status' => 'active',
                'is_default' => true,
            ],
        );

        $eastBranch = Branch::query()->updateOrCreate(
            ['code' => 'EAST'],
            [
                'school_profile_id' => $school->id,
                'name_en' => 'East Campus — Madinaty',
                'name_ar' => 'فرع الشرق — مدينتي',
                'branch_type' => 'branch',
                'address' => 'Zone B6, Central Axis, Madinaty',
                'phone' => '+20 2 2418 6600',
                'email' => 'east@alnoor-academy.local',
                'status' => 'active',
                'is_default' => false,
            ],
        );

        // School Departments
        $departments = [
            ['code' => 'DEPT-EXEC', 'branch_id' => $mainBranch->id, 'name_en' => 'Executive Administration', 'name_ar' => 'الإدارة التنفيذية', 'description_en' => 'Principal office and executive leadership.', 'description_ar' => 'مكتب مدير المدرسة والقيادة التنفيذية.'],
            ['code' => 'DEPT-ACAD', 'branch_id' => $mainBranch->id, 'name_en' => 'Academic Affairs', 'name_ar' => 'الشؤون الأكاديمية', 'description_en' => 'Curriculum, teaching faculty, and academic supervision.', 'description_ar' => 'المناهج وهيئة التدريس والإشراف الأكاديمي.'],
            ['code' => 'DEPT-STAF', 'branch_id' => $mainBranch->id, 'name_en' => 'Student Affairs & Admissions', 'name_ar' => 'شؤون الطلاب والقبول', 'description_en' => 'Admissions, student records, counseling, and discipline.', 'description_ar' => 'القبول وملفات الطلاب والإرشاد والانضباط.'],
            ['code' => 'DEPT-HR', 'branch_id' => $mainBranch->id, 'name_en' => 'Human Resources & Operations', 'name_ar' => 'الموارد البشرية والتشغيل', 'description_en' => 'Staff onboarding, contracts, leave, and facilities.', 'description_ar' => 'تعيين الموظفين والعقود والإجازات والمرافق.'],
            ['code' => 'DEPT-EAST', 'branch_id' => $eastBranch->id, 'name_en' => 'East Campus Operations', 'name_ar' => 'عمليات فرع الشرق', 'description_en' => 'Academic and administrative operations for East Campus.', 'description_ar' => 'العمليات الأكاديمية والإدارية لفرع الشرق.'],
        ];

        foreach ($departments as $dept) {
            SchoolDepartment::query()->updateOrCreate(
                ['code' => $dept['code']],
                [
                    'school_profile_id' => $school->id,
                    'branch_id' => $dept['branch_id'],
                    'name_en' => $dept['name_en'],
                    'name_ar' => $dept['name_ar'],
                    'description_en' => $dept['description_en'],
                    'description_ar' => $dept['description_ar'],
                    'is_academic_affairs' => $dept['code'] === 'DEPT-ACAD',
                    'status' => 'active',
                ],
            );
        }

        // Educational Systems (Arabic, Languages, British/IG)
        foreach ([
            ['code' => 'ARABIC', 'name_en' => 'National Arabic Section', 'name_ar' => 'القسم الوطني (عربي)', 'order' => 1],
            ['code' => 'LANGUAGES', 'name_en' => 'Languages Section', 'name_ar' => 'قسم اللغات', 'order' => 2],
            ['code' => 'BRITISH', 'name_en' => 'British / IG Section', 'name_ar' => 'القسم البريطاني (IG)', 'order' => 3],
        ] as $sys) {
            EducationalSystem::query()->updateOrCreate(
                ['code' => $sys['code']],
                [
                    'school_profile_id' => $school->id,
                    'name_en' => $sys['name_en'],
                    'name_ar' => $sys['name_ar'],
                    'display_order' => $sys['order'],
                    'status' => 'active',
                ],
            );
        }

        AdmissionFormSetting::singleton();

        // Academic Years & Terms
        $prevYear = AcademicYear::query()->updateOrCreate(
            ['code' => 'AY-2025-2026'],
            [
                'school_profile_id' => $school->id,
                'name_en' => '2025 – 2026 Academic Year',
                'name_ar' => 'العام الدراسي 2025 – 2026',
                'start_date' => '2025-09-01',
                'end_date' => '2026-06-30',
                'status' => AcademicYearStatus::Closed,
                'is_current' => false,
                'description' => 'Completed previous academic year.',
            ],
        );

        AcademicTerm::query()->updateOrCreate(
            ['academic_year_id' => $prevYear->id, 'code' => 'T1'],
            ['name_en' => 'First Term', 'name_ar' => 'الفصل الدراسي الأول', 'sequence' => 1, 'start_date' => '2025-09-01', 'end_date' => '2026-01-31', 'status' => 'closed'],
        );
        AcademicTerm::query()->updateOrCreate(
            ['academic_year_id' => $prevYear->id, 'code' => 'T2'],
            ['name_en' => 'Second Term', 'name_ar' => 'الفصل الدراسي الثاني', 'sequence' => 2, 'start_date' => '2026-02-07', 'end_date' => '2026-06-30', 'status' => 'closed'],
        );

        // Ensure only 2026-2027 is marked current
        AcademicYear::query()->where('code', '!=', 'AY-2026-2027')->update(['is_current' => false]);

        $currentYear = AcademicYear::query()->updateOrCreate(
            ['code' => 'AY-2026-2027'],
            [
                'school_profile_id' => $school->id,
                'name_en' => '2026 – 2027 Academic Year',
                'name_ar' => 'العام الدراسي 2026 – 2027',
                'start_date' => '2026-09-01',
                'end_date' => '2027-06-30',
                'status' => AcademicYearStatus::Active,
                'is_current' => true,
                'description' => 'Active current academic year across all branches.',
            ],
        );

        AcademicTerm::query()->updateOrCreate(
            ['academic_year_id' => $currentYear->id, 'code' => 'T1'],
            ['name_en' => 'First Term', 'name_ar' => 'الفصل الدراسي الأول', 'sequence' => 1, 'start_date' => '2026-09-01', 'end_date' => '2027-01-31', 'status' => 'active'],
        );
        AcademicTerm::query()->updateOrCreate(
            ['academic_year_id' => $currentYear->id, 'code' => 'T2'],
            ['name_en' => 'Second Term', 'name_ar' => 'الفصل الدراسي الثاني', 'sequence' => 2, 'start_date' => '2027-02-07', 'end_date' => '2027-06-30', 'status' => 'planned'],
        );

        // School Schedules (Default + East Branch)
        SchoolSchedule::query()->updateOrCreate(
            ['school_profile_id' => $school->id, 'branch_id' => null],
            [
                'working_days' => [0, 1, 2, 3, 4],
                'opening_time' => '07:30:00',
                'closing_time' => '14:45:00',
                'arrival_time' => '07:45:00',
                'dismissal_time' => '14:30:00',
                'breaks' => [
                    ['name' => 'Morning Break', 'start' => '10:15', 'end' => '10:45'],
                    ['name' => 'Lunch & Prayer Break', 'start' => '13:00', 'end' => '13:30'],
                ],
            ],
        );

        SchoolSchedule::query()->updateOrCreate(
            ['school_profile_id' => $school->id, 'branch_id' => $eastBranch->id],
            [
                'working_days' => [0, 1, 2, 3, 4],
                'opening_time' => '07:45:00',
                'closing_time' => '14:15:00',
                'arrival_time' => '08:00:00',
                'dismissal_time' => '14:00:00',
                'breaks' => [
                    ['name' => 'Recess Break', 'start' => '10:30', 'end' => '11:00'],
                ],
            ],
        );

        // School Calendar Events
        $events = [
            ['name_en' => 'First Day of School (Term 1)', 'name_ar' => 'بداية العام الدراسي (الفصل الأول)', 'event_type' => CalendarEventType::AcademicEvent, 'start_date' => '2026-09-06', 'end_date' => '2026-09-06', 'branch_id' => null, 'status' => 'published', 'description_en' => 'Welcome assembly and orientation for all students.', 'description_ar' => 'طابور الترحيب والتهيئة لجميع الطلاب.'],
            ['name_en' => 'Armed Forces Day Holiday', 'name_ar' => 'إجازة عيد القوات المسلحة', 'event_type' => CalendarEventType::OfficialHoliday, 'start_date' => '2026-10-06', 'end_date' => '2026-10-06', 'branch_id' => null, 'status' => 'published', 'description_en' => 'Official national holiday.', 'description_ar' => 'إجازة رسمية على مستوى الدولة.'],
            ['name_en' => 'Midterm Parent-Teacher Conference', 'name_ar' => 'اجتماع أولياء الأمور النصفي', 'event_type' => CalendarEventType::SchoolEvent, 'start_date' => '2026-11-12', 'end_date' => '2026-11-12', 'branch_id' => $mainBranch->id, 'status' => 'published', 'description_en' => 'Progress review meetings with homeroom and subject teachers.', 'description_ar' => 'لقاءات متابعة المستوى الدراسي مع المعلمين.'],
            ['name_en' => 'Annual Science & Robotics Fair', 'name_ar' => 'معرض العلوم والروبوتات السنوي', 'event_type' => CalendarEventType::SchoolEvent, 'start_date' => '2026-12-28', 'end_date' => '2026-12-29', 'branch_id' => $mainBranch->id, 'status' => 'published', 'description_en' => 'Student STEM showcase in the Main Campus Auditorium.', 'description_ar' => 'عرض مشاريع الطلاب العلمية في مسرح الفرع الرئيسي.'],
            ['name_en' => 'Winter Break Holiday', 'name_ar' => 'إجازة منتصف العام الشتوية', 'event_type' => CalendarEventType::SchoolHoliday, 'start_date' => '2027-01-24', 'end_date' => '2027-02-04', 'branch_id' => null, 'status' => 'published', 'description_en' => 'Mid-year recess between Term 1 and Term 2.', 'description_ar' => 'إجازة منتصف العام بين الفصلين الدراسيين.'],
            ['name_en' => 'Term 1 Final Examinations', 'name_ar' => 'امتحانات نهاية الفصل الدراسي الأول', 'event_type' => CalendarEventType::ImportantDate, 'start_date' => '2027-01-10', 'end_date' => '2027-01-21', 'branch_id' => null, 'status' => 'published', 'description_en' => 'Scheduled final assessments for Primary, Preparatory, and Secondary.', 'description_ar' => 'الاختبارات النهائية المجدولة لجميع المراحل.'],
            ['name_en' => 'East Campus Sports Day', 'name_ar' => 'اليوم الرياضي لفرع الشرق', 'event_type' => CalendarEventType::SchoolEvent, 'start_date' => '2027-03-11', 'end_date' => '2027-03-11', 'branch_id' => $eastBranch->id, 'status' => 'draft', 'description_en' => 'Inter-class athletics and family day at East Campus.', 'description_ar' => 'المنافسات الرياضية بين الفصول في فرع الشرق.'],
        ];

        foreach ($events as $ev) {
            SchoolCalendarEvent::query()->updateOrCreate(
                [
                    'school_profile_id' => $school->id,
                    'academic_year_id' => $currentYear->id,
                    'name_en' => $ev['name_en'],
                ],
                [
                    'branch_id' => $ev['branch_id'],
                    'name_ar' => $ev['name_ar'],
                    'event_type' => $ev['event_type'],
                    'start_date' => $ev['start_date'],
                    'end_date' => $ev['end_date'],
                    'description_en' => $ev['description_en'],
                    'description_ar' => $ev['description_ar'],
                    'status' => $ev['status'],
                ],
            );
        }

        // Grading Policy + Scales + Components
        $gradingPolicy = GradingPolicy::query()->updateOrCreate(
            ['school_profile_id' => $school->id, 'academic_year_id' => $currentYear->id, 'name_en' => 'Standard K-12 Percentage Policy'],
            [
                'name_ar' => 'سياسة التقييم المئوية القياسية',
                'grading_system' => GradingSystem::Percentage,
                'stage_scope' => 'all',
                'min_score' => 0.00,
                'max_score' => 100.00,
                'passing_score' => 50.00,
                'decimal_precision' => 2,
                'rounding_rule' => 'half_up',
                'status' => 'active',
                'effective_from' => '2026-09-01',
                'effective_to' => '2027-06-30',
            ],
        );

        $scales = [
            ['label' => 'A+', 'min_score' => 95, 'max_score' => 100, 'gpa_value' => 4.00, 'description' => 'Outstanding / ممتاز مرتفع', 'sort_order' => 1],
            ['label' => 'A', 'min_score' => 90, 'max_score' => 94.99, 'gpa_value' => 3.70, 'description' => 'Excellent / ممتاز', 'sort_order' => 2],
            ['label' => 'B+', 'min_score' => 85, 'max_score' => 89.99, 'gpa_value' => 3.30, 'description' => 'Very Good / جيد جداً مرتفع', 'sort_order' => 3],
            ['label' => 'B', 'min_score' => 80, 'max_score' => 84.99, 'gpa_value' => 3.00, 'description' => 'Good / جيد جداً', 'sort_order' => 4],
            ['label' => 'C', 'min_score' => 65, 'max_score' => 79.99, 'gpa_value' => 2.30, 'description' => 'Satisfactory / جيد', 'sort_order' => 5],
            ['label' => 'D', 'min_score' => 50, 'max_score' => 64.99, 'gpa_value' => 1.50, 'description' => 'Pass / مقبول', 'sort_order' => 6],
            ['label' => 'F', 'min_score' => 0, 'max_score' => 49.99, 'gpa_value' => 0.00, 'description' => 'Fail / راسب', 'sort_order' => 7],
        ];
        foreach ($scales as $scale) {
            GradingScale::query()->updateOrCreate(
                ['grading_policy_id' => $gradingPolicy->id, 'label' => $scale['label']],
                $scale,
            );
        }

        $components = [
            ['name_en' => 'Classwork & Participation', 'name_ar' => 'أعمال السنة والمشاركة', 'weight' => 20.00, 'sort_order' => 1],
            ['name_en' => 'Homework & Projects', 'name_ar' => 'الواجبات والمشاريع', 'weight' => 15.00, 'sort_order' => 2],
            ['name_en' => 'Midterm Examination', 'name_ar' => 'اختبار منتصف الفصل', 'weight' => 25.00, 'sort_order' => 3],
            ['name_en' => 'Final Examination', 'name_ar' => 'الاختبار النهائي', 'weight' => 40.00, 'sort_order' => 4],
        ];
        foreach ($components as $comp) {
            GradingComponent::query()->updateOrCreate(
                ['grading_policy_id' => $gradingPolicy->id, 'name_en' => $comp['name_en']],
                $comp,
            );
        }

        // Attendance Policies
        AttendancePolicy::query()->updateOrCreate(
            ['school_profile_id' => $school->id, 'branch_id' => $mainBranch->id, 'name_en' => 'Main Campus Daily & Period Attendance Policy'],
            [
                'name_ar' => 'سياسة الحضور اليومي وبالحصص — الفرع الرئيسي',
                'mode' => AttendanceMode::Both,
                'grace_period_minutes' => 10,
                'late_threshold_minutes' => 15,
                'repeated_late_alert_count' => 3,
                'excuse_required' => true,
                'parent_excuse_allowed' => true,
                'approval_required' => true,
                'repeated_absence_threshold' => 3,
                'guardian_notification_enabled' => true,
                'floor_supervisor_handover_required' => true,
                'effective_from' => '2026-09-01',
                'status' => 'active',
            ],
        );

        AttendancePolicy::query()->updateOrCreate(
            ['school_profile_id' => $school->id, 'branch_id' => $eastBranch->id, 'name_en' => 'East Campus Daily Attendance Policy'],
            [
                'name_ar' => 'سياسة الحضور اليومي — فرع الشرق',
                'mode' => AttendanceMode::Daily,
                'grace_period_minutes' => 10,
                'late_threshold_minutes' => 20,
                'repeated_late_alert_count' => 3,
                'excuse_required' => true,
                'parent_excuse_allowed' => true,
                'approval_required' => true,
                'repeated_absence_threshold' => 4,
                'guardian_notification_enabled' => true,
                'floor_supervisor_handover_required' => false,
                'effective_from' => '2026-09-01',
                'status' => 'active',
            ],
        );

        // Module Settings (sync core + optional registry)
        foreach (ModuleRegistry::all() as $mod) {
            $isEnabled = $mod['type'] === 'core' || in_array($mod['key'], ['library', 'activities'], true);
            SchoolModuleSetting::query()->updateOrCreate(
                ['school_profile_id' => $school->id, 'module_key' => $mod['key']],
                [
                    'is_enabled' => $isEnabled,
                    'enabled_at' => $isEnabled ? now()->subMonths(2) : null,
                    'disabled_at' => $isEnabled ? null : now()->subMonths(2),
                ],
            );
        }
    }
}
