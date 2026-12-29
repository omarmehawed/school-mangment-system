<?php

declare(strict_types=1);

namespace App\Modules\Auth\Support;

final class PermissionCatalog
{
    /**
     * Increment whenever new permissions are introduced in a release so upgrades grant ONLY newly added permissions.
     */
    public const int CURRENT_VERSION = 25;

    /**
     * SHA-256 hash of sorted permission names for CURRENT_VERSION.
     * VersionedPermissionSeedingTest fails if the catalog changes without bumping CURRENT_VERSION and updating this hash.
     */
    public const string CURRENT_VERSION_HASH = '9b27ad58fce24967b0e6a841b6dfc061af28a6a073dec6c68b29ba58965a8e8f';

    public static function catalogHash(): string
    {
        $names = self::names();
        sort($names);

        return hash('sha256', implode("\n", $names));
    }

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
            self::item('students.profile.view', 'students', 'View Student Profile Overview', 'عرض ملف الطالب'),
            self::item('students.profile.edit', 'students', 'Edit Student Profile Info', 'تعديل بيانات ملف الطالب'),
            self::item('students.academic.view', 'students', 'View Student Academic & Exams Tab', 'عرض تبويب الأكاديمي والامتحانات للطالب'),
            self::item('students.finance.view', 'students', 'View Student Finance Tab', 'عرض تبويب الشؤون المالية للطالب'),
            self::item('students.affairs.view', 'students', 'View Student Affairs & Attendance Tab', 'عرض تبويب شؤون الطلاب والحضور'),
            self::item('students.documents.view', 'students', 'View Student Documents', 'عرض مستندات الطالب'),
            self::item('students.documents.create', 'students', 'Upload Student Documents', 'رفع مستندات الطالب'),
            self::item('students.documents.edit', 'students', 'Edit & Verify Student Documents', 'تعديل وتوثيق مستندات الطالب'),
            self::item('students.documents.delete', 'students', 'Delete Student Documents', 'حذف مستندات الطالب'),
            self::item('students.guardians.view', 'students', 'View Student Guardians', 'عرض أولياء أمور الطالب'),
            self::item('students.guardians.create', 'students', 'Add Student Guardians', 'إضافة أولياء أمور الطالب'),
            self::item('students.guardians.edit', 'students', 'Edit Student Guardians', 'تعديل أولياء أمور الطالب'),
            self::item('students.guardians.delete', 'students', 'Remove Student Guardians', 'حذف ارتباط ولي أمر الطالب'),
            self::item('students.platform_access.manage', 'students', 'Manage Student Platform Suspension', 'إدارة إيقاف وتفعيل منصة الطالب'),
            self::item('students.view_sensitive', 'students', 'View Sensitive Student Data', 'عرض بيانات الطلاب الحساسة'),
            self::item('students.view_medical', 'students', 'View Student Medical Summary', 'عرض الملخص الطبي للطالب'),
            self::item('students.link_account', 'students', 'Link Student User Accounts', 'ربط حسابات المستخدمين بالطلاب'),
            self::item('guardians.link_account', 'students', 'Link Guardian User Accounts', 'ربط حسابات المستخدمين بأولياء الأمور'),
            self::item('admissions.override_capacity', 'admission', 'Override Admission Capacity', 'تجاوز سعة القبول'),
            self::item('enrollments.override_capacity', 'students', 'Override Class Capacity', 'تجاوز سعة الفصل الدراسي'),
            self::item('student_cards.view', 'students', 'View Student Class Cards', 'عرض بطاقات الفصول للطلاب'),
            self::item('student_cards.print', 'students', 'Print Student Class Cards', 'طباعة بطاقات الفصول للطلاب'),
            self::item('guardians.view', 'students', 'View Guardians', 'عرض أولياء الأمور'),
            self::item('guardians.create', 'students', 'Create Guardians', 'إضافة أولياء الأمور'),
            self::item('guardians.update', 'students', 'Update Guardians', 'تعديل بيانات أولياء الأمور'),
            self::item('guardians.archive', 'students', 'Archive Guardians', 'أرشفة أولياء الأمور'),
            self::item('student_guardians.manage', 'students', 'Manage Student-Guardian Links', 'إدارة ارتباطات الطلاب بأولياء الأمور'),
            self::item('emergency_contacts.manage', 'students', 'Manage Emergency Contacts', 'إدارة جهات الاتصال للطوارئ'),
            self::item('previous_schools.manage', 'students', 'Manage Previous Schools', 'إدارة سجلات المدارس السابقة'),
            self::item('admission_periods.view', 'admission', 'View Admission Periods', 'عرض فترات القبول'),
            self::item('admission_periods.manage', 'admission', 'Manage Admission Periods', 'إدارة فترات القبول'),
            self::item('admission_applications.view', 'admission', 'View Admission Applications', 'عرض طلبات القبول'),
            self::item('admission_applications.create', 'admission', 'Create Admission Applications', 'إنشاء طلبات القبول'),
            self::item('admission_applications.review', 'admission', 'Review Admission Applications', 'مراجعة طلبات القبول'),
            self::item('admission_applications.accept', 'admission', 'Accept Admission Applications', 'قبول طلبات الالتحاق'),
            self::item('admission_applications.reject', 'admission', 'Reject Admission Applications', 'رفض طلبات الالتحاق'),
            self::item('admission_applications.withdraw', 'admission', 'Withdraw Admission Applications', 'سحب طلبات الالتحاق'),
            self::item('student_documents.view', 'students', 'View Student Documents', 'عرض مستندات الطلاب'),
            self::item('student_documents.upload', 'students', 'Upload Student Documents', 'رفع مستندات الطلاب'),
            self::item('student_documents.manage', 'students', 'Manage Student Documents', 'إدارة مستندات الطلاب'),
            self::item('student_documents.verify', 'students', 'Verify Student Documents', 'توثيق مستندات الطلاب'),
            self::item('student_documents.view_sensitive', 'students', 'View Sensitive Student Documents', 'عرض مستندات الطلاب السرية'),
            self::item('student_enrollments.view', 'students', 'View Student Enrollments', 'عرض تسجيلات الطلاب'),
            self::item('student_enrollments.create', 'students', 'Create Student Enrollments', 'تسجيل الطلاب رسمياً'),
            self::item('student_enrollments.update', 'students', 'Update Student Enrollments', 'تعديل تسجيلات الطلاب'),
            self::item('student_enrollments.register_directly', 'students', 'Direct Student Enrollment', 'التسجيل المباشر للطلاب'),
            self::item('student_class_placements.assign', 'students', 'Assign Student Class Placement', 'توزيع الطلاب على الفصول'),
            self::item('student_class_placements.bulk_assign', 'students', 'Bulk Class Placement', 'التوزيع الجماعي على الفصول'),
            self::item('student_transfers.view', 'students', 'View Student Transfers', 'عرض طلبات نقل الطلاب'),
            self::item('student_transfers.create', 'students', 'Create Student Transfer Requests', 'إنشاء طلبات نقل الطلاب'),
            self::item('student_transfers.approve', 'students', 'Approve or Reject Student Transfers', 'اعتماد أو رفض نقل الطلاب'),

