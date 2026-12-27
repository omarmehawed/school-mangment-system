import type { LucideIcon } from 'lucide-react';
import {
    ArrowLeftRight,
    Award,
    Bell,
    BookOpen,
    Building2,
    Calendar,
    CalendarClock,
    ClipboardCheck,
    ClipboardList,
    Clock,
    DoorOpen,
    FileText,
    FolderOpen,
    GitBranch,
    Globe,
    GraduationCap,
    HelpCircle,
    Home,
    IdCard,
    Inbox,
    Layers,
    LayoutGrid,
    ListChecks,
    Megaphone,
    MessageSquare,
    PackageSearch,
    Palette,
    Puzzle,
    Receipt,
    Scale,
    Settings,
    ShieldCheck,
    Sliders,
    Sparkles,
    TrendingUp,
    User,
    UserCheck,
    Users,
    Wallet,
} from 'lucide-react';
import type { TranslationKey } from '@/i18n/en';

export type NavigationGroupId =
    | 'overview'
    | 'daily_operations'
    | 'academics_exams'
    | 'finance'
    | 'staff_access'
    | 'school_settings';

export type NavigationItemConfig = {
    id: string;
    labelKey: TranslationKey;
    href: string;
    icon: LucideIcon;
    group: NavigationGroupId;
    order: number;
    permission?: string;
    anyPermissions?: string[];
    moduleKey?: string;
    resolveHref?: (permissions: string[]) => string;
    disabled?: boolean;
};

export type NavigationGroupConfig = {
    id: NavigationGroupId;
    labelKey: TranslationKey;
    icon: LucideIcon;
    order: number;
    collapsible: boolean;
    items: NavigationItemConfig[];
};

const GROUP_ORDER: Array<{
    id: NavigationGroupId;
    labelKey: TranslationKey;
    icon: LucideIcon;
    order: number;
    collapsible: boolean;
}> = [
    { id: 'overview', labelKey: 'navigation.groups.overview', icon: LayoutGrid, order: 1, collapsible: false },
    { id: 'daily_operations', labelKey: 'navigation.groups.daily_operations', icon: ClipboardList, order: 2, collapsible: true },
    { id: 'academics_exams', labelKey: 'navigation.groups.academics_exams', icon: GraduationCap, order: 3, collapsible: true },
    { id: 'finance', labelKey: 'navigation.groups.finance', icon: Scale, order: 4, collapsible: true },
    { id: 'staff_access', labelKey: 'navigation.groups.staff_access', icon: Users, order: 5, collapsible: true },
    { id: 'school_settings', labelKey: 'navigation.groups.school_settings', icon: Settings, order: 6, collapsible: true },
];

/**
 * Single authoritative navigation registry for Administration (5 clean sections)
 * and dedicated Student, Parent, and Teacher portals.
 */
