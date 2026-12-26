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
    CreditCard,
    DoorOpen,
    FileSpreadsheet,
    FileText,
    FolderOpen,
    FolderTree,
    GitBranch,
    Globe,
    GraduationCap,
    HelpCircle,
    History,
    Home,
    IdCard,
    Inbox,
    Layers,
    LayoutGrid,
    ListChecks,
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
    Tag,
    TrendingUp,
    User,
    UserCheck,
    Users,
    Wallet,
} from 'lucide-react';
import type { TranslationKey } from '@/i18n/en';

export type NavigationGroupId =
    | 'overview'
    | 'administration'
    | 'staff'
    | 'student_affairs'
    | 'academic'
    | 'operations'
    | 'finance'
    | 'reports'
    | 'settings';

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
    children?: NavigationItemConfig[];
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
    { id: 'administration', labelKey: 'navigation.groups.administration', icon: ShieldCheck, order: 2, collapsible: true },
    { id: 'staff', labelKey: 'navigation.groups.staff', icon: Users, order: 3, collapsible: true },
    { id: 'student_affairs', labelKey: 'navigation.groups.student_affairs', icon: ClipboardList, order: 4, collapsible: true },
    { id: 'academic', labelKey: 'navigation.groups.academic', icon: Layers, order: 5, collapsible: true },
    { id: 'operations', labelKey: 'navigation.groups.operations', icon: Building2, order: 6, collapsible: true },
    { id: 'finance', labelKey: 'navigation.groups.finance', icon: Scale, order: 7, collapsible: true },
    { id: 'reports', labelKey: 'navigation.groups.reports', icon: FileSpreadsheet, order: 8, collapsible: true },
    { id: 'settings', labelKey: 'navigation.groups.settings', icon: Settings, order: 9, collapsible: true },
];

/**
 * Centralized navigation registry organized into clean, collapsible domain categories.
 */