            // Student Affairs Management (Phase 09)
            self::item('student_affairs.view', 'student_affairs', 'View Student Affairs Dashboard', 'عرض لوحة شؤون الطلاب'),
            self::item('student_affairs.records.view', 'student_affairs', 'View Student Affairs Notes', 'عرض ملاحظات شؤون الطلاب'),
            self::item('student_affairs.records.create', 'student_affairs', 'Create Student Affairs Notes', 'إنشاء ملاحظات شؤون الطلاب'),
            self::item('student_affairs.records.view_restricted', 'student_affairs', 'View Restricted Student Affairs Notes', 'عرض الملاحظات السرية لشؤون الطلاب'),
            self::item('student_affairs.cases.view', 'student_affairs', 'View Student Affairs Cases', 'عرض حالات شؤون الطلاب'),
            self::item('student_affairs.cases.manage', 'student_affairs', 'Manage Student Affairs Cases', 'إدارة حالات شؤون الطلاب'),
            self::item('behavioral_incidents.view', 'student_affairs', 'View Behavioral Incidents', 'عرض الوقائع السلوكية'),
            self::item('behavioral_incidents.create', 'student_affairs', 'Report Behavioral Incidents', 'الإبلاغ عن الوقائع السلوكية'),
            self::item('behavioral_incidents.review', 'student_affairs', 'Review Behavioral Incidents', 'مراجعة الوقائع السلوكية'),
            self::item('behavioral_incidents.view_restricted', 'student_affairs', 'View Restricted Behavioral Incidents', 'عرض الوقائع السلوكية السرية'),
            self::item('disciplinary_actions.view', 'student_affairs', 'View Disciplinary Actions', 'عرض الإجراءات التأديبية'),
            self::item('disciplinary_actions.propose', 'student_affairs', 'Propose Disciplinary Actions', 'اقتراح الإجراءات التأديبية'),
            self::item('disciplinary_actions.approve', 'student_affairs', 'Approve Disciplinary Actions', 'اعتماد الإجراءات التأديبية'),
            self::item('disciplinary_actions.review', 'student_affairs', 'Review Disciplinary Appeals', 'مراجعة التظلمات التأديبية'),
            self::item('parent_summons.view', 'student_affairs', 'View Parent Summons', 'عرض استدعاءات أولياء الأمور'),
            self::item('parent_summons.manage', 'student_affairs', 'Manage Parent Summons', 'إدارة استدعاءات أولياء الأمور'),
            self::item('parent_meetings.view', 'student_affairs', 'View Parent Meetings', 'عرض اجتماعات أولياء الأمور'),
            self::item('parent_meetings.manage', 'student_affairs', 'Manage Parent Meetings', 'إدارة اجتماعات أولياء الأمور'),
            self::item('student_requests.view', 'student_affairs', 'View Student Requests', 'عرض طلبات الطلاب'),
            self::item('student_requests.manage', 'student_affairs', 'Manage Student Requests', 'إدارة طلبات الطلاب'),
            self::item('student_certificates.view', 'student_affairs', 'View Student Certificates', 'عرض شهادات وخطابات الطلاب'),
            self::item('student_certificates.issue', 'student_affairs', 'Issue Student Certificates', 'إصدار شهادات وخطابات الطلاب'),
            self::item('student_transfer_cases.view', 'student_affairs', 'View Transfer Administration Cases', 'عرض حالات نقل الطلاب الإدارية'),
            self::item('student_transfer_cases.manage', 'student_affairs', 'Manage Transfer Administration Cases', 'إدارة حالات نقل الطلاب الإدارية'),
            self::item('student_withdrawal_cases.view', 'student_affairs', 'View Withdrawal Cases', 'عرض حالات انسحاب الطلاب'),
            self::item('student_withdrawal_cases.manage', 'student_affairs', 'Manage Withdrawal Cases', 'إدارة حالات انسحاب الطلاب'),
            self::item('follow_up_actions.view', 'student_affairs', 'View Follow-Up Actions', 'عرض إجراءات المتابعة'),
            self::item('follow_up_actions.manage', 'student_affairs', 'Manage Follow-Up Actions', 'إدارة إجراءات المتابعة'),
            self::item('student_affairs.manage_settings', 'student_affairs', 'Manage Student Affairs Settings', 'إدارة إعدادات شؤون الطلاب'),
            self::item('student_affairs.reports', 'student_affairs', 'View & Export Student Affairs Reports', 'عرض وتصدير تقارير شؤون الطلاب'),
            self::item('issued_documents.verify', 'student_affairs', 'Verify Issued Student Certificates', 'التحقق من الشهادات الصادرة'),
            self::item('guardian_summons.access', 'student_affairs', 'Guardian Summons Self-Service', 'عرض استدعاءات ولي الأمر للأبناء'),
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
            self::item('academic_department_heads.view', 'academics', 'View Academic Department Heads', 'عرض رؤساء الأقسام الأكاديمية'),
            self::item('academic_department_heads.assign', 'academics', 'Assign Academic Department Heads', 'تعيين رؤساء الأقسام الأكاديمية'),
            self::item('academic_department_heads.change', 'academics', 'Change Academic Department Heads', 'تغيير رؤساء الأقسام الأكاديمية'),
            self::item('academic_department_members.view', 'academics', 'View Academic Department Teachers', 'عرض معلمي القسم الأكاديمي'),
            self::item('academic_department_members.manage', 'academics', 'Manage Academic Department Teachers', 'إدارة معلمي القسم الأكاديمي'),
            self::item('academic_department_responsibilities.view', 'academics', 'View Department Responsibilities', 'عرض مهام ومسؤوليات القسم'),
            self::item('academic_department_responsibilities.create', 'academics', 'Create Department Responsibilities', 'إنشاء مهام القسم الأكاديمي'),
            self::item('academic_department_responsibilities.update', 'academics', 'Update Department Responsibilities', 'تحديث مهام القسم الأكاديمي'),
            self::item('academic_department_responsibilities.assign', 'academics', 'Assign Department Responsibilities', 'إسناد مهام القسم الأكاديمي'),
            self::item('academic_department_responsibilities.complete', 'academics', 'Complete Department Responsibilities', 'إتمام مهام القسم الأكاديمي'),
            self::item('academic_department_reports.view', 'academics', 'View Department Reports', 'عرض تقارير القسم الأكاديمي'),
            self::item('academic_department_reports.export', 'academics', 'Export Department Reports', 'تصدير تقارير القسم الأكاديمي'),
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