export const navigationItems: NavigationItemConfig[] = [
    // 1. Overview
    {
        id: 'dashboard',
        labelKey: 'navigation.dashboard',
        href: '/dashboard',
        icon: LayoutGrid,
        group: 'overview',
        order: 1,
    },
    {
        id: 'admin-announcements',
        labelKey: 'navigation.announcements',
        href: '/admin/announcements',
        icon: Megaphone,
        group: 'overview',
        order: 2,
        anyPermissions: ['core.dashboard.view', 'users.view'],
    },

    // 2. Daily Operations (Attendance, Student Affairs, Timetable)
    {
        id: 'attendance-hub',
        labelKey: 'navigation.attendance_hub',
        href: '/attendance',
        icon: UserCheck,
        group: 'daily_operations',
        order: 1,
        permission: 'attendance.view',
    },
    {
        id: 'sa-dashboard',
        labelKey: 'navigation.sa_dashboard',
        href: '/student-affairs/dashboard',
        icon: LayoutGrid,
        group: 'daily_operations',
        order: 2,
        permission: 'student_affairs.view',
    },
    {
        id: 'students-directory',
        labelKey: 'navigation.students_directory',
        href: '/students',
        icon: GraduationCap,
        group: 'daily_operations',
        order: 3,
        permission: 'students.view',
    },
    {
        id: 'students-applications',
        labelKey: 'navigation.admission_applications',
        href: '/students/applications',
        icon: ListChecks,
        group: 'daily_operations',
        order: 4,
        permission: 'admission_applications.view',
    },
    {
        id: 'sa-incidents',
        labelKey: 'navigation.sa_incidents',
        href: '/student-affairs/behavior-hub',
        icon: ShieldCheck,
        group: 'daily_operations',
        order: 5,
        permission: 'behavioral_incidents.view',
    },
    {
        id: 'sa-transfer-requests',
        labelKey: 'navigation.sa_transfer_requests',
        href: '/student-affairs/transfer-requests',
        icon: ArrowLeftRight,
        group: 'daily_operations',
        order: 6,
        permission: 'student_affairs.view',
    },
    {
        id: 'sa-lost-and-found',
        labelKey: 'navigation.sa_lost_and_found',
        href: '/student-affairs/lost-and-found',
        icon: PackageSearch,
        group: 'daily_operations',
        order: 7,
        permission: 'student_affairs.view',
    },
    {
        id: 'digital-consent-forms',
        labelKey: 'navigation.consent_forms',
        href: '/consent-forms',
        icon: ClipboardCheck,
        group: 'daily_operations',
        order: 8,
        anyPermissions: ['consents.view', 'student_affairs.view'],
    },
    {
        id: 'ministry-reports',
        labelKey: 'navigation.ministry_reports',
        href: '/reports/ministry',
        icon: FileText,
        group: 'daily_operations',
        order: 9,
        anyPermissions: ['reports.ministry.view', 'reports.view'],
    },
    {
        id: 'timetable-management',
        labelKey: 'navigation.timetable_management',
        href: '/timetable',
        icon: CalendarClock,
        group: 'daily_operations',
        order: 10,
        permission: 'timetables.view',
    },

    // 3. Academics & Exams (Classes/Subjects, Examinations, Results, Learning)
    {
        id: 'academic-dashboard',
        labelKey: 'navigation.academic_structure',
        href: '/academic',
        icon: Layers,
        group: 'academics_exams',
        order: 1,
        permission: 'educational_stages.view',
    },
    {
        id: 'academic-departments',
        labelKey: 'navigation.academic_departments',
        href: '/academic/departments',
        icon: Sliders,
        group: 'academics_exams',
        order: 2,
        permission: 'academic_departments.view',
    },
    {
        id: 'academic-subjects',
        labelKey: 'navigation.subjects',
        href: '/academic/subjects',
        icon: BookOpen,
        group: 'academics_exams',
        order: 3,
        permission: 'subjects.view',
    },
    {
        id: 'academic-classes-rooms',
        labelKey: 'navigation.classes_and_rooms',
        href: '/academic/classes',
        icon: DoorOpen,
        group: 'academics_exams',
        order: 4,
        permission: 'academic_classes.view',
    },
    {
        id: 'learning-hub',
        labelKey: 'navigation.learning_hub',
        href: '/learning',
        icon: BookOpen,
        group: 'academics_exams',
        order: 5,
        permission: 'learning_spaces.view',
    },
    {
        id: 'examinations-timetable',
        labelKey: 'navigation.exam_timetable',
        href: '/examinations/timetable',
        icon: Calendar,
        group: 'academics_exams',
        order: 6,
        permission: 'examinations.view',
    },
    {
        id: 'examinations-hub',
        labelKey: 'navigation.examinations_hub',
        href: '/examinations',
        icon: ClipboardCheck,
        group: 'academics_exams',
        order: 7,
        anyPermissions: ['examinations.view', 'examinations.invigilate', 'examinations.online.take'],
        resolveHref: (perms) => {
            if (perms.includes('examinations.view')) {
                return '/examinations';
            }
            if (perms.includes('examinations.invigilate')) {
                return '/examinations/invigilator/exam-day';
            }
            return '/examinations/online';
        },
    },
    {
        id: 'results-hub',
        labelKey: 'navigation.results_hub',
        href: '/results',
        icon: Award,
        group: 'academics_exams',
        order: 7,
        permission: 'results.view',
    },

    // 4. Finance (6 Clean Independent Pages)
    {
        id: 'finance-dashboard',
        labelKey: 'navigation.finance_dashboard',
        href: '/finance',
        icon: LayoutGrid,
        group: 'finance',
        order: 1,
        permission: 'finance.view',
        moduleKey: 'finance',
    },
    {
        id: 'finance-students',
        labelKey: 'navigation.finance_students',
        href: '/finance/students',
        icon: Wallet,
        group: 'finance',
        order: 2,
        permission: 'finance.view',
        moduleKey: 'finance',
    },
    {
        id: 'finance-expenses',
        labelKey: 'navigation.finance_expenses',
        href: '/finance/expenses',
        icon: Receipt,
        group: 'finance',
        order: 3,
        anyPermissions: ['finance.expenses.view', 'finance.view'],
        moduleKey: 'finance',
    },
    {
        id: 'finance-payroll',
        labelKey: 'navigation.finance_payroll',
        href: '/finance/payroll',
        icon: Users,
        group: 'finance',
        order: 4,
        anyPermissions: ['finance.payroll.view', 'finance.view'],
        moduleKey: 'finance',
    },
    {
        id: 'finance-gateways',
        labelKey: 'navigation.finance_gateways',
        href: '/finance/gateways',
        icon: Sliders,
        group: 'finance',
        order: 5,
        permission: 'finance.view',
        moduleKey: 'finance',
    },
    {
        id: 'finance-reports',
        labelKey: 'navigation.finance_reports',
        href: '/finance/reports',
        icon: FileText,
        group: 'finance',
        order: 6,
        anyPermissions: ['finance.reports.view', 'finance.view'],
        moduleKey: 'finance',
    },

    // 5. Staff & Access (Teachers, Staff, Users, Roles & Permissions, Access Review)
    {
        id: 'teachers-directory',
        labelKey: 'navigation.teachers_directory',
        href: '/staff/teachers',
        icon: GraduationCap,
        group: 'staff_access',
        order: 1,
        permission: 'staff.view',
    },
    {
        id: 'staff-directory',
        labelKey: 'navigation.staff_directory',
        href: '/staff',
        icon: Users,
        group: 'staff_access',
        order: 2,
        permission: 'staff.view',
    },
    {
        id: 'admin-users',
        labelKey: 'navigation.users',
        href: '/admin/users',
        icon: Users,
        group: 'staff_access',
        order: 3,
        permission: 'users.view',
    },
    {
        id: 'admin-roles',
        labelKey: 'navigation.roles',
        href: '/admin/roles',
        icon: ShieldCheck,
        group: 'staff_access',
        order: 4,
        permission: 'roles.view',
    },
    {
        id: 'admin-role-access-review',
        labelKey: 'navigation.role_access_review',
        href: '/admin/roles/access-review',
        icon: ShieldCheck,
        group: 'staff_access',
        order: 5,
        permission: 'roles.view',
    },
    {
        id: 'system-audit-logs',
        labelKey: 'navigation.audit_logs',
        href: '/audit-logs',
        icon: ClipboardList,
        group: 'staff_access',
        order: 6,
        permission: 'audit_logs.view',
    },

    // 6. School & System Settings
    {
        id: 'school-profile',
        labelKey: 'navigation.school_profile',
        href: '/school-setup/profile',
        icon: Building2,
        group: 'school_settings',
        order: 1,
        permission: 'school_profile.view',
    },
    {
        id: 'school-branches',
        labelKey: 'navigation.branches',
        href: '/school-setup/branches',
        icon: GitBranch,
        group: 'school_settings',
        order: 2,
        permission: 'branches.view',
    },
    {
        id: 'school-departments',
        labelKey: 'navigation.departments',
        href: '/school-setup/departments',
        icon: Sliders,
        group: 'school_settings',
        order: 3,
        permission: 'departments.view',
    },
    {
        id: 'school-academic-years',
        labelKey: 'navigation.academic_years',
        href: '/school-setup/academic-years',
        icon: Calendar,
        group: 'school_settings',
        order: 4,
        anyPermissions: ['academic_years.view', 'academics.years.view', 'school.settings.view'],
    },
    {
        id: 'school-calendar',
        labelKey: 'navigation.school_calendar',
        href: '/school-setup/calendar',
        icon: Calendar,
        group: 'school_settings',
        order: 5,
        permission: 'school_calendar.view',
    },
    {
        id: 'school-schedule',
        labelKey: 'navigation.school_schedule',
        href: '/school-setup/schedule',
        icon: Clock,
        group: 'school_settings',
        order: 6,
        permission: 'school.settings.view',
    },
    {
        id: 'school-branding',
        labelKey: 'navigation.school_branding',
        href: '/school-setup/branding',
        icon: Palette,
        group: 'school_settings',
        order: 7,
        permission: 'school_branding.view',
    },
    {
        id: 'school-localization',
        labelKey: 'navigation.localization',
        href: '/school-setup/localization',
        icon: Globe,
        group: 'school_settings',
        order: 8,
        permission: 'school.settings.view',
    },
    {
        id: 'school-grading',
        labelKey: 'navigation.grading_policies',
        href: '/school-setup/grading',
        icon: Scale,
        group: 'school_settings',
        order: 9,
        permission: 'grading_policies.view',
    },
    {
        id: 'school-attendance',
        labelKey: 'navigation.attendance_policies',
        href: '/school-setup/attendance',
        icon: UserCheck,
        group: 'school_settings',
        order: 10,
        permission: 'attendance_policies.view',
    },
    {
        id: 'school-modules',
        labelKey: 'navigation.system_modules',
        href: '/school-setup/modules',
        icon: Puzzle,
        group: 'school_settings',
        order: 11,
        permission: 'modules.view',
    },
    {
        id: 'school-wizard',
        labelKey: 'navigation.setup_wizard',
        href: '/school-setup/wizard',
        icon: Sparkles,
        group: 'school_settings',
        order: 12,
        permission: 'school_setup.wizard',
    },
];