export const navigationItems: NavigationItemConfig[] = [
    // Overview (pinned top-level items)
    {
        id: 'dashboard',
        labelKey: 'navigation.dashboard',
        href: '/dashboard',
        icon: LayoutGrid,
        group: 'overview',
        order: 1,
    },
    {
        id: 'teacher-portal',
        labelKey: 'navigation.teacher_portal',
        href: '/teacher',
        icon: GraduationCap,
        group: 'overview',
        order: 2,
        permission: 'teacher_portal.access',
    },
    {
        id: 'portal-student',
        labelKey: 'navigation.student_portal',
        href: '/portal/student',
        icon: GraduationCap,
        group: 'overview',
        order: 2,
        permission: 'portal.student.access',
    },
    {
        id: 'portal-parent',
        labelKey: 'navigation.parent_portal',
        href: '/portal/parent',
        icon: Users,
        group: 'overview',
        order: 3,
        permission: 'portal.parent.access',
    },
    {
        id: 'guardian-summons',
        labelKey: 'navigation.guardian_summons',
        href: '/guardian/summons',
        icon: Calendar,
        group: 'overview',
        order: 2,
        permission: 'guardian_summons.access',
    },
    {
        id: 'guardian-attendance',
        labelKey: 'navigation.guardian_attendance',
        href: '/guardian/attendance',
        icon: CalendarClock,
        group: 'overview',
        order: 3,
        permission: 'guardian_attendance.access',
    },
    {
        id: 'guardian-learning',
        labelKey: 'navigation.guardian_learning',
        href: '/guardian/learning',
        icon: BookOpen,
        group: 'overview',
        order: 4,
        permission: 'guardian_learning.access',
    },
    {
        id: 'student-learning',
        labelKey: 'navigation.student_learning',
        href: '/student/learning',
        icon: GraduationCap,
        group: 'overview',
        order: 5,
        permission: 'learning_student.access',
    },

    // Administration
    {
        id: 'admin-users',
        labelKey: 'navigation.users',
        href: '/admin/users',
        icon: Users,
        group: 'administration',
        order: 1,
        permission: 'users.view',
    },
    {
        id: 'admin-roles',
        labelKey: 'navigation.roles',
        href: '/admin/roles',
        icon: ShieldCheck,
        group: 'administration',
        order: 2,
        permission: 'roles.view',
    },

    // Staff & Teachers
    {
        id: 'staff-dashboard',
        labelKey: 'navigation.staff_dashboard',
        href: '/staff/dashboard',
        icon: LayoutGrid,
        group: 'staff',
        order: 1,
        permission: 'staff.view',
    },
    {
        id: 'staff-directory',
        labelKey: 'navigation.staff_directory',
        href: '/staff',
        icon: Users,
        group: 'staff',
        order: 2,
        permission: 'staff.view',
    },
    {
        id: 'teachers-directory',
        labelKey: 'navigation.teachers_directory',
        href: '/staff/teachers',
        icon: GraduationCap,
        group: 'staff',
        order: 3,
        permission: 'staff.view',
    },
    {
        id: 'staff-self-service',
        labelKey: 'navigation.staff_self_service',
        href: '/staff/self-service',
        icon: UserCheck,
        group: 'staff',
        order: 4,
        permission: 'staff_self_service.access',
    },

    // Student Affairs (consolidated with Admissions Applications, Student Directory & Class Timetable)
    {
        id: 'sa-dashboard',
        labelKey: 'navigation.sa_dashboard',
        href: '/student-affairs/dashboard',
        icon: LayoutGrid,
        group: 'student_affairs',
        order: 1,
        permission: 'student_affairs.view',
    },
    {
        id: 'sa-incidents',
        labelKey: 'navigation.sa_incidents',
        href: '/student-affairs/behavior-hub',
        icon: ShieldCheck,
        group: 'student_affairs',
        order: 2,
        permission: 'behavioral_incidents.view',
    },
    {
        id: 'sa-transfer-requests',
        labelKey: 'navigation.sa_transfer_requests',
        href: '/student-affairs/transfer-requests',
        icon: ClipboardList,
        group: 'student_affairs',
        order: 3,
        permission: 'student_affairs.view',
    },
    {
        id: 'sa-lost-and-found',
        labelKey: 'navigation.sa_lost_and_found',
        href: '/student-affairs/lost-and-found',
        icon: Layers,
        group: 'student_affairs',
        order: 4,
        permission: 'student_affairs.view',
    },
    {
        id: 'students-applications',
        labelKey: 'navigation.admission_applications',
        href: '/students/applications',
        icon: ListChecks,
        group: 'student_affairs',
        order: 3,
        permission: 'admission_applications.view',
    },
    {
        id: 'students-directory',
        labelKey: 'navigation.students_directory',
        href: '/students',
        icon: GraduationCap,
        group: 'student_affairs',
        order: 4,
        permission: 'students.view',
    },
    {
        id: 'timetable-student',
        labelKey: 'navigation.class_timetable',
        href: '/timetable/student',
        icon: Calendar,
        group: 'student_affairs',
        order: 5,
        permission: 'timetable.view',
    },

    // Academic Structure (clean 5-item sidebar; Years/Stages/Grades/Branches/Categories/Offerings/Curricula/Plans live in parent pages)
    {
        id: 'academic-dashboard',
        labelKey: 'navigation.academic_structure',
        href: '/academic',
        icon: Layers,
        group: 'academic',
        order: 1,
        permission: 'educational_stages.view',
    },
    {
        id: 'academic-departments',
        labelKey: 'navigation.academic_departments',
        href: '/academic/departments',
        icon: Sliders,
        group: 'academic',
        order: 2,
        permission: 'academic_departments.view',
    },
    {
        id: 'academic-subjects',
        labelKey: 'navigation.subjects',
        href: '/academic/subjects',
        icon: BookOpen,
        group: 'academic',
        order: 3,
        permission: 'subjects.view',
    },
    {
        id: 'academic-classes-rooms',
        labelKey: 'navigation.classes_and_rooms',
        href: '/academic/classes',
        icon: DoorOpen,
        group: 'academic',
        order: 4,
        permission: 'academic_classes.view',
    },
    {
        id: 'timetable-management',
        labelKey: 'navigation.timetable_management',
        href: '/timetable',
        icon: CalendarClock,
        group: 'academic',
        order: 5,
        permission: 'timetables.view',
    },
    {
        id: 'learning-hub',
        labelKey: 'navigation.learning_hub',
        href: '/learning',
        icon: BookOpen,
        group: 'academic',
        order: 6,
        permission: 'learning_spaces.view',
    },
    {
        id: 'examinations-hub',
        labelKey: 'navigation.examinations_hub',
        href: '/examinations',
        icon: ClipboardCheck,
        group: 'academic',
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
        group: 'academic',
        order: 8,
        permission: 'results.view',
    },

    // Operations — single unified Attendance & Floor Supervision entry
    {
        id: 'attendance-hub',
        labelKey: 'navigation.attendance_hub',
        href: '/attendance',
        icon: UserCheck,
        group: 'operations',
        order: 1,
        permission: 'attendance.view',
    },

    // Finance — single unified Finance Hub entry
    {
        id: 'finance-hub',
        labelKey: 'navigation.finance_hub',
        href: '/finance',
        icon: Scale,
        group: 'finance',
        order: 1,
        permission: 'finance.view',
        moduleKey: 'finance',
    },

    // Teacher Personal Timetable
    {
        id: 'timetable-my',
        labelKey: 'navigation.my_timetable',
        href: '/timetable/my',
        icon: Calendar,
        group: 'staff',
        order: 9,
        permission: 'timetable.view',
    },

    // School Setup & Settings
    {
        id: 'school-wizard',
        labelKey: 'navigation.setup_wizard',
        href: '/school-setup/wizard',
        icon: Sparkles,
        group: 'settings',
        order: 1,
        permission: 'school_setup.wizard',
    },
    {
        id: 'school-profile',
        labelKey: 'navigation.school_profile',
        href: '/school-setup/profile',
        icon: Building2,
        group: 'settings',
        order: 2,
        permission: 'school_profile.view',
    },
    {
        id: 'school-branding',
        labelKey: 'navigation.school_branding',
        href: '/school-setup/branding',
        icon: Palette,
        group: 'settings',
        order: 3,
        permission: 'school_branding.view',
    },
    {
        id: 'school-branches',
        labelKey: 'navigation.branches',
        href: '/school-setup/branches',
        icon: GitBranch,
        group: 'settings',
        order: 4,
        permission: 'branches.view',
    },
    {
        id: 'school-departments',
        labelKey: 'navigation.departments',
        href: '/school-setup/departments',
        icon: Sliders,
        group: 'settings',
        order: 5,
        permission: 'departments.view',
    },
    {
        id: 'school-localization',
        labelKey: 'navigation.localization',
        href: '/school-setup/localization',
        icon: Globe,
        group: 'settings',
        order: 6,
        permission: 'school.settings.view',
    },
    {
        id: 'school-calendar',
        labelKey: 'navigation.school_calendar',
        href: '/school-setup/calendar',
        icon: Calendar,
        group: 'settings',
        order: 7,
        permission: 'school_calendar.view',
    },
    {
        id: 'school-schedule',
        labelKey: 'navigation.school_schedule',
        href: '/school-setup/schedule',
        icon: Clock,
        group: 'settings',
        order: 8,
        permission: 'school.settings.view',
    },
    {
        id: 'school-grading',
        labelKey: 'navigation.grading_policies',
        href: '/school-setup/grading',
        icon: Scale,
        group: 'settings',
        order: 9,
        permission: 'grading_policies.view',
    },
    {
        id: 'school-attendance',
        labelKey: 'navigation.attendance_policies',
        href: '/school-setup/attendance',
        icon: UserCheck,
        group: 'settings',
        order: 10,
        permission: 'attendance_policies.view',
    },
    {
        id: 'school-modules',
        labelKey: 'navigation.system_modules',
        href: '/school-setup/modules',
        icon: Puzzle,
        group: 'settings',
        order: 11,
        permission: 'modules.view',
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
    { id: 'student-results', labelKey: 'navigation.student_results', href: '/portal/student/results', icon: Award, group: 'overview', order: 8 },
    { id: 'student-teachers', labelKey: 'navigation.student_teachers', href: '/portal/student/teachers', icon: GraduationCap, group: 'overview', order: 9 },
    { id: 'student-transfers', labelKey: 'navigation.student_transfers', href: '/portal/student/transfers', icon: ArrowLeftRight, group: 'overview', order: 10 },
    { id: 'student-lost-and-found', labelKey: 'navigation.student_lost_and_found', href: '/portal/student/lost-and-found', icon: PackageSearch, group: 'overview', order: 11 },
    { id: 'student-notifications', labelKey: 'navigation.student_notifications', href: '/portal/student/notifications', icon: Bell, group: 'overview', order: 12 },
    { id: 'student-profile', labelKey: 'navigation.student_profile', href: '/portal/student/profile', icon: User, group: 'overview', order: 13 },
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
    { id: 'teacher-gradebook', labelKey: 'navigation.teacher_gradebook', href: '/teacher/gradebook', icon: Award, group: 'overview', order: 14, permission: 'teacher_portal.access' },
    { id: 'teacher-progress', labelKey: 'navigation.teacher_progress', href: '/teacher/progress', icon: TrendingUp, group: 'overview', order: 15, permission: 'teacher_portal.access' },
    { id: 'teacher-notes', labelKey: 'navigation.teacher_notes', href: '/teacher/notes', icon: MessageSquare, group: 'overview', order: 16, permission: 'teacher_portal.access' },
    { id: 'teacher-requests', labelKey: 'navigation.teacher_requests', href: '/teacher/requests', icon: Inbox, group: 'overview', order: 17, permission: 'teacher_portal.access' },
    { id: 'teacher-profile', labelKey: 'navigation.teacher_profile', href: '/teacher/profile', icon: User, group: 'overview', order: 18, permission: 'teacher_portal.access' },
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
    { id: 'parent-lost-and-found', labelKey: 'navigation.parent_lost_and_found', href: '/portal/parent/lost-and-found', icon: PackageSearch, group: 'overview', order: 14 },
    { id: 'parent-notifications', labelKey: 'navigation.parent_notifications', href: '/portal/parent/notifications', icon: Bell, group: 'overview', order: 15 },
    { id: 'parent-profile', labelKey: 'navigation.parent_profile', href: '/portal/parent/profile', icon: User, group: 'overview', order: 16 },
];

export type NavigationVisibilityOptions = {
    isSchoolAdministrator?: boolean;
    enabledModules?: string[] | null;
};

export function getVisibleNavigationGroups(
    permissions: string[],
    options: NavigationVisibilityOptions = {},
): NavigationGroupConfig[] {
    const isAdmin = Boolean(options.isSchoolAdministrator);
    const isStudentOnly = !isAdmin && permissions.includes('portal.student.access') && !permissions.includes('portal.parent.access');
    const isParentOnly = !isAdmin && permissions.includes('portal.parent.access') && !permissions.includes('portal.student.access');
    const isTeacherOnly =
        !isAdmin &&
        permissions.includes('teacher_portal.access') &&
        !permissions.includes('portal.student.access') &&
        !permissions.includes('portal.parent.access');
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