            // Timetable Management
            self::item('timetable.view', 'timetable', 'View Personal / Class Timetable', 'عرض الجدول الدراسي الشخصي / الفصل'),
            self::item('timetable_templates.view', 'timetable', 'View Basic Timings & Templates', 'عرض التوقيتات الأساسية والقوالب'),
            self::item('timetable_templates.create', 'timetable', 'Create Timing Templates', 'إنشاء قوالب التوقيتات'),
            self::item('timetable_templates.update', 'timetable', 'Update Timing Templates', 'تعديل قوالب التوقيتات'),
            self::item('timetable_periods.manage', 'timetable', 'Manage Bell Periods & Breaks', 'إدارة الحصص والفسح'),
            self::item('class_subject_requirements.manage', 'timetable', 'Manage Class Subject Loads', 'إدارة متطلبات المواد للفصول'),
            self::item('teaching_assignments.manage', 'timetable', 'Manage Department Teacher Allocations', 'إدارة إسناد المعلمين والنصاب'),
            self::item('timetables.view', 'timetable', 'View Timetable Management Workspace', 'عرض مساحة إدارة الجداول الدراسية'),
            self::item('timetables.create', 'timetable', 'Create & Clone Timetable Versions', 'إنشاء ونسخ إصدارات الجداول'),
            self::item('timetables.update', 'timetable', 'Edit Draft Timetable Entries', 'تعديل حصص مسودة الجدول'),
            self::item('timetables.delete_draft', 'timetable', 'Delete Draft Timetable Versions', 'حذف مسودات الجداول'),
            self::item('timetables.validate', 'timetable', 'Validate Timetable Completeness & Conflicts', 'فحص اكتمال وتعارضات الجدول'),
            self::item('timetables.generate', 'timetable', 'Run Assisted Draft Generator', 'تشغيل الإنشاء المساعد للجدول'),
            self::item('timetables.approve', 'timetable', 'Approve Timetable Versions', 'اعتماد إصدارات الجداول'),
            self::item('timetables.publish', 'timetable', 'Publish Complete Timetables', 'نشر الجداول الدراسية المكتملة'),
            self::item('timetables.override_department', 'timetable', 'Supervisory Override Across Departments', 'صلاحية الإشراف والتعديل عبر جميع الأقسام'),
            self::item('timetable_changes.view', 'timetable', 'View Timetable Change History & Requests', 'عرض سجل التعديلات وطلبات التغيير'),
            self::item('timetable_changes.manage', 'timetable', 'Manage Temporary Schedule Exceptions', 'إدارة الاستثناءات المؤقتة للجدول'),
            self::item('timetable_changes.approve', 'timetable', 'Approve Temporary Schedule Exceptions', 'اعتماد الاستثناءات المؤقتة للجدول'),
            self::item('timetable_settings.manage', 'timetable', 'Manage Timetable Policy Settings', 'إدارة سياسات الجدول الدراسي'),