const STUDENT_PORTAL_NAV_ITEMS: NavigationItemConfig[] = [
    { id: 'student-home', labelKey: 'navigation.student_home', href: '/portal/student', icon: Home, group: 'overview', order: 1 },
    { id: 'student-subjects', labelKey: 'navigation.student_subjects', href: '/portal/student/subjects', icon: BookOpen, group: 'overview', order: 2 },
    { id: 'student-homework', labelKey: 'navigation.student_homework', href: '/portal/student/homework', icon: ClipboardList, group: 'overview', order: 3 },
    { id: 'student-online-exams', labelKey: 'navigation.student_online_exams', href: '/examinations/online', icon: ClipboardCheck, group: 'overview', order: 4 },
    { id: 'student-timetable', labelKey: 'navigation.student_timetable', href: '/portal/student/timetable', icon: CalendarClock, group: 'overview', order: 5 },
    { id: 'student-attendance', labelKey: 'navigation.student_attendance', href: '/portal/student/attendance', icon: UserCheck, group: 'overview', order: 6 },
    { id: 'student-exam-card', labelKey: 'navigation.student_exam_card', href: '/portal/student/exam-card', icon: IdCard, group: 'overview', order: 7 },
    { id: 'student-exam-timetable', labelKey: 'navigation.exam_timetable', href: '/portal/student/exam-timetable', icon: Calendar, group: 'overview', order: 8 },
    { id: 'student-results', labelKey: 'navigation.student_results', href: '/portal/student/results', icon: Award, group: 'overview', order: 9 },
    { id: 'student-teachers', labelKey: 'navigation.student_teachers', href: '/portal/student/teachers', icon: GraduationCap, group: 'overview', order: 9 },
    { id: 'student-transfers', labelKey: 'navigation.student_transfers', href: '/portal/student/transfers', icon: ArrowLeftRight, group: 'overview', order: 10 },
    { id: 'student-lost-and-found', labelKey: 'navigation.student_lost_and_found', href: '/portal/student/lost-and-found', icon: PackageSearch, group: 'overview', order: 11 },
    { id: 'student-notifications', labelKey: 'navigation.student_notifications', href: '/portal/student/notifications', icon: Bell, group: 'overview', order: 12 },
    { id: 'student-profile', labelKey: 'navigation.student_profile', href: '/settings/profile', icon: User, group: 'overview', order: 13 },
];

