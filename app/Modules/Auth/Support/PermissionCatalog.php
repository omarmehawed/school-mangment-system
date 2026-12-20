<?php

declare(strict_types=1);

namespace App\Modules\Auth\Support;

final class PermissionCatalog
{
    /**
     * Centralized permission registry covering core and planned future modules.
     * Uses approved project terminology: subjects (not courses), homework (not assignments),
     * floor_supervision, parent_summons, student_class_cards.
     *
     * @return list<array{name: string, module: string, display_name_en: string, display_name_ar: string}>
     */
    public static function all(): array
    {
        return [
            // Core Platform
            self::item('core.dashboard.view', 'core', 'View Dashboard', 'عرض لوحة التحكم'),
            self::item('core.settings.view', 'core', 'View Core Settings', 'عرض الإعدادات الأساسية'),
            self::item('core.settings.manage', 'core', 'Manage Core Settings', 'إدارة الإعدادات الأساسية'),
            self::item('core.audit_logs.view', 'core', 'View Audit Logs', 'عرض سجلات التدقيق'),
            self::item('core.horizon.view', 'core', 'View Queue Monitor (Horizon)', 'عرض مراقبة المهام'),

            // Users
            self::item('users.view', 'users', 'View Users', 'عرض المستخدمين'),
            self::item('users.create', 'users', 'Create Users', 'إنشاء المستخدمين'),
            self::item('users.update', 'users', 'Update Users', 'تعديل المستخدمين'),
            self::item('users.archive', 'users', 'Archive Users', 'أرشفة المستخدمين'),
            self::item('users.activate', 'users', 'Activate Users', 'تفعيل المستخدمين'),
            self::item('users.suspend', 'users', 'Suspend Users', 'إيقاف المستخدمين مؤقتاً'),
            self::item('users.disable', 'users', 'Disable Users', 'تعطيل المستخدمين'),
            self::item('users.assign_roles', 'users', 'Assign User Roles', 'تعيين أدوار المستخدمين'),
            self::item('users.assign_permissions', 'users', 'Assign Direct Permissions', 'تعيين الصلاحيات المباشرة'),
            self::item('users.revoke_sessions', 'users', 'Revoke User Sessions', 'إنهاء جلسات المستخدمين'),
            self::item('users.reset_password', 'users', 'Initiate User Password Reset', 'إعادة تعيين كلمة مرور المستخدم'),

            // Roles & Permissions
            self::item('roles.view', 'roles', 'View Roles', 'عرض الأدوار'),
            self::item('roles.create', 'roles', 'Create Roles', 'إنشاء الأدوار'),
            self::item('roles.update', 'roles', 'Update Roles', 'تعديل الأدوار'),
            self::item('roles.delete', 'roles', 'Delete Custom Roles', 'حذف الأدوار المخصصة'),
            self::item('roles.assign_permissions', 'roles', 'Assign Role Permissions', 'تعيين صلاحيات الأدوار'),
            self::item('permissions.view', 'roles', 'View Permissions Catalog', 'عرض دليل الصلاحيات'),

            // School Administration & Setup (Phase 05)
            self::item('school.settings.view', 'school_administration', 'View School Settings', 'عرض إعدادات المدرسة'),
            self::item('school.settings.update', 'school_administration', 'Update School Settings', 'تحديث إعدادات المدرسة'),
            self::item('school.branches.view', 'school_administration', 'View Branches', 'عرض الفروع'),
            self::item('school.branches.manage', 'school_administration', 'Manage Branches', 'إدارة الفروع'),
            self::item('school_profile.view', 'school_administration', 'View School Profile', 'عرض ملف المدرسة'),
            self::item('school_profile.update', 'school_administration', 'Update School Profile', 'تحديث ملف المدرسة'),
            self::item('school_branding.view', 'school_administration', 'View School Branding', 'عرض هوية المدرسة'),
            self::item('school_branding.update', 'school_administration', 'Update School Branding', 'تحديث هوية المدرسة'),
            self::item('branches.view', 'school_administration', 'View Branches List', 'عرض قائمة الفروع'),
            self::item('branches.create', 'school_administration', 'Create Branches', 'إنشاء الفروع'),
            self::item('branches.update', 'school_administration', 'Update Branches', 'تعديل الفروع'),
            self::item('branches.activate', 'school_administration', 'Activate Branches', 'تفعيل الفروع'),
            self::item('branches.deactivate', 'school_administration', 'Deactivate Branches', 'تعطيل الفروع'),
            self::item('departments.view', 'school_administration', 'View Departments', 'عرض الإدارات والأقسام'),
            self::item('departments.create', 'school_administration', 'Create Departments', 'إنشاء الإدارات والأقسام'),
            self::item('departments.update', 'school_administration', 'Update Departments', 'تعديل الإدارات والأقسام'),
            self::item('academic_years.view', 'school_administration', 'View Academic Years', 'عرض السنوات الدراسية'),
            self::item('academic_years.create', 'school_administration', 'Create Academic Years', 'إنشاء السنوات الدراسية'),
            self::item('academic_years.update', 'school_administration', 'Update Academic Years', 'تعديل السنوات الدراسية'),
            self::item('academic_years.activate', 'school_administration', 'Activate Academic Years', 'تفعيل السنوات الدراسية'),
            self::item('academic_years.close', 'school_administration', 'Close Academic Years', 'إغلاق السنوات الدراسية'),
            self::item('academic_terms.view', 'school_administration', 'View Academic Terms', 'عرض الفصول الدراسية'),
            self::item('academic_terms.create', 'school_administration', 'Create Academic Terms', 'إنشاء الفصول الدراسية'),
            self::item('academic_terms.update', 'school_administration', 'Update Academic Terms', 'تعديل الفصول الدراسية'),
            self::item('school_calendar.view', 'school_administration', 'View School Calendar', 'عرض التقويم المدرسي'),
            self::item('school_calendar.manage', 'school_administration', 'Manage School Calendar', 'إدارة التقويم المدرسي'),
            self::item('grading_policies.view', 'school_administration', 'View Grading Policies', 'عرض سياسات التقييم'),
            self::item('grading_policies.manage', 'school_administration', 'Manage Grading Policies', 'إدارة سياسات التقييم'),
            self::item('attendance_policies.view', 'school_administration', 'View Attendance Policies', 'عرض سياسات الحضور'),
            self::item('attendance_policies.manage', 'school_administration', 'Manage Attendance Policies', 'إدارة سياسات الحضور'),
            self::item('modules.view', 'school_administration', 'View System Modules', 'عرض وحدات النظام'),
            self::item('modules.manage', 'school_administration', 'Manage Optional Modules', 'إدارة الوحدات الاختيارية'),
            self::item('school_setup.wizard', 'school_administration', 'Run Initial Setup Wizard', 'تشغيل معالج الإعداد الأولي'),

            // Student Management
            self::item('students.view', 'students', 'View Students', 'عرض الطلاب'),
            self::item('students.create', 'students', 'Create Students', 'إضافة الطلاب'),
            self::item('students.update', 'students', 'Update Students', 'تعديل بيانات الطلاب'),
            self::item('students.archive', 'students', 'Archive Students', 'أرشفة الطلاب'),
            self::item('students.export', 'students', 'Export Students', 'تصدير بيانات الطلاب'),
            self::item('students.import', 'students', 'Import Students', 'استيراد بيانات الطلاب'),
            self::item('students.promote', 'students', 'Promote Students', 'ترقية الطلاب'),

            // Student Affairs & Class Cards
            self::item('student_affairs.incidents.view', 'student_affairs', 'View Student Incidents', 'عرض مخالفات الطلاب'),
            self::item('student_affairs.incidents.manage', 'student_affairs', 'Manage Student Incidents', 'إدارة مخالفات الطلاب'),
            self::item('student_affairs.class_cards.view', 'student_affairs', 'View Student Class Cards', 'عرض بطاقات الفصول'),
            self::item('student_affairs.class_cards.manage', 'student_affairs', 'Manage Student Class Cards', 'إدارة بطاقات الفصول'),

            // Admission
            self::item('admission.applications.view', 'admission', 'View Admission Applications', 'عرض طلبات الالتحاق'),
            self::item('admission.applications.create', 'admission', 'Create Admission Applications', 'إنشاء طلبات الالتحاق'),
            self::item('admission.applications.approve', 'admission', 'Approve Admission Applications', 'اعتماد طلبات الالتحاق'),
            self::item('admission.applications.reject', 'admission', 'Reject Admission Applications', 'رفض طلبات الالتحاق'),

            // Academic Management & Structure (Phase 06)
            self::item('academics.years.view', 'academics', 'View Academic Years', 'عرض السنوات الدراسية'),
            self::item('academics.years.manage', 'academics', 'Manage Academic Years', 'إدارة السنوات الدراسية'),
            self::item('academics.grades_structure.manage', 'academics', 'Manage Academic Levels', 'إدارة المراحل والصفوف'),
            self::item('educational_stages.view', 'academics', 'View Educational Stages', 'عرض المراحل التعليمية'),
            self::item('educational_stages.create', 'academics', 'Create Educational Stages', 'إنشاء المراحل التعليمية'),
            self::item('educational_stages.update', 'academics', 'Update Educational Stages', 'تعديل المراحل التعليمية'),
            self::item('educational_stages.archive', 'academics', 'Archive Educational Stages', 'أرشفة المراحل التعليمية'),
            self::item('grade_levels.view', 'academics', 'View Grade Levels', 'عرض الصفوف الدراسية'),
            self::item('grade_levels.create', 'academics', 'Create Grade Levels', 'إنشاء الصفوف الدراسية'),
            self::item('grade_levels.update', 'academics', 'Update Grade Levels', 'تعديل الصفوف الدراسية'),
            self::item('grade_levels.archive', 'academics', 'Archive Grade Levels', 'أرشفة الصفوف الدراسية'),
            self::item('academic_departments.view', 'academics', 'View Academic Departments', 'عرض الأقسام الأكاديمية'),
            self::item('academic_departments.create', 'academics', 'Create Academic Departments', 'إنشاء الأقسام الأكاديمية'),
            self::item('academic_departments.update', 'academics', 'Update Academic Departments', 'تعديل الأقسام الأكاديمية'),
            self::item('academic_departments.archive', 'academics', 'Archive Academic Departments', 'أرشفة الأقسام الأكاديمية'),
            self::item('subject_offerings.view', 'subjects', 'View Subject Offerings', 'عرض إتاحة المواد الدراسية'),
            self::item('subject_offerings.create', 'subjects', 'Create Subject Offerings', 'إنشاء إتاحة المواد الدراسية'),
            self::item('subject_offerings.update', 'subjects', 'Update Subject Offerings', 'تعديل إتاحة المواد الدراسية'),
            self::item('subject_offerings.archive', 'subjects', 'Archive Subject Offerings', 'أرشفة إتاحة المواد الدراسية'),
            self::item('curricula.view', 'academics', 'View Curricula', 'عرض المناهج الدراسية'),
            self::item('curricula.create', 'academics', 'Create Curricula', 'إنشاء المناهج الدراسية'),
            self::item('curricula.update', 'academics', 'Update Curricula', 'تعديل المناهج الدراسية'),
            self::item('curricula.archive', 'academics', 'Archive Curricula', 'أرشفة المناهج الدراسية'),
            self::item('curriculum_versions.view', 'academics', 'View Curriculum Versions', 'عرض إصدارات المناهج'),
            self::item('curriculum_versions.create', 'academics', 'Create Curriculum Versions', 'إنشاء إصدارات المناهج'),
            self::item('curriculum_versions.update', 'academics', 'Update Curriculum Versions', 'تعديل إصدارات المناهج'),
            self::item('curriculum_versions.activate', 'academics', 'Activate Curriculum Versions', 'تفعيل إصدارات المناهج'),
            self::item('teaching_plans.view', 'academics', 'View Teaching Plans', 'عرض خطط التدريس'),
            self::item('teaching_plans.create', 'academics', 'Create Teaching Plans', 'إنشاء خطط التدريس'),
            self::item('teaching_plans.update', 'academics', 'Update Teaching Plans', 'تعديل خطط التدريس'),
            self::item('teaching_plans.archive', 'academics', 'Archive Teaching Plans', 'أرشفة خطط التدريس'),
            self::item('academic_classes.view', 'classes', 'View Academic Classes', 'عرض الفصول الدراسية'),
            self::item('academic_classes.create', 'classes', 'Create Academic Classes', 'إنشاء الفصول الدراسية'),
            self::item('academic_classes.update', 'classes', 'Update Academic Classes', 'تعديل الفصول الدراسية'),
            self::item('academic_classes.archive', 'classes', 'Archive Academic Classes', 'أرشفة الفصول الدراسية'),
            self::item('academic_classes.generate', 'classes', 'Bulk Generate Academic Classes', 'توليد الفصول الدراسية بالجملة'),
            self::item('classrooms.view', 'classes', 'View Classrooms', 'عرض القاعات والفصول الفيزيائية'),
            self::item('classrooms.create', 'classes', 'Create Classrooms', 'إنشاء القاعات الدراسية'),
            self::item('classrooms.update', 'classes', 'Update Classrooms', 'تعديل القاعات الدراسية'),
            self::item('classrooms.archive', 'classes', 'Archive Classrooms', 'أرشفة القاعات الدراسية'),

            // Subjects
            self::item('subjects.view', 'subjects', 'View Subjects', 'عرض المواد الدراسية'),
            self::item('subjects.create', 'subjects', 'Create Subjects', 'إنشاء المواد الدراسية'),
            self::item('subjects.update', 'subjects', 'Update Subjects', 'تعديل المواد الدراسية'),
            self::item('subjects.archive', 'subjects', 'Archive Subjects', 'أرشفة المواد الدراسية'),

            // Classes
            self::item('classes.view', 'classes', 'View Classes', 'عرض الفصول'),
            self::item('classes.create', 'classes', 'Create Classes', 'إنشاء الفصول'),
            self::item('classes.update', 'classes', 'Update Classes', 'تعديل الفصول'),
            self::item('classes.assign', 'classes', 'Assign Students & Teachers to Classes', 'توزيع الطلاب والمعلمين على الفصول'),

            // Teachers
            self::item('teachers.view', 'teachers', 'View Teachers', 'عرض المعلمين'),
            self::item('teachers.create', 'teachers', 'Create Teachers', 'إضافة المعلمين'),
            self::item('teachers.update', 'teachers', 'Update Teachers', 'تعديل بيانات المعلمين'),
            self::item('teachers.assign', 'teachers', 'Assign Teacher Subjects', 'إسناد المواد للمعلمين'),

            // Timetable
            self::item('timetable.view', 'timetable', 'View Timetable', 'عرض الجدول الدراسي'),
            self::item('timetable.manage', 'timetable', 'Manage Timetable', 'إدارة الجدول الدراسي'),
            self::item('timetable.publish', 'timetable', 'Publish Timetable', 'نشر الجدول الدراسي'),

            // Attendance
            self::item('attendance.view', 'attendance', 'View Attendance', 'عرض الحضور والغياب'),
            self::item('attendance.record', 'attendance', 'Record Attendance', 'تسجيل الحضور والغياب'),
            self::item('attendance.submit', 'attendance', 'Submit Attendance', 'اعتماد رفع الحضور'),
            self::item('attendance.approve', 'attendance', 'Approve Attendance', 'الموافقة على الحضور'),

            // Floor Supervision
            self::item('floor_supervision.view', 'floor_supervision', 'View Floor Supervision', 'عرض إشراف الأدوار'),
            self::item('floor_supervision.manage', 'floor_supervision', 'Manage Floor Supervision', 'إدارة إشراف الأدوار'),
            self::item('floor_supervision.report', 'floor_supervision', 'Submit Floor Reports', 'رفع تقارير إشراف الدور'),

            // LMS
            self::item('lms.lessons.view', 'lms', 'View Lessons & Materials', 'عرض الدروس والمحتوى التعليمي'),
            self::item('lms.lessons.create', 'lms', 'Create Lessons & Materials', 'إنشاء الدروس والمحتوى'),
            self::item('lms.lessons.publish', 'lms', 'Publish Lessons', 'نشر الدروس'),

            // Homework
            self::item('homework.view', 'homework', 'View Homework', 'عرض الواجبات المنزلية'),
            self::item('homework.create', 'homework', 'Create Homework', 'إنشاء الواجبات المنزلية'),
            self::item('homework.publish', 'homework', 'Publish Homework', 'نشر الواجبات المنزلية'),
            self::item('homework.submit', 'homework', 'Submit Homework', 'تسليم الواجبات المنزلية'),
            self::item('homework.grade', 'homework', 'Grade Homework', 'تصحيح الواجبات المنزلية'),

            // Examinations
            self::item('examinations.view', 'examinations', 'View Examinations', 'عرض الامتحانات'),
            self::item('examinations.create', 'examinations', 'Create Examinations', 'إنشاء الامتحانات'),
            self::item('examinations.publish', 'examinations', 'Publish Examinations', 'نشر الامتحانات'),
            self::item('examinations.manage', 'examinations', 'Manage Examinations', 'إدارة الامتحانات'),

            // Grades & Results
            self::item('grades.view', 'grades', 'View Grades', 'عرض الدرجات'),
            self::item('grades.record', 'grades', 'Record Grades', 'رصد الدرجات'),
            self::item('grades.approve', 'grades', 'Approve Grades', 'اعتماد الدرجات'),
            self::item('results.view', 'results', 'View Results', 'عرض النتائج'),
            self::item('results.publish', 'results', 'Publish Results', 'نشر النتائج'),
            self::item('results.export', 'results', 'Export Results', 'تصدير النتائج'),

            // Parent Summons
            self::item('parent_summons.view', 'parent_summons', 'View Parent Summons', 'عرض استدعاءات أولياء الأمور'),
            self::item('parent_summons.create', 'parent_summons', 'Create Parent Summons', 'إنشاء استدعاء ولي أمر'),
            self::item('parent_summons.approve', 'parent_summons', 'Approve Parent Summons', 'اعتماد استدعاء ولي أمر'),
            self::item('parent_summons.close', 'parent_summons', 'Close Parent Summons', 'إغلاق استدعاء ولي أمر'),

            // Finance & Installments
            self::item('finance.view', 'finance', 'View Finance', 'عرض الشؤون المالية'),
            self::item('finance.create_payment', 'finance', 'Record Payments', 'تسجيل المدفوعات'),
            self::item('finance.refund', 'finance', 'Process Refunds', 'تنفيذ الاسترداد المالي'),
            self::item('finance.export', 'finance', 'Export Financial Reports', 'تصدير التقارير المالية'),
            self::item('installments.view', 'installments', 'View Installments', 'عرض الأقساط'),
            self::item('installments.create', 'installments', 'Create Installments', 'إنشاء خطط الأقساط'),
            self::item('installments.manage', 'installments', 'Manage Installments', 'إدارة الأقساط'),

            // HR
            self::item('hr.employees.view', 'hr', 'View Staff Records', 'عرض ملفات الموظفين'),
            self::item('hr.employees.manage', 'hr', 'Manage Staff Records', 'إدارة ملفات الموظفين'),

            // Library
            self::item('library.view', 'library', 'View Library Catalog', 'عرض فهرس المكتبة'),
            self::item('library.manage', 'library', 'Manage Library & Borrowing', 'إدارة المكتبة والاستعارة'),

            // Transportation
            self::item('transportation.view', 'transportation', 'View Transportation', 'عرض النقل المدرسي'),
            self::item('transportation.manage', 'transportation', 'Manage Transportation', 'إدارة النقل المدرسي'),

            // Clinic
            self::item('clinic.view', 'clinic', 'View Clinic Records', 'عرض سجلات العيادة'),
            self::item('clinic.manage', 'clinic', 'Manage Clinic Visits', 'إدارة زيارات العيادة'),

            // Activities
            self::item('activities.view', 'activities', 'View School Activities', 'عرض الأنشطة المدرسية'),
            self::item('activities.manage', 'activities', 'Manage School Activities', 'إدارة الأنشطة المدرسية'),

            // Inventory
            self::item('inventory.view', 'inventory', 'View Inventory', 'عرض المخزون'),
            self::item('inventory.manage', 'inventory', 'Manage Inventory', 'إدارة المخزون'),

            // Reports
            self::item('reports.view', 'reports', 'View Reports', 'عرض التقارير'),
            self::item('reports.export', 'reports', 'Export Reports', 'تصدير التقارير'),
        ];
    }

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return array_map(static fn (array $item): string => $item['name'], self::all());
    }

    /**
     * @return array{name: string, module: string, display_name_en: string, display_name_ar: string}
     */
    private static function item(string $name, string $module, string $en, string $ar): array
    {
        return [
            'name' => $name,
            'module' => $module,
            'display_name_en' => $en,
            'display_name_ar' => $ar,
        ];
    }
}
