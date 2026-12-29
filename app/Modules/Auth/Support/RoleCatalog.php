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
                'students.view', 'students.profile.view', 'students.academic.view', 'students.finance.view', 'students.affairs.view', 'students.documents.view', 'students.guardians.view', 'students.platform_access.manage', 'students.promote', 'teachers.view', 'staff.view', 'teaching_assignments.view',
                'floor_supervisors.view', 'staff_contracts.view', 'staff_documents.view', 'leave_requests.view', 'leave_requests.approve',
                'academics.years.view', 'subjects.view', 'classes.view', 'timetables.view', 'timetables.approve', 'timetables.publish', 'timetables.override_department', 'timetable_changes.view',
                'attendance.view', 'attendance.approve', 'attendance.lock', 'attendance.reopen', 'attendance.day_close', 'attendance.corrections.approve', 'attendance.reports.view', 'attendance.reports.export', 'global_search.use',
                'learning_spaces.view', 'learning_lessons.view', 'learning_resources.view', 'learning_resources.download', 'homework.view', 'homework_submissions.view', 'learning_progress.view', 'learning_progress.view_class', 'learning_progress.view_student', 'learning_reports.view', 'learning_reports.export',
                'examinations.view', 'examinations.papers.approve', 'examinations.grading.moderate', 'examinations.publish', 'examinations.reports.view', 'examinations.reports.export', 'examinations.online.monitor', 'examinations.accommodations.manage',
                'grades.view', 'grades.approve', 'results.view', 'results.scores.approve', 'results.calculate', 'results.moderate', 'results.publish', 'promotion.manage', 'promotion.override', 'promotion.execute', 'report_cards.manage', 'report_cards.issue', 'appeals.review',
                'parent_summons.view', 'parent_summons.approve', 'portal.guardian_access.manage', 'teacher_portal.requests.review', 'announcements.publish', 'finance.view', 'finance.dashboard.view', 'finance.invoices.view', 'finance.discounts.approve', 'finance.refunds.approve', 'finance.reconciliation.view', 'finance.reports.view', 'finance.reports.export', 'finance.payroll.view', 'finance.payroll.approve', 'finance.expenses.view', 'consents.view', 'consents.manage', 'consents.remind', 'reports.view', 'reports.export', 'reports.ministry.view', 'reports.ministry.export',
            ]),
            self::role('Vice Principal', 'وكيل المدرسة', 'Assists the Principal with daily academic and student operations.', 'معاونة مدير المدرسة في العمليات الأكاديمية وشؤون الطلاب.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'users.view', 'students.view', 'students.profile.view', 'students.profile.edit', 'students.academic.view', 'students.affairs.view', 'students.documents.view', 'students.guardians.view', 'students.update', 'teachers.view', 'classes.view',
                'subjects.view', 'timetable.view', 'timetables.view', 'attendance.view', 'attendance.approve', 'floor_supervision.view',
                'examinations.view', 'examinations.committees.manage', 'examinations.incidents.manage', 'examinations.reports.view',
                'results.view', 'results.moderate', 'promotion.manage', 'report_cards.issue', 'appeals.review',
                'parent_summons.view', 'parent_summons.approve', 'announcements.publish', 'consents.view', 'consents.manage', 'consents.remind', 'reports.view', 'reports.ministry.view',
            ]),
            self::role('Branch Manager', 'مدير الفرع', 'Manages operations within an assigned school branch.', 'إدارة العمليات داخل فرع مدرسي محدد.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'school.branches.view', 'users.view', 'students.view', 'students.profile.view', 'students.academic.view', 'students.finance.view', 'students.affairs.view', 'students.documents.view', 'students.guardians.view', 'teachers.view', 'teachers.update',
                'staff.view', 'staff.create', 'staff.update', 'staff.change_status',
                'teaching_assignments.view', 'teaching_assignments.create', 'teaching_assignments.update', 'teaching_assignments.manage',
                'timetable.view', 'timetables.view', 'timetables.update', 'timetable_changes.view',
                'class_teachers.manage', 'floor_supervisors.view', 'floor_supervisors.manage',
                'staff_contracts.view', 'staff_documents.view', 'staff_documents.download',
                'leave_requests.view', 'leave_requests.approve', 'staff_self_service.access', 'leave_requests.create_own',
                'classes.view', 'attendance.view', 'attendance.gate.view', 'attendance.gate.record', 'attendance.approve', 'attendance.lock', 'attendance.day_close', 'attendance.corrections.approve', 'attendance.reports.view', 'attendance.reports.export', 'global_search.use', 'announcements.publish', 'examinations.view', 'examinations.committees.manage', 'examinations.incidents.manage', 'examinations.reports.view', 'examinations.reports.export', 'examinations.online.monitor', 'examinations.accommodations.manage', 'results.view', 'promotion.manage', 'promotion.execute', 'report_cards.issue', 'appeals.review', 'portal.guardian_access.manage', 'teacher_portal.requests.review', 'finance.view', 'finance.dashboard.view', 'finance.invoices.view', 'finance.discounts.approve', 'finance.reconciliation.view', 'finance.reports.view', 'finance.reports.export', 'finance.payroll.view', 'finance.expenses.view', 'consents.view', 'consents.manage', 'consents.remind', 'reports.view', 'reports.ministry.view', 'reports.ministry.export',
            ]),
            self::role('Academic Supervisor', 'المشرف الأكاديمي', 'Oversees curriculum delivery, subjects, homework, and grading.', 'الإشراف على المناهج والمواد والواجبات والتقييم.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'academics.years.view', 'subjects.view', 'subjects.update', 'classes.view', 'students.profile.view', 'students.academic.view',
                'teachers.view', 'timetable.view', 'timetables.view', 'timetables.validate', 'lms.lessons.view', 'homework.view', 'examinations.view', 'examinations.bank.view', 'examinations.bank.manage', 'examinations.papers.manage', 'examinations.papers.approve', 'examinations.grading.moderate', 'examinations.reports.view', 'examinations.reports.export',
                'learning_spaces.view', 'learning_content.author', 'learning_content.author_all', 'learning_content.copy_year', 'learning_units.manage', 'learning_lessons.view', 'learning_lessons.manage', 'learning_lessons.publish', 'learning_resources.view', 'learning_resources.upload', 'learning_resources.download', 'questions.view', 'questions.manage', 'homework_submissions.view', 'learning_progress.view', 'learning_progress.view_class', 'learning_progress.view_student', 'learning_reports.view', 'learning_reports.export',
                'grades.view', 'grades.approve', 'results.view', 'results.scores.approve', 'results.calculate', 'results.moderate', 'promotion.manage', 'report_cards.manage', 'appeals.review', 'reports.view',
            ]),
            self::role('Department Head', 'رئيس القسم', 'Leads teachers and subject coordination within a department.', 'قيادة المعلمين وتنسيق المواد داخل القسم.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'subjects.view', 'teachers.view', 'staff.view',
                'academic_departments.view', 'academic_department_heads.view',
                'academic_department_members.view', 'academic_department_members.manage',
                'academic_department_responsibilities.view', 'academic_department_responsibilities.create',
                'academic_department_responsibilities.update', 'academic_department_responsibilities.assign',
                'academic_department_responsibilities.complete',
                'academic_department_reports.view', 'academic_department_reports.export',
                'teaching_assignments.view', 'teaching_assignments.create', 'teaching_assignments.update', 'teaching_assignments.manage',
                'timetable.view', 'timetables.view', 'timetables.update', 'timetable_changes.view',
                'leave_requests.view', 'leave_requests.approve', 'staff_self_service.access', 'leave_requests.create_own',
                'lms.lessons.view', 'homework.view', 'examinations.view', 'examinations.bank.view', 'examinations.bank.manage', 'examinations.papers.manage', 'examinations.papers.approve', 'examinations.grading.grade', 'examinations.grading.moderate', 'examinations.reports.view', 'grades.view', 'results.view', 'results.scores.enter', 'results.scores.approve', 'results.moderate', 'appeals.review', 'reports.view',
                'learning_spaces.view', 'learning_content.author', 'learning_content.author_all', 'learning_units.manage', 'learning_lessons.view', 'learning_lessons.manage', 'learning_lessons.publish', 'learning_resources.view', 'learning_resources.upload', 'learning_resources.download', 'questions.view', 'questions.manage', 'homework_submissions.view', 'learning_progress.view', 'learning_progress.view_class', 'learning_reports.view',
            ]),

            // Academic Staff
            self::role('Teacher', 'معلم', 'Teaches assigned subjects, records attendance, homework, and grades.', 'تدريس المواد المسندة وتسجيل الحضور والواجبات والدرجات.', AuthorizationScope::ClassScoped, [
                'core.dashboard.view', 'students.view', 'students.profile.view', 'students.academic.view', 'subjects.view', 'classes.view', 'timetable.view',
                'staff_self_service.access', 'leave_requests.create_own',
                'attendance.view', 'attendance.record', 'attendance.submit', 'attendance.corrections.request', 'global_search.use',
                'lms.lessons.view', 'lms.lessons.create', 'lms.lessons.publish',
                'homework.view', 'homework.create', 'homework.update', 'homework.publish', 'homework.close', 'homework.archive', 'homework.grade', 'homework.assign_multiple_classes', 'homework.mark_completion',
                'homework_submissions.view', 'homework_submissions.review', 'homework_submissions.grade', 'homework_submissions.return', 'homework_submissions.release', 'homework_submissions.export',
                'learning_spaces.view', 'learning_spaces.copy_content', 'learning_content.author', 'learning_units.manage', 'learning_lessons.view', 'learning_lessons.manage', 'learning_lessons.publish',
                'learning_resources.view', 'learning_resources.upload', 'learning_resources.manage', 'learning_resources.download',
                'questions.view', 'questions.manage', 'learning_progress.view', 'learning_progress.view_class', 'learning_progress.view_student', 'learning_reports.view', 'learning_reports.export',
                'examinations.view', 'examinations.bank.view', 'examinations.bank.manage', 'examinations.papers.manage', 'examinations.invigilate', 'examinations.grading.grade', 'examinations.incidents.manage', 'examinations.online.monitor', 'grades.view', 'grades.record', 'results.view', 'results.scores.enter',
                'teacher_portal.access', 'teacher_portal.notes.manage', 'teacher_portal.referrals.create', 'teacher_portal.requests.create',
            ]),
            self::role('Assistant Teacher', 'معلم مساعد', 'Supports classroom instruction and learning materials.', 'دعم التدريس الصفي والمواد التعليمية.', AuthorizationScope::ClassScoped, [
                'core.dashboard.view', 'students.view', 'students.profile.view', 'students.academic.view', 'subjects.view', 'classes.view', 'timetable.view',
                'staff_self_service.access', 'leave_requests.create_own',
                'attendance.view', 'lms.lessons.view', 'homework.view', 'learning_spaces.view', 'learning_lessons.view', 'learning_resources.view', 'learning_resources.download', 'homework_submissions.view', 'learning_progress.view', 'examinations.view', 'examinations.invigilate',
            ]),
            self::role('Floor Supervisor', 'مشرف الدور', 'Supervises floor discipline, attendance follow-up, and student incidents.', 'الإشراف على انضباط الدور ومتابعة الحضور ومخالفات الطلاب.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'students.view', 'classes.view', 'attendance.view', 'attendance.record', 'attendance.submit', 'floor_supervisors.supervise', 'floor_supervisors.handover', 'global_search.use',
                'staff_self_service.access', 'leave_requests.create_own', 'floor_supervisors.view',
                'floor_supervision.view', 'floor_supervision.manage', 'floor_supervision.report',
                'student_affairs.incidents.view', 'student_affairs.incidents.manage',
                'examinations.view', 'examinations.invigilate', 'examinations.incidents.manage', 'examinations.online.monitor',
                'parent_summons.view', 'parent_summons.create',
            ]),

            // Student Affairs
            self::role('Student Affairs Officer', 'مسؤول شؤون الطلاب', 'Manages student records, class cards, incidents, and parent summons.', 'إدارة ملفات الطلاب وبطاقات الفصول والمخالفات واستدعاءات أولياء الأمور.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'student_affairs.view', 'students.view', 'students.profile.view', 'students.profile.edit', 'students.affairs.view', 'students.documents.view', 'students.documents.create', 'students.documents.edit', 'students.documents.delete', 'students.guardians.view', 'students.guardians.create', 'students.guardians.edit', 'students.guardians.delete', 'students.platform_access.manage', 'students.create', 'students.update', 'students.export',
                'student_affairs.incidents.view', 'student_affairs.incidents.manage',
                'student_affairs.class_cards.view', 'student_affairs.class_cards.manage',
                'parent_summons.view', 'parent_summons.create', 'parent_summons.close', 'consents.view', 'consents.manage', 'consents.remind', 'reports.ministry.view', 'reports.ministry.export', 'attendance.view', 'attendance.gate.view', 'attendance.gate.record', 'attendance.excuses.submit_for_student', 'attendance.excuses.review', 'attendance.early_departure.request', 'attendance.early_departure.approve', 'attendance.early_departure.record_exit', 'attendance.pickups.manage', 'attendance.handovers.receive', 'attendance.day_close', 'attendance.followups.manage', 'attendance.reports.view', 'attendance.reports.export', 'examinations.accommodations.manage', 'results.view', 'promotion.manage', 'report_cards.issue', 'portal.guardian_access.manage', 'global_search.use',
            ]),
            self::role('Admission Officer', 'مسؤول القبول والتسجيل', 'Processes new student admission applications and onboarding.', 'إدارة طلبات الالتحاق وتسجيل الطلاب الجدد.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'admission.applications.view', 'admission.applications.create',
                'admission.applications.approve', 'admission.applications.reject', 'students.view', 'students.create',
            ]),

            // Other Departments
            self::role('Examination Officer', 'مسؤول الامتحانات والكنترول', 'Coordinates examinations, grading schedules, and results publication.', 'تنظيم الامتحانات ورصد الدرجات وإعلان النتائج.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'examinations.view', 'examinations.create', 'examinations.manage', 'examinations.bank.view', 'examinations.bank.manage', 'examinations.papers.manage', 'examinations.papers.approve', 'examinations.committees.manage', 'examinations.invigilate', 'examinations.grading.grade', 'examinations.grading.moderate', 'examinations.publish', 'examinations.incidents.manage', 'examinations.reports.view', 'examinations.reports.export', 'examinations.online.monitor', 'examinations.accommodations.manage',
                'grades.view', 'grades.record', 'grades.approve', 'results.view', 'results.scores.enter', 'results.scores.approve', 'results.calculate', 'results.moderate', 'results.publish', 'results.export', 'promotion.manage', 'report_cards.manage', 'report_cards.issue', 'appeals.review',
            ]),
            self::role('Finance Manager', 'المدير المالي', 'Oversees tuition fees, installments, refunds, and financial reports.', 'الإشراف على المصروفات والأقساط والاستردادات والتقارير المالية.', AuthorizationScope::SchoolWide, [
                'core.dashboard.view', 'finance.view', 'finance.create_payment', 'finance.refund', 'finance.export',
                'finance.dashboard.view', 'finance.catalog.manage', 'finance.charges.manage', 'finance.invoices.view', 'finance.invoices.manage', 'finance.installments.manage', 'finance.discounts.approve', 'finance.payments.verify', 'finance.payments.reconcile', 'finance.refunds.approve', 'finance.reconciliation.view', 'finance.reports.view', 'finance.reports.export', 'finance.settings.manage', 'finance.payroll.view', 'finance.payroll.manage', 'finance.payroll.approve', 'finance.payroll.pay', 'finance.expenses.view', 'finance.expenses.manage', 'finance.expenses.pay', 'finance.expenses.void', 'finance.scope.all_branches',
                'installments.view', 'installments.create', 'installments.manage', 'reports.view', 'reports.export',
            ]),
            self::role('Accountant', 'محاسب', 'Handles accounting entries, installment tracking, and financial reporting.', 'إدارة القيود المحاسبية ومتابعة الأقساط والتقارير المالية.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'finance.view', 'finance.create_payment', 'finance.export',
                'finance.dashboard.view', 'finance.charges.manage', 'finance.invoices.view', 'finance.invoices.manage', 'finance.installments.manage', 'finance.payments.verify', 'finance.payments.reconcile', 'finance.refunds.request', 'finance.reconciliation.view', 'finance.reports.view', 'finance.reports.export', 'finance.payroll.view', 'finance.payroll.manage', 'finance.expenses.view', 'finance.expenses.manage', 'finance.expenses.pay',
                'installments.view', 'installments.manage', 'reports.view',
            ]),
            self::role('Cashier', 'أمين خزينة', 'Records tuition and fee payments at the school desk.', 'تحصيل وتسجيل مدفوعات المصروفات الدراسية.', AuthorizationScope::BranchScoped, [
                'core.dashboard.view', 'finance.view', 'finance.create_payment',
                'finance.dashboard.view', 'finance.invoices.view', 'finance.payments.record', 'finance.refunds.request',
                'installments.view',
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
            [
                'name' => 'custom_other',
                'display_name_en' => 'Other / Custom',
                'display_name_ar' => 'أخرى — صلاحيات مخصصة',
                'description_en' => 'Custom staff role with zero default permissions; grant hand-picked direct permissions.',
                'description_ar' => 'دور مخصص بدون صلاحيات افتراضية؛ تُمنح له الصلاحيات المباشرة يدوياً.',
                'scope' => AuthorizationScope::BranchScoped,
                'is_protected' => false,
                'permissions' => [],
            ],

            // External Users
            self::role('Student', 'طالب', 'Accesses own timetable, lessons, homework, and published results.', 'الاطلاع على الجدول والدروس والواجبات والنتائج المعلنة.', AuthorizationScope::ClassScoped, [
                'core.dashboard.view', 'timetable.view', 'lms.lessons.view', 'homework.view', 'homework.submit', 'learning_student.access', 'learning_resources.download', 'examinations.online.take', 'results.view', 'appeals.submit', 'portal.student.access', 'portal.requests.create',
            ]),
            self::role('Parent', 'ولي أمر', 'Tracks linked children attendance, homework, summons, results, and installments.', 'متابعة حضور وواجبات ونتائج وأقساط واستدعاءات الأبناء.', AuthorizationScope::ClassScoped, [
                'core.dashboard.view', 'attendance.view', 'guardian_attendance.access', 'homework.view', 'guardian_learning.access', 'results.view', 'appeals.submit', 'parent_summons.view', 'guardian_summons.access', 'installments.view', 'portal.parent.access', 'portal.requests.create',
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