const TEACHER_PORTAL_NAV_ITEMS: NavigationItemConfig[] = [
    { id: 'teacher-dashboard', labelKey: 'navigation.teacher_dashboard', href: '/teacher', icon: LayoutGrid, group: 'overview', order: 1, permission: 'teacher_portal.access' },
    { id: 'teacher-calendar', labelKey: 'navigation.teacher_calendar', href: '/teacher/calendar', icon: Calendar, group: 'overview', order: 2, permission: 'teacher_portal.access' },
    { id: 'teacher-schedule', labelKey: 'navigation.teacher_schedule', href: '/teacher/schedule', icon: CalendarClock, group: 'overview', order: 3, permission: 'teacher_portal.access' },
    { id: 'teacher-classes', labelKey: 'navigation.teacher_classes', href: '/teacher/classes', icon: DoorOpen, group: 'overview', order: 4, permission: 'teacher_portal.access' },
    { id: 'teacher-students', labelKey: 'navigation.teacher_students', href: '/teacher/students', icon: Users, group: 'overview', order: 5, permission: 'teacher_portal.access' },
    { id: 'teacher-subjects', labelKey: 'navigation.teacher_subjects', href: '/teacher/subjects', icon: BookOpen, group: 'overview', order: 6, permission: 'teacher_portal.access' },
    { id: 'teacher-attendance', labelKey: 'navigation.teacher_attendance', href: '/teacher/attendance', icon: UserCheck, group: 'overview', order: 7, permission: 'teacher_portal.access' },
    { id: 'teacher-lessons', labelKey: 'navigation.teacher_lessons', href: '/teacher/lessons', icon: FileText, group: 'overview', order: 8, permission: 'teacher_portal.access' },
    { id: 'teacher-resources', labelKey: 'navigation.teacher_resources', href: '/teacher/resources', icon: FolderOpen, group: 'overview', order: 9, permission: 'teacher_portal.access' },
    { id: 'teacher-homework', labelKey: 'navigation.teacher_homework', href: '/teacher/homework', icon: ClipboardList, group: 'overview', order: 10, permission: 'teacher_portal.access' },
    { id: 'teacher-question-bank', labelKey: 'navigation.teacher_question_bank', href: '/teacher/question-bank', icon: HelpCircle, group: 'overview', order: 11, permission: 'teacher_portal.access' },
    { id: 'teacher-quizzes', labelKey: 'navigation.teacher_quizzes', href: '/teacher/quizzes', icon: ListChecks, group: 'overview', order: 12, permission: 'teacher_portal.access' },
    { id: 'teacher-examinations', labelKey: 'navigation.teacher_examinations', href: '/teacher/examinations', icon: ClipboardCheck, group: 'overview', order: 13, permission: 'teacher_portal.access' },
    { id: 'teacher-exam-timetable', labelKey: 'navigation.exam_timetable', href: '/teacher/exam-timetable', icon: Calendar, group: 'overview', order: 14, permission: 'teacher_portal.access' },
    { id: 'teacher-gradebook', labelKey: 'navigation.teacher_gradebook', href: '/teacher/gradebook', icon: Award, group: 'overview', order: 14, permission: 'teacher_portal.access' },
    { id: 'teacher-progress', labelKey: 'navigation.teacher_progress', href: '/teacher/progress', icon: TrendingUp, group: 'overview', order: 15, permission: 'teacher_portal.access' },
    { id: 'teacher-notes', labelKey: 'navigation.teacher_notes', href: '/teacher/notes', icon: MessageSquare, group: 'overview', order: 16, permission: 'teacher_portal.access' },
    { id: 'teacher-requests', labelKey: 'navigation.teacher_requests', href: '/teacher/requests', icon: Inbox, group: 'overview', order: 17, permission: 'teacher_portal.access' },
    { id: 'teacher-profile', labelKey: 'navigation.teacher_profile', href: '/settings/profile', icon: User, group: 'overview', order: 18, permission: 'teacher_portal.access' },
];

