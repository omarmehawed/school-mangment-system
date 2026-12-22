<?php

declare(strict_types=1);

namespace App\Modules\Auth\Support;

use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Models\Role;

final class RoleCatalog
{
    /**
     * Complete default school role catalog (24 roles) with bilingual labels,
     * authorization scopes, protection flags, and sensible initial permission mappings.
     *
     * @return list<array{
     *   name: string,
     *   display_name_en: string,
     *   display_name_ar: string,
     *   description_en: string,
     *   description_ar: string,
     *   scope: AuthorizationScope,
     *   is_protected: bool,
     *   permissions: list<string>
     * }>
     */
    public static function all(): array
    {
        return [
            // School Administration
            [
                'name' => Role::SCHOOL_ADMINISTRATOR,
                'display_name_en' => 'School Administrator',
                'display_name_ar' => 'مدير النظام بالمدرسة',
                'description_en' => 'Full administrative authority over this independent school installation.',
                'description_ar' => 'صلاحية إدارية كاملة على نظام هذه المدرسة المستقل.',
                'scope' => AuthorizationScope::SchoolWide,
                'is_protected' => true,
                'permissions' => PermissionCatalog::names(),
            ],
            self::role('Principal', 'مدير المدرسة', 'Executive academic and administrative leadership.', 'القيادة الأكاديمية والإدارية للمدرسة.', AuthorizationScope::SchoolWide, [
                'core.dashboard.view', 'school.settings.view', 'school.branches.view', 'users.view', 'roles.view',
                'students.view', 'students.promote', 'teachers.view', 'staff.view', 'teaching_assignments.view',
                'floor_supervisors.view', 'staff_contracts.view', 'staff_documents.view', 'leave_requests.view', 'leave_requests.approve',
                'academics.years.view', 'subjects.view', 'classes.view',
                'attendance.view', 'attendance.approve', 'grades.view', 'grades.approve', 'results.view', 'results.publish',
                'parent_summons.view', 'parent_summons.approve', 'finance.view', 'reports.view', 'reports.export',
            ]),
            self::role('Vice Principal', 'وكيل المدرسة', 'Assists the Principal with daily academic and student operations.', 'معاونة مدير المدرسة في العمليات الأكاديمية وشؤون الطلاب.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'users.view', 'students.view', 'students.update', 'teachers.view', 'classes.view',
                'subjects.view', 'timetable.view', 'attendance.view', 'attendance.approve', 'floor_supervision.view',
                'parent_summons.view', 'parent_summons.approve', 'reports.view',
            ]),
            self::role('Branch Manager', 'مدير الفرع', 'Manages operations within an assigned school branch.', 'إدارة العمليات داخل فرع مدرسي محدد.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'school.branches.view', 'users.view', 'students.view', 'teachers.view', 'teachers.update',
                'staff.view', 'staff.create', 'staff.update', 'staff.change_status',
                'teaching_assignments.view', 'teaching_assignments.create', 'teaching_assignments.update',
                'class_teachers.manage', 'floor_supervisors.view', 'floor_supervisors.manage',
                'staff_contracts.view', 'staff_documents.view', 'staff_documents.download',
                'leave_requests.view', 'leave_requests.approve', 'staff_self_service.access', 'leave_requests.create_own',
                'classes.view', 'attendance.view', 'attendance.approve', 'finance.view', 'reports.view',
            ]),
            self::role('Academic Supervisor', 'المشرف الأكاديمي', 'Oversees curriculum delivery, subjects, homework, and grading.', 'الإشراف على المناهج والمواد والواجبات والتقييم.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'academics.years.view', 'subjects.view', 'subjects.update', 'classes.view',
                'teachers.view', 'timetable.view', 'lms.lessons.view', 'homework.view', 'examinations.view',
                'grades.view', 'grades.approve', 'results.view', 'reports.view',
            ]),
            self::role('Department Head', 'رئيس القسم', 'Leads teachers and subject coordination within a department.', 'قيادة المعلمين وتنسيق المواد داخل القسم.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'subjects.view', 'teachers.view', 'staff.view',
                'academic_departments.view', 'academic_department_heads.view',
                'academic_department_members.view', 'academic_department_members.manage',
                'academic_department_responsibilities.view', 'academic_department_responsibilities.create',
                'academic_department_responsibilities.update', 'academic_department_responsibilities.assign',
                'academic_department_responsibilities.complete',
                'academic_department_reports.view', 'academic_department_reports.export',
                'teaching_assignments.view', 'teaching_assignments.create', 'teaching_assignments.update',
                'leave_requests.view', 'leave_requests.approve', 'staff_self_service.access', 'leave_requests.create_own',
                'lms.lessons.view', 'homework.view', 'examinations.view', 'grades.view', 'reports.view',
            ]),

            // Academic Staff
            self::role('Teacher', 'معلم', 'Teaches assigned subjects, records attendance, homework, and grades.', 'تدريس المواد المسندة وتسجيل الحضور والواجبات والدرجات.', AuthorizationScope::ClassScoped, [
                'core.dashboard.view', 'students.view', 'subjects.view', 'classes.view', 'timetable.view',
                'staff_self_service.access', 'leave_requests.create_own',
                'attendance.view', 'attendance.record', 'attendance.submit',
                'lms.lessons.view', 'lms.lessons.create', 'lms.lessons.publish',
                'homework.view', 'homework.create', 'homework.publish', 'homework.grade',
                'examinations.view', 'grades.view', 'grades.record',
            ]),
            self::role('Assistant Teacher', 'معلم مساعد', 'Supports classroom instruction and learning materials.', 'دعم التدريس الصفي والمواد التعليمية.', AuthorizationScope::ClassScoped, [
                'core.dashboard.view', 'students.view', 'subjects.view', 'classes.view', 'timetable.view',
                'staff_self_service.access', 'leave_requests.create_own',
                'attendance.view', 'lms.lessons.view', 'homework.view',
            ]),
            self::role('Floor Supervisor', 'مشرف الدور', 'Supervises floor discipline, attendance follow-up, and student incidents.', 'الإشراف على انضباط الدور ومتابعة الحضور ومخالفات الطلاب.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'students.view', 'classes.view', 'attendance.view', 'attendance.record',
                'staff_self_service.access', 'leave_requests.create_own', 'floor_supervisors.view',
                'floor_supervision.view', 'floor_supervision.manage', 'floor_supervision.report',
                'student_affairs.incidents.view', 'student_affairs.incidents.manage',
                'parent_summons.view', 'parent_summons.create',
            ]),

            // Student Affairs
            self::role('Student Affairs Officer', 'مسؤول شؤون الطلاب', 'Manages student records, class cards, incidents, and parent summons.', 'إدارة ملفات الطلاب وبطاقات الفصول والمخالفات واستدعاءات أولياء الأمور.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'students.view', 'students.create', 'students.update', 'students.export',
                'student_affairs.incidents.view', 'student_affairs.incidents.manage',
                'student_affairs.class_cards.view', 'student_affairs.class_cards.manage',
                'parent_summons.view', 'parent_summons.create', 'parent_summons.close', 'attendance.view',
            ]),
            self::role('Admission Officer', 'مسؤول القبول والتسجيل', 'Processes new student admission applications and onboarding.', 'إدارة طلبات الالتحاق وتسجيل الطلاب الجدد.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'admission.applications.view', 'admission.applications.create',
                'admission.applications.approve', 'admission.applications.reject', 'students.view', 'students.create',
            ]),

            // Other Departments
            self::role('Examination Officer', 'مسؤول الامتحانات والكنترول', 'Coordinates examinations, grading schedules, and results publication.', 'تنظيم الامتحانات ورصد الدرجات وإعلان النتائج.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'examinations.view', 'examinations.create', 'examinations.publish', 'examinations.manage',
                'grades.view', 'grades.record', 'grades.approve', 'results.view', 'results.publish', 'results.export',
            ]),
            self::role('Finance Manager', 'المدير المالي', 'Oversees tuition fees, installments, refunds, and financial reports.', 'الإشراف على المصروفات والأقساط والاستردادات والتقارير المالية.', AuthorizationScope::SchoolWide, [
                'core.dashboard.view', 'finance.view', 'finance.create_payment', 'finance.refund', 'finance.export',
                'installments.view', 'installments.create', 'installments.manage', 'reports.view', 'reports.export',
            ]),
            self::role('Accountant', 'محاسب', 'Handles accounting entries, installment tracking, and financial reporting.', 'إدارة القيود المحاسبية ومتابعة الأقساط والتقارير المالية.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'finance.view', 'finance.create_payment', 'finance.export',
                'installments.view', 'installments.manage', 'reports.view',
            ]),
            self::role('Cashier', 'أمين خزينة', 'Records tuition and fee payments at the school desk.', 'تحصيل وتسجيل مدفوعات المصروفات الدراسية.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'finance.view', 'finance.create_payment', 'installments.view',
            ]),
            self::role('HR Manager', 'مدير الموارد البشرية', 'Manages school staff records and HR operations.', 'إدارة شؤون العاملين وملفات الموظفين.', AuthorizationScope::SchoolWide, [
                'core.dashboard.view', 'hr.employees.view', 'hr.employees.manage', 'teachers.view', 'teachers.update',
                'staff.view', 'staff.create', 'staff.update', 'staff.archive', 'staff.change_status', 'staff.view_sensitive', 'staff.link_account',
                'staff_contracts.view', 'staff_contracts.manage',
                'staff_documents.view', 'staff_documents.manage', 'staff_documents.download',
                'leave_types.manage', 'leave_requests.view', 'leave_requests.approve', 'leave_balances.manage',
                'staff_self_service.access', 'leave_requests.create_own', 'reports.view',
            ]),
            self::role('HR Officer', 'أخصائي موارد بشرية', 'Maintains employee files and HR records.', 'تحديث ملفات وسجلات الموظفين.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'hr.employees.view', 'hr.employees.manage',
                'staff.view', 'staff.create', 'staff.update',
                'staff_contracts.view', 'staff_contracts.manage',
                'staff_documents.view', 'staff_documents.manage', 'staff_documents.download',
                'leave_requests.view', 'leave_balances.manage', 'staff_self_service.access', 'leave_requests.create_own',
            ]),
            self::role('Librarian', 'أمين المكتبة', 'Manages library catalog and book borrowing.', 'إدارة فهرس المكتبة والاستعارة.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'library.view', 'library.manage',
            ]),
            self::role('Transportation Officer', 'مسؤول النقل المدرسي', 'Manages school bus routes and student transport.', 'إدارة خطوط الحافلات والنقل المدرسي.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'transportation.view', 'transportation.manage', 'students.view',
            ]),
            self::role('Clinic Staff', 'طاقم العيادة المدرسية', 'Manages student clinic visits and health notes.', 'إدارة زيارات العيادة المدرسية.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'clinic.view', 'clinic.manage', 'students.view',
            ]),
            self::role('Activity Coordinator', 'منسق الأنشطة المدرسية', 'Organizes student clubs, trips, and extracurricular activities.', 'تنظيم الأنشطة والرحلات المدرسية.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'activities.view', 'activities.manage', 'students.view',
            ]),
            self::role('Inventory Officer', 'مسؤول المخازن والعهد', 'Tracks school supplies, assets, and inventory.', 'متابعة المخزون والعهد المدرسية.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'inventory.view', 'inventory.manage',
            ]),

            // External Users
            self::role('Student', 'طالب', 'Accesses own timetable, lessons, homework, and published results.', 'الاطلاع على الجدول والدروس والواجبات والنتائج المعلنة.', AuthorizationScope::ClassScoped, [
                'core.dashboard.view', 'timetable.view', 'lms.lessons.view', 'homework.view', 'homework.submit', 'results.view',
            ]),
            self::role('Parent', 'ولي أمر', 'Tracks linked children attendance, homework, summons, results, and installments.', 'متابعة حضور وواجبات ونتائج وأقساط واستدعاءات الأبناء.', AuthorizationScope::ClassScoped, [
                'core.dashboard.view', 'attendance.view', 'homework.view', 'results.view', 'parent_summons.view', 'guardian_summons.access', 'installments.view',
            ]),
        ];
    }

    /**
     * @param  list<string>  $permissions
     * @return array{
     *   name: string,
     *   display_name_en: string,
     *   display_name_ar: string,
     *   description_en: string,
     *   description_ar: string,
     *   scope: AuthorizationScope,
     *   is_protected: bool,
     *   permissions: list<string>
     * }
     */
    private static function role(
        string $nameEn,
        string $nameAr,
        string $descEn,
        string $descAr,
        AuthorizationScope $scope,
        array $permissions,
    ): array {
        return [
            'name' => $nameEn,
            'display_name_en' => $nameEn,
            'display_name_ar' => $nameAr,
            'description_en' => $descEn,
            'description_ar' => $descAr,
            'scope' => $scope,
            'is_protected' => false,
            'permissions' => $permissions,
        ];
    }
}