            // Attendance & Floor Supervision (Phase 11 + Addendum v2)
            self::item('attendance.view', 'attendance', 'View Attendance', 'عرض الحضور والغياب'),
            self::item('attendance.record', 'attendance', 'Record Attendance', 'تسجيل الحضور والغياب'),
            self::item('attendance.submit', 'attendance', 'Submit Attendance', 'اعتماد رفع الحضور'),
            self::item('attendance.approve', 'attendance', 'Approve Attendance', 'الموافقة على الحضور'),
            self::item('attendance.lock', 'attendance', 'Lock Attendance Sessions', 'إغلاق جلسات الحضور'),
            self::item('attendance.reopen', 'attendance', 'Reopen Locked Attendance Sessions', 'إعادة فتح جلسات الحضور المغلقة'),
            self::item('attendance.override_calendar', 'attendance', 'Override Non-Working Day / Holiday Lock', 'تجاوز حظر أيام الإجازات والعطلات'),
            self::item('attendance.day_close', 'attendance', 'Close Attendance Day for Branch', 'إغلاق يوم الحضور للفرع'),
            self::item('attendance.followups.manage', 'attendance', 'Manage Attendance Follow-Up Tasks', 'إدارة مهام متابعة الغياب'),
            self::item('attendance.corrections.request', 'attendance', 'Request Attendance Correction', 'طلب تصحيح حضور'),
            self::item('attendance.corrections.approve', 'attendance', 'Approve Attendance Corrections', 'اعتماد تصحيحات الحضور'),
            self::item('attendance.excuses.submit_for_student', 'attendance', 'Submit Excuse for Student', 'تقديم عذر غياب لطالب'),
            self::item('attendance.excuses.review', 'attendance', 'Review Attendance Excuses', 'مراجعة أعذار الغياب'),
            self::item('attendance.early_departure.request', 'attendance', 'Request Early Departure', 'طلب استئذان مبكر'),
            self::item('attendance.early_departure.approve', 'attendance', 'Approve Early Departure', 'اعتماد الاستئذان المبكر'),
            self::item('attendance.early_departure.record_exit', 'attendance', 'Record Student Physical Exit', 'تسجيل خروج الطالب الفعلي'),
            self::item('attendance.early_departure.override_pickup', 'attendance', 'Override Unauthorized Pickup with Reason', 'تجاوز التحقق من المفوض بالاستلام مع سبب'),
            self::item('attendance.pickups.manage', 'attendance', 'Manage Authorized Pickups', 'إدارة المفوضين باستلام الطالب'),
            self::item('attendance.reports.view', 'attendance', 'View Attendance Reports', 'عرض تقارير الحضور'),
            self::item('attendance.reports.export', 'attendance', 'Export Attendance Reports', 'تصدير تقارير الحضور'),
            self::item('attendance.gate.view', 'attendance', 'View School Gate Movement Log', 'عرض سجل الدخول والخروج من البوابة'),
            self::item('attendance.gate.record', 'attendance', 'Record Manual School Gate Movement', 'تسجيل حركة البوابة المدرسية يدوياً'),
            self::item('floor_supervisors.supervise', 'attendance', 'Start & Hand Over Floor Supervision', 'بدء وتسليم إشراف الفصل'),
            self::item('floor_supervisors.handover', 'attendance', 'Hand Over Attendance Register', 'تسليم كشف الحضور'),
            self::item('attendance.handovers.receive', 'attendance', 'Receive / Return Attendance Handovers', 'استلام وإرجاع كشوف الحضور'),
            self::item('guardian_attendance.access', 'attendance', 'Guardian Attendance Portal Access', 'دخول ولي الأمر لمتابعة الحضور'),
            self::item('global_search.use', 'core', 'Use Header Global Search', 'استخدام البحث السريع العام'),

            // Floor Supervision
            self::item('floor_supervision.view', 'floor_supervision', 'View Floor Supervision', 'عرض إشراف الأدوار'),
            self::item('floor_supervision.manage', 'floor_supervision', 'Manage Floor Supervision', 'إدارة إشراف الأدوار'),
            self::item('floor_supervision.report', 'floor_supervision', 'Submit Floor Reports', 'رفع تقارير إشراف الدور'),

            // LMS
            self::item('lms.lessons.view', 'lms', 'View Lessons & Materials', 'عرض الدروس والمحتوى التعليمي'),
            self::item('lms.lessons.create', 'lms', 'Create Lessons & Materials', 'إنشاء الدروس والمحتوى'),
            self::item('lms.lessons.publish', 'lms', 'Publish Lessons', 'نشر الدروس'),