const PARENT_PORTAL_NAV_ITEMS: NavigationItemConfig[] = [
    { id: 'parent-home', labelKey: 'navigation.parent_home', href: '/portal/parent', icon: Home, group: 'overview', order: 1 },
    { id: 'parent-children', labelKey: 'navigation.parent_children', href: '/portal/parent/children', icon: Users, group: 'overview', order: 2 },
    { id: 'parent-attendance', labelKey: 'navigation.parent_attendance', href: '/portal/parent/attendance', icon: UserCheck, group: 'overview', order: 3 },
    { id: 'parent-timetable', labelKey: 'navigation.parent_timetable', href: '/portal/parent/timetable', icon: CalendarClock, group: 'overview', order: 4 },
    { id: 'parent-homework', labelKey: 'navigation.parent_homework', href: '/portal/parent/homework', icon: ClipboardList, group: 'overview', order: 5 },
    { id: 'parent-online-exams', labelKey: 'navigation.parent_online_exams', href: '/portal/parent/online-exams', icon: ClipboardCheck, group: 'overview', order: 6 },
    { id: 'parent-exam-schedule', labelKey: 'navigation.parent_exam_schedule', href: '/portal/parent/exam-schedule', icon: IdCard, group: 'overview', order: 7 },
    { id: 'parent-results', labelKey: 'navigation.parent_results', href: '/portal/parent/results', icon: Award, group: 'overview', order: 8 },
    { id: 'parent-fees', labelKey: 'navigation.parent_fees', href: '/portal/parent/fees', icon: Wallet, group: 'overview', order: 9, moduleKey: 'finance' },
    { id: 'parent-payments', labelKey: 'navigation.parent_payments', href: '/portal/parent/payments', icon: Receipt, group: 'overview', order: 10, moduleKey: 'finance' },
    { id: 'parent-requests', labelKey: 'navigation.parent_requests', href: '/portal/parent/requests', icon: Inbox, group: 'overview', order: 11 },
    { id: 'parent-transfers', labelKey: 'navigation.parent_transfers', href: '/portal/parent/transfers', icon: ArrowLeftRight, group: 'overview', order: 12 },
    { id: 'parent-summons', labelKey: 'navigation.parent_summons', href: '/portal/parent/summons', icon: Calendar, group: 'overview', order: 13 },
    { id: 'parent-consents', labelKey: 'navigation.parent_consents', href: '/portal/parent/consents', icon: ClipboardCheck, group: 'overview', order: 14 },
    { id: 'parent-lost-and-found', labelKey: 'navigation.parent_lost_and_found', href: '/portal/parent/lost-and-found', icon: PackageSearch, group: 'overview', order: 15 },
    { id: 'parent-notifications', labelKey: 'navigation.parent_notifications', href: '/portal/parent/notifications', icon: Bell, group: 'overview', order: 15 },
    { id: 'parent-profile', labelKey: 'navigation.parent_profile', href: '/settings/profile', icon: User, group: 'overview', order: 16 },
];

