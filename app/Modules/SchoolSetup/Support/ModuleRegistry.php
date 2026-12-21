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
            self::module('timetable', 'Timetable & Classroom Scheduling', 'إدارة الجداول الدراسية والقاعات', 'Timetable templates, bell periods, class subject requirements, teaching assignments, conflict detection, assisted generation, versioning, publishing, and printable schedules.', 'قوالب الجداول والحصص والفسح ومتطلبات المواد للفصول وإسناد المعلمين وكشف التعارضات والإنشاء المساعد والإصدارات والنشر والجداول القابلة للطباعة.', 'core', 'available', true, ['core', 'auth', 'school_setup', 'academic', 'staff', 'students']),

            // Optional modules (configurable activation & dependency rules)
            self::module('hr_payroll', 'HR & Payroll', 'الموارد البشرية والرواتب', 'Payroll runs, salary structures, allowances, payslips, and formal staff performance evaluations.', 'مسيّرات الرواتب وهياكل الأجور والبدلات وكشوف المرتبات وتقييمات الأداء الرسمية.', 'optional', 'not_yet_implemented', false, ['school_setup', 'staff']),
            self::module('finance', 'Finance Management', 'الإدارة المالية', 'Tuition fees, invoices, and financial tracking.', 'المصروفات الدراسية والفواتير والمتابعة المالية.', 'optional', 'available', false, ['school_setup']),
            self::module('installments', 'Installment Management', 'إدارة الأقساط', 'Tuition installment plans and schedules.', 'خطط وجداول الأقساط الدراسية.', 'optional', 'available', false, ['finance']),
            self::module('online_payments', 'Online Payments', 'المدفوعات الإلكترونية', 'Electronic fee payment gateways.', 'بوابات الدفع الإلكتروني للمصروفات.', 'optional', 'not_yet_implemented', false, ['finance']),
            self::module('library', 'Library Management', 'إدارة المكتبة', 'School book catalog and borrowing.', 'فهرس مكتبة المدرسة والاستعارة.', 'optional', 'available', false, ['school_setup']),
            self::module('transportation', 'Transportation', 'النقل المدرسي', 'School bus routes and transport management.', 'خطوط الحافلات وإدارة النقل المدرسي.', 'optional', 'available', false, ['school_setup']),
            self::module('clinic', 'School Clinic', 'العيادة المدرسية', 'Student clinic visits and health notes.', 'زيارات العيادة المدرسية والملاحظات الصحية.', 'optional', 'available', false, ['school_setup']),
            self::module('activities', 'School Activities', 'الأنشطة المدرسية', 'Clubs, trips, and extracurricular activities.', 'الأندية والرحلات والأنشطة اللاصفية.', 'optional', 'available', false, ['school_setup']),
            self::module('inventory', 'Inventory Management', 'إدارة المخازن', 'School supplies and asset tracking.', 'متابعة المخزون والعهد المدرسية.', 'optional', 'available', false, ['school_setup']),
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