            // Homework
            // Homework & Learning Management (Phase 12A)
            self::item('homework.view', 'learning', 'View Homework', 'عرض الواجبات المنزلية'),
            self::item('homework.create', 'learning', 'Create Homework', 'إنشاء الواجبات المنزلية'),
            self::item('homework.update', 'learning', 'Update Homework', 'تعديل الواجبات المنزلية'),
            self::item('homework.publish', 'learning', 'Publish Homework', 'نشر الواجبات المنزلية'),
            self::item('homework.close', 'learning', 'Close Homework', 'إغلاق الواجبات المنزلية'),
            self::item('homework.archive', 'learning', 'Archive Homework', 'أرشفة الواجبات المنزلية'),
            self::item('homework.submit', 'learning', 'Submit Homework', 'تسليم الواجبات المنزلية'),
            self::item('homework.grade', 'learning', 'Grade Homework', 'تصحيح الواجبات المنزلية'),
            self::item('homework.assign_multiple_classes', 'learning', 'Assign Homework to Multiple Classes', 'إسناد الواجب لعدة فصول'),
            self::item('homework.mark_completion', 'learning', 'Mark Book Homework Completion', 'رصد إنجاز واجبات الكتاب'),
            self::item('homework_submissions.view', 'learning', 'View Homework Submissions', 'عرض تسليمات الواجبات'),
            self::item('homework_submissions.review', 'learning', 'Review Homework Submissions', 'مراجعة تسليمات الواجبات'),
            self::item('homework_submissions.grade', 'learning', 'Grade Homework Submissions', 'تصحيح تسليمات الواجبات'),
            self::item('homework_submissions.return', 'learning', 'Return Homework Submissions', 'إعادة تسليمات الواجبات للتعديل'),
            self::item('homework_submissions.release', 'learning', 'Release Homework Grades', 'إعلان درجات وملاحظات الواجبات'),
            self::item('homework_submissions.export', 'learning', 'Export Homework Submissions', 'تصدير تسليمات الواجبات'),
            self::item('learning_spaces.view', 'learning', 'View Learning Spaces', 'عرض مساحات التعلم'),
            self::item('learning_spaces.manage', 'learning', 'Manage Learning Spaces', 'إدارة مساحات التعلم'),
            self::item('learning_spaces.sync', 'learning', 'Sync Learning Spaces', 'مزامنة مساحات التعلم'),
            self::item('learning_spaces.copy_content', 'learning', 'Copy Learning Content', 'نسخ المحتوى التعليمي'),
            self::item('learning_content.author', 'learning', 'Author Shared Learning Content', 'تأليف المحتوى التعليمي المشترك'),
            self::item('learning_content.author_all', 'learning', 'Author All Learning Content', 'تأليف جميع المحتوى التعليمي'),
            self::item('learning_content.copy_year', 'learning', 'Copy Content to New Academic Year', 'نسخ المحتوى لعام دراسي جديد'),
            self::item('learning_units.manage', 'learning', 'Manage Learning Units', 'إدارة الوحدات التعليمية'),
            self::item('learning_lessons.view', 'learning', 'View Learning Lessons', 'عرض الدروس'),
            self::item('learning_lessons.manage', 'learning', 'Manage Learning Lessons', 'إدارة الدروس'),
            self::item('learning_lessons.publish', 'learning', 'Publish Learning Lessons', 'نشر الدروس للفصول'),
            self::item('learning_resources.view', 'learning', 'View Learning Resources', 'عرض مكتبة الموارد'),
            self::item('learning_resources.upload', 'learning', 'Upload Learning Resources', 'رفع الموارد التعليمية'),
            self::item('learning_resources.manage', 'learning', 'Manage Learning Resources', 'إدارة الموارد التعليمية'),
            self::item('learning_resources.download', 'learning', 'Download Learning Resources', 'تنزيل الموارد التعليمية'),
            self::item('questions.view', 'learning', 'View Shared Questions', 'عرض الأسئلة المشتركة'),
            self::item('questions.manage', 'learning', 'Manage Shared Questions', 'إدارة الأسئلة المشتركة'),
            self::item('learning_progress.view', 'learning', 'View Learning Progress', 'عرض التقدم التعليمي'),
            self::item('learning_progress.view_class', 'learning', 'View Class Learning Progress', 'عرض تقدم الفصل التعليمي'),
            self::item('learning_progress.view_student', 'learning', 'View Student Learning Progress', 'عرض تقدم الطالب التعليمي'),
            self::item('learning_reports.view', 'learning', 'View Learning Reports', 'عرض تقارير التعلم'),
            self::item('learning_reports.export', 'learning', 'Export Learning Reports', 'تصدير تقارير التعلم'),
            self::item('learning_student.access', 'learning', 'Access Student Learning Portal', 'الوصول لبوابة التعلم للطالب'),
            self::item('guardian_learning.access', 'learning', 'Access Guardian Learning View', 'عرض التعلم لولي الأمر'),

            // Examinations (Phase 13)
            self::item('examinations.view', 'examinations', 'View Examinations', 'عرض الامتحانات'),
            self::item('examinations.create', 'examinations', 'Create Examinations', 'إنشاء الامتحانات'),
            self::item('examinations.manage', 'examinations', 'Manage Examinations', 'إدارة الامتحانات'),
            self::item('examinations.bank.view', 'examinations', 'View Exam Question Bank', 'عرض بنك أسئلة الامتحانات'),
            self::item('examinations.bank.manage', 'examinations', 'Manage Exam Question Bank', 'إدارة بنك أسئلة الامتحانات'),
            self::item('examinations.papers.manage', 'examinations', 'Manage Exam Papers', 'إدارة أوراق الامتحانات'),
            self::item('examinations.papers.approve', 'examinations', 'Approve Exam Papers', 'اعتماد أوراق الامتحانات'),
            self::item('examinations.committees.manage', 'examinations', 'Manage Exam Committees & Seating', 'إدارة لجان الامتحانات وتوزيع المقاعد'),
            self::item('examinations.invigilate', 'examinations', 'Invigilate Examinations', 'المراقبة في الامتحانات'),
            self::item('examinations.grading.grade', 'examinations', 'Grade Examinations', 'تصحيح الامتحانات'),
            self::item('examinations.grading.moderate', 'examinations', 'Moderate Examination Grades', 'مراجعة واعتماد درجات الامتحانات'),
            self::item('examinations.publish', 'examinations', 'Publish Examinations & Results', 'نشر الامتحانات والنتائج'),
            self::item('examinations.incidents.manage', 'examinations', 'Manage Examination Incidents', 'إدارة مخالفات وحوادث الامتحانات'),
            self::item('examinations.reports.view', 'examinations', 'View Examination Reports', 'عرض تقارير الامتحانات'),
            self::item('examinations.reports.export', 'examinations', 'Export Examination Reports', 'تصدير تقارير الامتحانات'),
            self::item('examinations.online.take', 'examinations', 'Take Online Examinations', 'أداء الامتحانات الإلكترونية'),
            self::item('examinations.online.monitor', 'examinations', 'Monitor Online Examinations', 'مراقبة الامتحانات الإلكترونية'),
            self::item('examinations.accommodations.manage', 'examinations', 'Manage Exam Accommodations', 'إدارة التسهيلات والوقت الإضافي للامتحانات'),