export type NavigationVisibilityOptions = {
    isSchoolAdministrator?: boolean;
    roleType?: 'student' | 'parent' | 'teacher' | 'administrator' | 'staff';
    enabledModules?: string[] | null;
};

export function getVisibleNavigationGroups(
    permissions: string[],
    options: NavigationVisibilityOptions = {},
): NavigationGroupConfig[] {
    const isAdmin = Boolean(options.isSchoolAdministrator);
    const roleType = options.roleType;
    const isStudentOnly =
        !isAdmin &&
        (roleType === 'student' ||
            (permissions.includes('portal.student.access') && !permissions.includes('portal.parent.access')));
    const isParentOnly =
        !isAdmin &&
        (roleType === 'parent' ||
            (permissions.includes('portal.parent.access') && !permissions.includes('portal.student.access')));
    const isTeacherOnly =
        !isAdmin &&
        (roleType === 'teacher' ||
            (permissions.includes('teacher_portal.access') &&
                !permissions.includes('portal.student.access') &&
                !permissions.includes('portal.parent.access')));
    const enabledModules = options.enabledModules;

    const canSeeItem = (item: NavigationItemConfig): boolean => {
        if (item.moduleKey && enabledModules && !enabledModules.includes(item.moduleKey)) {
            return false;
        }

        if (item.anyPermissions && item.anyPermissions.length > 0) {
            return item.anyPermissions.some((permission) => permissions.includes(permission));
        }

        return !item.permission || permissions.includes(item.permission);
    };

    if (isStudentOnly) {
        return [
            {
                id: 'overview',
                labelKey: 'navigation.student_portal',
                icon: GraduationCap,
                order: 1,
                collapsible: false,
                items: STUDENT_PORTAL_NAV_ITEMS.filter(canSeeItem),
            },
        ];
    }

    if (isParentOnly) {
        return [
            {
                id: 'overview',
                labelKey: 'navigation.parent_portal',
                icon: Users,
                order: 1,
                collapsible: false,
                items: PARENT_PORTAL_NAV_ITEMS.filter(canSeeItem),
            },
        ];
    }

    if (isTeacherOnly) {
        return [
            {
                id: 'overview',
                labelKey: 'navigation.teacher_portal',
                icon: GraduationCap,
                order: 1,
                collapsible: false,
                items: TEACHER_PORTAL_NAV_ITEMS.filter(canSeeItem),
            },
        ];
    }

    return GROUP_ORDER.map((group) => ({
        ...group,
        items: navigationItems
            .filter((item) => item.group === group.id && canSeeItem(item))
            .map((item) => ({
                ...item,
                href: item.resolveHref ? item.resolveHref(permissions) : item.href,
            }))
            .sort((a, b) => a.order - b.order),
    })).filter((group) => group.items.length > 0);
}

