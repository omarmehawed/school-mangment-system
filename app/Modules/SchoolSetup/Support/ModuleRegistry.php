<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Support;

final class ModuleRegistry
{
    /**
     * Centralized registry of Core and Optional modules for this independent school installation.
     *
     * @return list<array{
     *   key: string,
     *   name_en: string,
     *   name_ar: string,
     *   description_en: string,
     *   description_ar: string,
     *   type: 'core'|'optional',
     *   availability: 'available'|'not_yet_implemented',
     *   default_enabled: bool,
     *   dependencies: list<string>
     * }>
     */
    public static function all(): array
    {
        return [
            // Core infrastructure modules (always enabled, cannot be disabled)
            self::module('core', 'Core Platform', 'المنصة الأساسية', 'Essential application infrastructure and health monitoring.', 'البنية الأساسية للنظام ومراقبة الحالة.', 'core', 'available', true, []),
            self::module('auth', 'Authentication & RBAC', 'المصادقة والصلاحيات', 'User accounts, roles, permissions, and security logs.', 'حسابات المستخدمين والأدوار والصلاحيات وسجلات الأمان.', 'core', 'available', true, ['core']),
            self::module('school_setup', 'School Setup & Configuration', 'إعداد وتهيئة المدرسة', 'School profile, branding, branches, academic years, and policies.', 'ملف المدرسة والهوية والفروع والسنوات الدراسية والسياسات.', 'core', 'available', true, ['core', 'auth']),
            self::module('academic', 'Academic Structure', 'الهيكل الأكاديمي', 'Educational stages, grade levels, subjects, curricula, classes, and classrooms.', 'المراحل التعليمية والصفوف الدراسية والمواد الدراسية والمناهج والفصول والقاعات الدراسية.', 'core', 'available', true, ['core', 'auth', 'school_setup']),
            self::module('staff', 'Staff & Teacher Management', 'إدارة الموظفين والمعلمين', 'Staff profiles, job positions, employment history, teacher profiles, contracts, and private documents.', 'ملفات الموظفين والمسميات الوظيفية والسجل الوظيفي وملفات المعلمين والعقود والمستندات الخاصة.', 'core', 'available', true, ['core', 'auth', 'school_setup', 'academic']),
            self::module('students', 'Student Information & Admissions', 'شؤون الطلاب والقبول والتسجيل', 'Student profiles, guardians, documents, annual enrollments, class placement, class cards, and transfers.', 'ملفات الطلاب وأولياء الأمور والمستندات والتسجيل السنوي والتوزيع على الفصول وبطاقات الفصول والنقل.', 'core', 'available', true, ['core', 'auth', 'school_setup', 'academic']),
            self::module('admissions', 'Admissions Management', 'إدارة القبول والالتحاق', 'Admission periods, applications, interviews, waiting lists, document checklists, and student conversion.', 'فترات القبول وطلبات الالتحاق والمقابلات وقوائم الانتظار ومراجعة المستندات وتحويل المقبولين لطلاب.', 'core', 'available', true, ['core', 'auth', 'school_setup', 'academic', 'students']),
            self::module('student_affairs', 'Student Affairs Management', 'شؤون الطلاب والحالات الإدارية', 'Student affairs cases, notes, behavioral incidents, disciplinary actions, parent summons, parent meetings, student requests, certificates, and transfer/withdrawal administration.', 'حالات وملاحظات شؤون الطلاب والوقائع السلوكية والإجراءات التأديبية واستدعاء واجتماعات أولياء الأمور وطلبات الطلاب والشهادات وإجراءات النقل والانسحاب.', 'core', 'available', true, ['core', 'auth', 'school_setup', 'academic', 'staff', 'students']),
            self::module('timetable', 'Timetable Management', 'إدارة الجداول الدراسية', 'Unified timetable workspace: basic timings, class subject load, department teacher allocation, interactive builder, real-time conflict detection, strict completeness publishing, and role views.', 'مساحة عمل موحدة للجداول الدراسية: التوقيتات الأساسية، تخطيط الفصول وإسناد المعلمين بالأقسام، باني الجدول التفاعلي، كشف التعارضات، النشر الكامل، والعروض الموحدة.', 'core', 'available', true, ['core', 'auth', 'school_setup', 'academic', 'staff', 'students']),
            self::module('attendance', 'Attendance & Floor Supervision', 'الحضور والغياب وإشراف الأدوار', 'Daily and period student attendance, fast prefilled register with autosave, excuses, 3-step early departure, authorized pickups, floor supervision, register handovers, corrections, day closing, and reports.', 'الحضور اليومي وبالحصص، سجل سريع مع حفظ تلقائي، أعذار الغياب، الاستئذان المبكر من 3 خطوات، المفوضون بالاستلام، إشراف الأدوار، تسليم الكشوف، التصحيحات، إغلاق اليوم والتقارير.', 'core', 'available', true, ['core', 'auth', 'school_setup', 'staff', 'students', 'timetable']),
            self::module('learning', 'Learning Management (LMS)', 'إدارة التعلم والواجبات', 'Shared content sets, per-class lesson publishing, TipTap rich lessons, private resource library, shared question model, multi-class & book homework, auto/manual grading, progress tracking, and student/guardian weekly home.', 'مجموعات المحتوى المشتركة، نشر الدروس لكل فصل، محرر الدروس، مكتبة الموارد الخاصة، نموذج الأسئلة المشترك، الواجبات متعددة الفصول وواجبات الكتاب، التصحيح التلقائي واليدوي، متابعة التقدم، وصفحة هذا الأسبوع للطلاب وأولياء الأمور.', 'core', 'available', true, ['core', 'auth', 'school_setup', 'academic', 'staff', 'students']),
            self::module('examinations', 'Examinations & Control', 'إدارة الامتحانات والكنترول', 'Exam types, exam periods, question bank, versioned exam papers, seating committees, invigilators, anonymous & moderated grading, incident escalation, and examination reports.', 'أنواع وفترات الامتحانات، بنك الأسئلة، أوراق الامتحانات بإصداراتها، اللجان وتوزيع المقاعد، المراقبون، التصحيح السري والمراجعة، متابعة المخالفات وتقارير الامتحانات.', 'core', 'available', true, ['learning', 'students', 'staff', 'school_setup']),
            self::module('results', 'Grades, Results & Promotion', 'الدرجات والنتائج والترقية', 'Assessment score aggregation, versioned subject/term/annual results, moderation, report cards & academic documents, fee-free grade appeals, and annual student promotion.', 'تجميع درجات التقييم، النتائج الفصلية والسنوية بإصداراتها، المراجعة والاعتماد، الشهادات والمستندات الأكاديمية، تظلمات الدرجات المجانية، والترقية السنوية للطلاب.', 'core', 'available', true, ['examinations', 'learning', 'attendance', 'students', 'school_setup']),
            self::module('portals', 'Student & Parent Portals', 'بوابات الطالب وولي الأمر', 'Self-service portals for students and guardians covering timetable, attendance, homework, exams, published results, requests, documents, and notification preferences.', 'بوابات الخدمة الذاتية للطلاب وأولياء الأمور للجدول والحضور والواجبات والامتحانات والنتائج المعلنة والطلبات والمستندات وتفضيلات الإشعارات.', 'core', 'available', true, ['students', 'attendance', 'learning', 'examinations', 'results', 'student_affairs', 'school_setup']),
            self::module('teacher_portal', 'Teacher Portal', 'بوابة المعلم', 'Unified teacher workspace for daily schedule, attendance, classes, homework, exams, grading, student notes, referrals, and leave/schedule requests.', 'مساحة عمل موحدة للمعلم للجدول اليومي والحضور والفصول والواجبات والامتحانات والدرجات وملاحظات الطلاب والإحالات وطلبات الإجازة والجدول.', 'core', 'available', true, ['core', 'auth', 'school_setup', 'academic', 'staff', 'timetable', 'attendance', 'learning', 'examinations', 'results']),

            // Optional modules (configurable activation & dependency rules)
            self::module('hr_payroll', 'HR & Payroll', 'الموارد البشرية والرواتب', 'Payroll runs, salary structures, allowances, payslips, and formal staff performance evaluations.', 'مسيّرات الرواتب وهياكل الأجور والبدلات وكشوف المرتبات وتقييمات الأداء الرسمية.', 'optional', 'not_yet_implemented', false, ['school_setup', 'staff']),
            self::module('finance', 'Finance Management', 'الإدارة المالية', 'Tuition fees, invoices, and financial tracking.', 'المصروفات الدراسية والفواتير والمتابعة المالية.', 'optional', 'available', false, ['school_setup']),
            self::module('installments', 'Installment Management', 'إدارة الأقساط', 'Tuition installment plans and schedules.', 'خطط وجداول الأقساط الدراسية.', 'optional', 'available', false, ['finance']),
            self::module('online_payments', 'Online Payments', 'المدفوعات الإلكترونية', 'Electronic fee payment gateways.', 'بوابات الدفع الإلكتروني للمصروفات.', 'optional', 'not_yet_implemented', false, ['finance']),
            self::module('library', 'Library Management', 'إدارة المكتبة', 'School book catalog and borrowing.', 'فهرس مكتبة المدرسة والاستعارة.', 'optional', 'not_yet_implemented', false, ['school_setup']),
            self::module('transportation', 'Transportation', 'النقل المدرسي', 'School bus routes and transport management.', 'خطوط الحافلات وإدارة النقل المدرسي.', 'optional', 'not_yet_implemented', false, ['school_setup']),
            self::module('clinic', 'School Clinic', 'العيادة المدرسية', 'Student clinic visits and health notes.', 'زيارات العيادة المدرسية والملاحظات الصحية.', 'optional', 'not_yet_implemented', false, ['school_setup']),
            self::module('activities', 'School Activities', 'الأنشطة المدرسية', 'Clubs, trips, and extracurricular activities.', 'الأندية والرحلات والأنشطة اللاصفية.', 'optional', 'not_yet_implemented', false, ['school_setup']),
            self::module('inventory', 'Inventory Management', 'إدارة المخازن', 'School supplies and asset tracking.', 'متابعة المخزون والعهد المدرسية.', 'optional', 'not_yet_implemented', false, ['school_setup']),
            self::module('sms', 'SMS Integration', 'تكامل الرسائل النصية', 'Automated SMS gateway notifications.', 'إشعارات الرسائل النصية القصيرة.', 'optional', 'not_yet_implemented', false, ['school_setup']),
            self::module('whatsapp', 'WhatsApp Integration', 'تكامل واتساب', 'WhatsApp guardian notification channel.', 'إشعارات أولياء الأمور عبر واتساب.', 'optional', 'not_yet_implemented', false, ['school_setup']),
            self::module('video_conferencing', 'Video Conferencing', 'الفصول الافتراضية', 'Live online lessons and parent meetings.', 'الدروس المباشرة واجتماعات أولياء الأمور.', 'optional', 'not_yet_implemented', false, ['school_setup']),
        ];
    }