            // Grades & Results (Stage 14)
            self::item('grades.view', 'grades', 'View Grades', 'عرض الدرجات'),
            self::item('grades.record', 'grades', 'Record Grades', 'رصد الدرجات'),
            self::item('grades.approve', 'grades', 'Approve Grades', 'اعتماد الدرجات'),
            self::item('results.view', 'results', 'View Results', 'عرض النتائج'),
            self::item('results.scores.enter', 'results', 'Enter Assessment Scores', 'إدخال درجات التقييم'),
            self::item('results.scores.approve', 'results', 'Approve Assessment Scores', 'اعتماد درجات التقييم'),
            self::item('results.calculate', 'results', 'Calculate Results', 'احتساب النتائج'),
            self::item('results.moderate', 'results', 'Moderate Results', 'مراجعة النتائج'),
            self::item('results.publish', 'results', 'Publish Results', 'نشر النتائج'),
            self::item('results.export', 'results', 'Export Results', 'تصدير النتائج'),
            self::item('promotion.manage', 'results', 'Manage Student Promotion', 'إدارة ترقية الطلاب'),
            self::item('promotion.override', 'results', 'Override Promotion Decisions', 'تجاوز قرارات الترقية'),
            self::item('promotion.execute', 'results', 'Execute Student Promotion', 'تنفيذ ترقية الطلاب'),
            self::item('report_cards.manage', 'results', 'Manage Report Card Templates', 'إدارة قوالب الشهادات'),
            self::item('report_cards.issue', 'results', 'Issue Academic Documents & Report Cards', 'إصدار الشهادات والمستندات الأكاديمية'),
            self::item('appeals.submit', 'results', 'Submit Grade Appeals', 'تقديم تظلمات الدرجات'),
            self::item('appeals.review', 'results', 'Review Grade Appeals', 'مراجعة تظلمات الدرجات'),

            // Student & Parent Portals (Stage 15)
            self::item('portal.student.access', 'portals', 'Access Student Portal', 'الدخول إلى بوابة الطالب'),
            self::item('portal.parent.access', 'portals', 'Access Parent Portal', 'الدخول إلى بوابة ولي الأمر'),
            self::item('portal.requests.create', 'portals', 'Create Portal Requests', 'إنشاء طلبات عبر البوابة'),
            self::item('portal.guardian_access.manage', 'portals', 'Manage Guardian Portal Access', 'إدارة صلاحية دخول ولي الأمر للبوابة'),

            // Teacher Portal (Stage 17)
            self::item('teacher_portal.access', 'teacher_portal', 'Access Teacher Portal', 'الدخول إلى بوابة المعلم'),
            self::item('teacher_portal.notes.manage', 'teacher_portal', 'Manage Teacher Student Notes', 'إدارة ملاحظات المعلم للطلاب'),
            self::item('teacher_portal.referrals.create', 'teacher_portal', 'Create Student Affairs Referrals', 'إنشاء إحالات لشؤون الطلاب'),
            self::item('teacher_portal.requests.create', 'teacher_portal', 'Create Teacher Portal Requests', 'إنشاء طلبات عبر بوابة المعلم'),
            self::item('teacher_portal.requests.review', 'teacher_portal', 'Review Teacher Portal Requests', 'مراجعة طلبات بوابة المعلم'),

            // Parent Summons (parent_summons.view is defined canonically under student_affairs)
            self::item('parent_summons.create', 'parent_summons', 'Create Parent Summons', 'إنشاء استدعاء ولي أمر'),
            self::item('parent_summons.approve', 'parent_summons', 'Approve Parent Summons', 'اعتماد استدعاء ولي أمر'),
            self::item('parent_summons.close', 'parent_summons', 'Close Parent Summons', 'إغلاق استدعاء ولي أمر'),
            self::item('lost_and_found.manage', 'student_affairs', 'Manage Lost & Found', 'إدارة المفقودات'),