/**
 * Pick the first 4 primary permitted items for the Mobile/Tablet Bottom Navigation Bar
 * directly from the permission-filtered `groups` (single source of truth).
 */
export function getMobileBottomPrimaryItems(
    groups: NavigationGroupConfig[],
    roleType?: 'student' | 'parent' | 'teacher' | 'administrator' | 'staff',
): NavigationItemConfig[] {
    const allItems = groups.flatMap((g) => g.items);
    if (allItems.length <= 4) {
        return allItems;
    }

    const preferredIds: Record<string, string[]> = {
        administrator: ['dashboard', 'attendance-hub', 'students-directory', 'finance-dashboard'],
        staff: ['dashboard', 'attendance-hub', 'students-directory', 'finance-dashboard'],
        parent: ['parent-home', 'parent-fees', 'parent-exam-schedule', 'parent-attendance'],
        student: ['student-home', 'student-subjects', 'student-exam-timetable', 'student-results'],
        teacher: ['teacher-dashboard', 'teacher-classes', 'teacher-attendance', 'teacher-exam-timetable'],
    };

    const targetIds = preferredIds[roleType ?? 'administrator'] ?? preferredIds.administrator;
    const picked: NavigationItemConfig[] = [];

    for (const id of targetIds) {
        const match = allItems.find((item) => item.id === id);
        if (match && !picked.some((p) => p.id === match.id)) {
            picked.push(match);
        }
    }

    for (const item of allItems) {
        if (picked.length >= 4) break;
        if (!picked.some((p) => p.id === item.id)) {
            picked.push(item);
        }
    }

    return picked.slice(0, 4);
}