    /**
     * @return array{
     *   key: string,
     *   name_en: string,
     *   name_ar: string,
     *   description_en: string,
     *   description_ar: string,
     *   type: 'core'|'optional',
     *   availability: 'available'|'not_yet_implemented',
     *   default_enabled: bool,
     *   dependencies: list<string>
     * }|null
     */
    public static function find(string $key): ?array
    {
        foreach (self::all() as $module) {
            if ($module['key'] === $key) {
                return $module;
            }
        }

        return null;
    }

    /**
     * @param  'core'|'optional'  $type
     * @param  'available'|'not_yet_implemented'  $availability
     * @param  list<string>  $dependencies
     * @return array{
     *   key: string,
     *   name_en: string,
     *   name_ar: string,
     *   description_en: string,
     *   description_ar: string,
     *   type: 'core'|'optional',
     *   availability: 'available'|'not_yet_implemented',
     *   default_enabled: bool,
     *   dependencies: list<string>
     * }
     */
    private static function module(
        string $key,
        string $nameEn,
        string $nameAr,
        string $descEn,
        string $descAr,
        string $type,
        string $availability,
        bool $defaultEnabled,
        array $dependencies,
    ): array {
        return [
            'key' => $key,
            'name_en' => $nameEn,
            'name_ar' => $nameAr,
            'description_en' => $descEn,
            'description_ar' => $descAr,
            'type' => $type,
            'availability' => $availability,
            'default_enabled' => $defaultEnabled,
            'dependencies' => $dependencies,
        ];
    }
}