            // Finance & Installments
            self::item('finance.view', 'finance', 'View Finance', 'عرض الشؤون المالية'),
            self::item('finance.create_payment', 'finance', 'Record Payments', 'تسجيل المدفوعات'),
            self::item('finance.refund', 'finance', 'Process Refunds', 'تنفيذ الاسترداد المالي'),
            self::item('finance.export', 'finance', 'Export Financial Reports', 'تصدير التقارير المالية'),
            self::item('finance.dashboard.view', 'finance', 'View Finance Dashboard', 'عرض لوحة الإدارة المالية'),
            self::item('finance.catalog.manage', 'finance', 'Manage Fee Catalog & Structures', 'إدارة دليل وهياكل الرسوم'),
            self::item('finance.pricing.manage', 'finance', 'Manage Fee Pricing & Price Lists', 'إدارة تسعير الرسوم وقوائم الأسعار'),
            self::item('finance.charges.manage', 'finance', 'Manage Student Charges', 'إدارة المستحقات المالية للطلاب'),
            self::item('finance.invoices.view', 'finance', 'View Financial Invoices', 'عرض الفواتير المالية'),
            self::item('finance.invoices.manage', 'finance', 'Manage Financial Invoices', 'إدارة الفواتير المالية'),
            self::item('finance.installments.manage', 'finance', 'Manage Installment Plans & Schedules', 'إدارة خطط وجداول الأقساط'),
            self::item('finance.discounts.approve', 'finance', 'Approve Discounts & Waivers', 'اعتماد الخصومات والإعفاءات'),
            self::item('finance.payments.record', 'finance', 'Record Student Payments', 'تسجيل مدفوعات الطلاب'),
            self::item('finance.payments.verify', 'finance', 'Verify Recorded Payments', 'مراجعة وتوثيق المدفوعات'),
            self::item('finance.refunds.create', 'finance', 'Create Payment Refunds', 'إنشاء طلبات استرداد المدفوعات'),
            self::item('finance.refunds.request', 'finance', 'Request Payment Refunds', 'طلب استرداد المدفوعات'),
            self::item('finance.refunds.approve', 'finance', 'Approve Payment Refunds', 'اعتماد استرداد المدفوعات'),
            self::item('finance.reconciliation.view', 'finance', 'View Financial Reconciliation', 'عرض التسويات المالية'),
            self::item('finance.reconciliation.manage', 'finance', 'Manage Financial Reconciliation', 'إدارة التسويات المالية'),
            self::item('finance.payments.reconcile', 'finance', 'Reconcile Payment Transactions', 'تسوية المعاملات المالية'),
            self::item('finance.reports.view', 'finance', 'View Financial Reports', 'عرض التقارير المالية'),
            self::item('finance.reports.export', 'finance', 'Export Financial Reports', 'تصدير التقارير المالية'),
            self::item('finance.payroll.view', 'finance', 'View Staff Payroll', 'عرض مرتبات الموظفين والمعلمين'),
            self::item('finance.payroll.manage', 'finance', 'Manage Salary Profiles & Payroll Runs', 'إدارة هياكل الرواتب وكشوف المرتبات'),
            self::item('finance.payroll.approve', 'finance', 'Approve Monthly Payroll Runs', 'اعتماد كشوف المرتبات الشهرية'),
            self::item('finance.payroll.pay', 'finance', 'Disburse & Pay Staff Salaries', 'صرف مرتبات الموظفين والمعلمين'),
            self::item('finance.expenses.view', 'finance', 'View School Operating Expenses', 'عرض المصروفات التشغيلية للمدرسة'),
            self::item('finance.expenses.manage', 'finance', 'Create & Manage School Operating Expenses', 'إدارة المصروفات التشغيلية للمدرسة'),
            self::item('finance.expenses.pay', 'finance', 'Record & Pay School Operating Expenses', 'تسجيل وصرف المصروفات التشغيلية'),
            self::item('finance.expenses.void', 'finance', 'Void Paid School Operating Expenses', 'إلغاء مدفوعات المصروفات التشغيلية'),
            self::item('finance.scope.all_branches', 'finance', 'School-Wide Finance Branch Access', 'صلاحية الوصول المالي لجميع الفروع'),
            self::item('announcements.publish', 'school_administration', 'Publish School Announcements', 'نشر الإعلانات المدرسية'),
            self::item('finance.settings.manage', 'finance', 'Manage Finance Settings', 'إدارة إعدادات الإدارة المالية'),
            self::item('installments.view', 'installments', 'View Installments', 'عرض الأقساط'),
            self::item('installments.create', 'installments', 'Create Installments', 'إنشاء خطط الأقساط'),
            self::item('installments.manage', 'installments', 'Manage Installments', 'إدارة الأقساط'),

            // HR & Staff Management (Phase 07)
            self::item('hr.employees.view', 'hr', 'View Staff Records', 'عرض ملفات الموظفين'),
            self::item('hr.employees.manage', 'hr', 'Manage Staff Records', 'إدارة ملفات الموظفين'),
            self::item('staff.view', 'staff', 'View Staff Directory', 'عرض دليل الموظفين'),
            self::item('staff.create', 'staff', 'Create Staff Profiles', 'إنشاء ملفات الموظفين'),
            self::item('staff.update', 'staff', 'Update Staff Profiles', 'تعديل ملفات الموظفين'),
            self::item('staff.archive', 'staff', 'Archive Staff Profiles', 'أرشفة ملفات الموظفين'),
            self::item('teachers.manage', 'staff', 'Manage Teachers & Assignments', 'إدارة المعلمين والتكليفات التدريسية'),
            self::item('academic_department_teachers.manage', 'academic', 'Manage Department Teachers', 'إدارة معلمي الأقسام الأكاديمية'),
            self::item('staff.change_status', 'staff', 'Change Staff Status', 'تغيير حالة الموظفين'),
            self::item('staff.view_sensitive', 'staff', 'View Sensitive Staff Data', 'عرض بيانات الموظفين الحساسة'),
            self::item('staff.link_account', 'staff', 'Link or Create Staff User Accounts', 'ربط أو إنشاء حسابات المستخدمين للموظفين'),
            self::item('staff.unlink_account', 'staff', 'Unlink Staff User Accounts', 'فك ربط حسابات المستخدمين عن الموظفين'),
            self::item('staff_categories.view', 'staff', 'View Staff Categories', 'عرض فئات الموظفين'),
            self::item('staff_categories.manage', 'staff', 'Manage Staff Categories', 'إدارة فئات الموظفين'),
            self::item('job_positions.view', 'staff', 'View Job Positions', 'عرض المسميات الوظيفية'),
            self::item('job_positions.manage', 'staff', 'Manage Job Positions', 'إدارة المسميات الوظيفية'),
            self::item('employment_types.view', 'staff', 'View Employment Types', 'عرض أنواع التوظيف'),
            self::item('employment_types.manage', 'staff', 'Manage Employment Types', 'إدارة أنواع التوظيف'),
            self::item('employment_records.view', 'staff', 'View Employment Records', 'عرض سجلات التوظيف'),
            self::item('employment_records.manage', 'staff', 'Manage Employment Records', 'إدارة سجلات التوظيف'),
            self::item('employee_branch_assignments.view', 'staff', 'View Employee Branch Assignments', 'عرض توزيع الموظفين على الفروع'),
            self::item('employee_branch_assignments.manage', 'staff', 'Manage Employee Branch Assignments', 'إدارة توزيع الموظفين على الفروع'),
            self::item('teacher_specializations.view', 'staff', 'View Teacher Specializations', 'عرض تخصصات المعلمين'),
            self::item('teacher_specializations.manage', 'staff', 'Manage Teacher Specializations', 'إدارة تخصصات المعلمين'),
            self::item('teacher_availability.view', 'staff', 'View Teacher Availability', 'عرض أوقات توافر المعلمين'),
            self::item('teacher_availability.manage', 'staff', 'Manage Teacher Availability', 'إدارة أوقات توافر المعلمين'),
            self::item('employee_qualifications.manage', 'staff', 'Manage Employee Qualifications', 'إدارة المؤهلات العلمية للموظفين'),
            self::item('employee_experiences.manage', 'staff', 'Manage Employee Experiences', 'إدارة الخبرات العملية للموظفين'),
            self::item('employee_certifications.manage', 'staff', 'Manage Employee Certifications', 'إدارة الشهادات والدورات التدريبية'),
            self::item('staff_documents.view_sensitive', 'staff', 'View Sensitive Staff Documents', 'عرض مستندات الموظفين السرية'),
            self::item('teaching_assignments.view', 'staff', 'View Teaching Assignments', 'عرض إسناد المواد الدراسية'),
            self::item('teaching_assignments.create', 'staff', 'Create Teaching Assignments', 'إنشاء إسناد المواد الدراسية'),
            self::item('teaching_assignments.update', 'staff', 'Update Teaching Assignments', 'تعديل إسناد المواد الدراسية'),
            self::item('teaching_assignments.override_subject_rule', 'staff', 'Override Teachable Subject Rule', 'تجاوز شرط تخصص المادة الدراسية'),
            self::item('class_teachers.manage', 'staff', 'Manage Class Teachers', 'إدارة رواد الفصول'),
            self::item('floor_supervisors.view', 'staff', 'View Floor Supervisor Assignments', 'عرض تعيينات مشرفي الأدوار'),
            self::item('floor_supervisors.manage', 'staff', 'Manage Floor Supervisor Assignments', 'إدارة تعيينات مشرفي الأدوار'),
            self::item('staff_contracts.view', 'staff', 'View Staff Contracts', 'عرض عقود الموظفين'),
            self::item('staff_contracts.manage', 'staff', 'Manage Staff Contracts', 'إدارة عقود الموظفين'),
            self::item('staff_documents.view', 'staff', 'View Staff Documents', 'عرض مستندات الموظفين'),
            self::item('staff_documents.manage', 'staff', 'Manage Staff Documents', 'إدارة مستندات الموظفين'),
            self::item('staff_documents.download', 'staff', 'Download Staff Documents', 'تنزيل مستندات الموظفين'),
            self::item('leave_types.manage', 'staff', 'Manage Leave Types', 'إدارة أنواع الإجازات'),
            self::item('leave_requests.view', 'staff', 'View Leave Requests', 'عرض طلبات الإجازات'),
            self::item('leave_requests.create_own', 'staff', 'Submit Own Leave Requests', 'تقديم طلبات الإجازة الشخصية'),
            self::item('leave_requests.approve', 'staff', 'Approve or Reject Leave Requests', 'اعتماد أو رفض طلبات الإجازات'),
            self::item('leave_balances.manage', 'staff', 'Manage Leave Balances', 'إدارة أرصدة الإجازات'),
            self::item('staff_self_service.access', 'staff', 'Access Staff Self-Service', 'الوصول للخدمة الذاتية للموظفين'),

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
            self::item('reports.ministry.view', 'reports', 'View Ministry & Statistical Reports', 'عرض تقارير الوزارة والإحصاء'),
            self::item('reports.ministry.export', 'reports', 'Export Ministry & Statistical Reports', 'تصدير تقارير الوزارة والإحصاء'),

            // Digital Consent Forms
            self::item('consents.view', 'student_affairs', 'View Digital Consent Forms', 'عرض الإقرارات والتفويضات الرقمية'),
            self::item('consents.manage', 'student_affairs', 'Create, Edit & Publish Consent Forms', 'إنشاء وتعديل ونشر الإقرارات الرقمية'),
            self::item('consents.remind', 'student_affairs', 'Send Consent Reminders to Parents', 'إرسال تذكيرات الإقرارات لأولياء الأمور'),

            // System Audit Logs & Trash Governance
            self::item('audit_logs.view', 'core', 'View System Audit & Deletions Log', 'عرض سجل التعديلات والمحذوفات'),
            self::item('students.trash.view', 'students', 'View Deleted Students Trash', 'عرض سلة محذوفات الطلاب'),
            self::item('students.trash.restore', 'students', 'Restore Deleted Students', 'استعادة الطلاب المحذوفين'),
            self::item('students.trash.force_delete', 'students', 'Permanently Delete Students from Trash', 'الحذف النهائي للطلاب من سلة المحذوفات'),
            self::item('users.trash.view', 'users', 'View Deleted Users Trash', 'عرض سلة محذوفات المستخدمين'),
            self::item('users.trash.restore', 'users', 'Restore Deleted Users', 'استعادة المستخدمين المحذوفين'),
            self::item('users.trash.force_delete', 'users', 'Permanently Delete Users from Trash', 'الحذف النهائي للمستخدمين من سلة المحذوفات'),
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
