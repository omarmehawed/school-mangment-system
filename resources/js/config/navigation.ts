import type { LucideIcon } from 'lucide-react';
import {
    BookOpen,
    Building2,
    Calendar,
    CalendarClock,
    ClipboardList,
    Clock,
    DoorOpen,
    FileSpreadsheet,
    FolderTree,
    GitBranch,
    Globe,
    GraduationCap,
    History,
    Layers,
    LayoutGrid,
    ListChecks,
    Palette,
    Puzzle,
    Scale,
    Settings,
    ShieldCheck,
    Sliders,
    Sparkles,
    Tag,
    UserCheck,
    Users,
} from 'lucide-react';
import type { TranslationKey } from '@/i18n/en';

export type NavigationGroupId =
    | 'overview'
    | 'administration'
    | 'staff'
    | 'students'
    | 'student_affairs'
    | 'academic'
    | 'timetable'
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
    { id: 'students', labelKey: 'navigation.groups.students', icon: GraduationCap, order: 4, collapsible: true },
    { id: 'student_affairs', labelKey: 'navigation.groups.student_affairs', icon: ClipboardList, order: 5, collapsible: true },
    { id: 'academic', labelKey: 'navigation.groups.academic', icon: Layers, order: 6, collapsible: true },
    { id: 'timetable', labelKey: 'navigation.groups.timetable', icon: CalendarClock, order: 7, collapsible: true },
    { id: 'operations', labelKey: 'navigation.groups.operations', icon: Building2, order: 8, collapsible: true },
    { id: 'finance', labelKey: 'navigation.groups.finance', icon: Scale, order: 9, collapsible: true },
    { id: 'reports', labelKey: 'navigation.groups.reports', icon: FileSpreadsheet, order: 10, collapsible: true },
    { id: 'settings', labelKey: 'navigation.groups.settings', icon: Settings, order: 11, collapsible: true },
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
        id: 'guardian-summons',
        labelKey: 'navigation.guardian_summons',
        href: '/guardian/summons',
        icon: Calendar,
        group: 'overview',
        order: 2,
        permission: 'guardian_summons.access',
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
        id: 'staff-classifications',
        labelKey: 'navigation.staff_classifications',
        href: '/staff/classifications',
        icon: Tag,
        group: 'staff',
        order: 3,
        permission: 'staff_categories.view',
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

    // Students & Admissions
    {
        id: 'students-dashboard',
        labelKey: 'navigation.students_dashboard',
        href: '/students/dashboard',
        icon: LayoutGrid,
        group: 'students',
        order: 1,
        permission: 'students.view',
    },
    {
        id: 'students-directory',
        labelKey: 'navigation.students_directory',
        href: '/students',
        icon: GraduationCap,
        group: 'students',
        order: 2,
        permission: 'students.view',
    },
    {
        id: 'students-guardians',
        labelKey: 'navigation.guardians_directory',
        href: '/students/guardians',
        icon: Users,
        group: 'students',
        order: 3,
        permission: 'guardians.view',
    },
    {
        id: 'students-admission-periods',
        labelKey: 'navigation.admission_periods',
        href: '/students/admission-periods',
        icon: Calendar,
        group: 'students',
        order: 4,
        permission: 'admission_periods.view',
    },
    {
        id: 'students-applications',
        labelKey: 'navigation.admission_applications',
        href: '/students/applications',
        icon: ListChecks,
        group: 'students',
        order: 5,
        permission: 'admission_applications.view',
    },
    {
        id: 'students-enrollments',
        labelKey: 'navigation.student_enrollments',
        href: '/students/enrollments',
        icon: UserCheck,
        group: 'students',
        order: 6,
        permission: 'student_enrollments.view',
    },

    // Student Affairs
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
        id: 'sa-cases',
        labelKey: 'navigation.sa_cases',
        href: '/student-affairs/cases',
        icon: FolderTree,
        group: 'student_affairs',
        order: 2,
        permission: 'student_affairs.cases.view',
    },
    {
        id: 'sa-notes',
        labelKey: 'navigation.sa_notes',
        href: '/student-affairs/notes',
        icon: BookOpen,
        group: 'student_affairs',
        order: 3,
        permission: 'student_affairs.records.view',
    },
    {
        id: 'sa-incidents',
        labelKey: 'navigation.sa_incidents',
        href: '/student-affairs/incidents',
        icon: ShieldCheck,
        group: 'student_affairs',
        order: 4,
        permission: 'behavioral_incidents.view',
    },
    {
        id: 'sa-discipline',
        labelKey: 'navigation.sa_discipline',
        href: '/student-affairs/discipline',
        icon: Scale,
        group: 'student_affairs',
        order: 5,
        permission: 'disciplinary_actions.view',
    },
    {
        id: 'sa-summons',
        labelKey: 'navigation.sa_summons',
        href: '/student-affairs/summons',
        icon: Calendar,
        group: 'student_affairs',
        order: 6,
        permission: 'parent_summons.view',
    },
    {
        id: 'sa-meetings',
        labelKey: 'navigation.sa_meetings',
        href: '/student-affairs/meetings',
        icon: Users,
        group: 'student_affairs',
        order: 7,
        permission: 'parent_meetings.view',
    },
    {
        id: 'sa-follow-ups',
        labelKey: 'navigation.sa_follow_ups',
        href: '/student-affairs/follow-ups',
        icon: ListChecks,
        group: 'student_affairs',
        order: 8,
        permission: 'follow_up_actions.view',
    },
    {
        id: 'sa-requests',
        labelKey: 'navigation.sa_requests',
        href: '/student-affairs/requests',
        icon: ClipboardList,
        group: 'student_affairs',
        order: 9,
        permission: 'student_requests.view',
    },
    {
        id: 'sa-certificates',
        labelKey: 'navigation.sa_certificates',
        href: '/student-affairs/certificates',
        icon: GraduationCap,
        group: 'student_affairs',
        order: 10,
        permission: 'student_certificates.view',
    },
    {
        id: 'sa-transfer-cases',
        labelKey: 'navigation.sa_transfer_cases',
        href: '/student-affairs/transfer-cases',
        icon: GitBranch,
        group: 'student_affairs',
        order: 11,
        permission: 'student_transfer_cases.view',
    },
    {
        id: 'sa-withdrawal-cases',
        labelKey: 'navigation.sa_withdrawal_cases',
        href: '/student-affairs/withdrawal-cases',
        icon: DoorOpen,
        group: 'student_affairs',
        order: 12,
        permission: 'student_withdrawal_cases.view',
    },
    {
        id: 'sa-reports',
        labelKey: 'navigation.sa_reports',
        href: '/student-affairs/reports',
        icon: FileSpreadsheet,
        group: 'student_affairs',
        order: 13,
        permission: 'student_affairs.reports',
    },
    {
        id: 'sa-settings',
        labelKey: 'navigation.sa_settings',
        href: '/student-affairs/settings',
        icon: Settings,
        group: 'student_affairs',
        order: 14,
        permission: 'student_affairs.manage_settings',
    },

    // Academic Structure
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
        id: 'school-academic-years',
        labelKey: 'navigation.academic_years',
        href: '/school-setup/academic-years',
        icon: GraduationCap,
        group: 'academic',
        order: 2,
        permission: 'academic_years.view',
    },
    {
        id: 'academic-stages',
        labelKey: 'navigation.educational_stages',
        href: '/academic/stages',
        icon: FolderTree,
        group: 'academic',
        order: 3,
        permission: 'educational_stages.view',
    },
    {
        id: 'academic-grades',
        labelKey: 'navigation.grade_levels',
        href: '/academic/grade-levels',
        icon: GraduationCap,
        group: 'academic',
        order: 4,
        permission: 'grade_levels.view',
    },
    {
        id: 'academic-branch-structure',
        labelKey: 'navigation.branch_availability',
        href: '/academic/branch-structure',
        icon: GitBranch,
        group: 'academic',
        order: 5,
        permission: 'grade_levels.view',
    },
    {
        id: 'academic-departments',
        labelKey: 'navigation.academic_departments',
        href: '/academic/departments',
        icon: Sliders,
        group: 'academic',
        order: 6,
        permission: 'academic_departments.view',
    },
    {
        id: 'academic-categories',
        labelKey: 'navigation.subject_categories',
        href: '/academic/subject-categories',
        icon: Tag,
        group: 'academic',
        order: 7,
        permission: 'subjects.view',
    },
    {
        id: 'academic-subjects',
        labelKey: 'navigation.subjects',
        href: '/academic/subjects',
        icon: BookOpen,
        group: 'academic',
        order: 8,
        permission: 'subjects.view',
    },
    {
        id: 'academic-offerings',
        labelKey: 'navigation.subject_offerings',
        href: '/academic/subject-offerings',
        icon: ListChecks,
        group: 'academic',
        order: 9,
        permission: 'subject_offerings.view',
    },
    {
        id: 'academic-curricula',
        labelKey: 'navigation.curricula',
        href: '/academic/curricula',
        icon: BookOpen,
        group: 'academic',
        order: 10,
        permission: 'curricula.view',
    },
    {
        id: 'academic-teaching-plans',
        labelKey: 'navigation.teaching_plans',
        href: '/academic/teaching-plans',
        icon: Calendar,
        group: 'academic',
        order: 11,
        permission: 'teaching_plans.view',
    },
    {
        id: 'academic-classes',
        labelKey: 'navigation.academic_classes',
        href: '/academic/classes',
        icon: Users,
        group: 'academic',
        order: 12,
        permission: 'academic_classes.view',
    },
    {
        id: 'academic-classrooms',
        labelKey: 'navigation.classrooms',
        href: '/academic/classrooms',
        icon: DoorOpen,
        group: 'academic',
        order: 13,
        permission: 'classrooms.view',
    },

    // Timetable & Scheduling
    {
        id: 'tt-dashboard',
        labelKey: 'navigation.tt_dashboard',
        href: '/timetable/dashboard',
        icon: LayoutGrid,
        group: 'timetable',
        order: 1,
        permission: 'timetables.view',
    },
    {
        id: 'tt-templates',
        labelKey: 'navigation.tt_templates',
        href: '/timetable/templates',
        icon: Clock,
        group: 'timetable',
        order: 2,
        permission: 'timetable_templates.view',
    },
    {
        id: 'tt-requirements',
        labelKey: 'navigation.tt_requirements',
        href: '/timetable/requirements',
        icon: ListChecks,
        group: 'timetable',
        order: 3,
        permission: 'class_subject_requirements.view',
    },
    {
        id: 'tt-assignments',
        labelKey: 'navigation.tt_assignments',
        href: '/timetable/assignments',
        icon: UserCheck,
        group: 'timetable',
        order: 4,
        permission: 'teaching_assignments.view',
    },
    {
        id: 'tt-versions',
        labelKey: 'navigation.tt_versions',
        href: '/timetable/versions',
        icon: GitBranch,
        group: 'timetable',
        order: 5,
        permission: 'timetables.view',
    },
    {
        id: 'tt-builder',
        labelKey: 'navigation.tt_builder',
        href: '/timetable/builder',
        icon: Calendar,
        group: 'timetable',
        order: 6,
        permission: 'timetables.view',
    },
    {
        id: 'tt-generator',
        labelKey: 'navigation.tt_generator',
        href: '/timetable/generator',
        icon: Sparkles,
        group: 'timetable',
        order: 7,
        permission: 'timetables.generate',
    },
    {
        id: 'tt-views',
        labelKey: 'navigation.tt_views',
        href: '/timetable/views',
        icon: BookOpen,
        group: 'timetable',
        order: 8,
        permission: 'timetables.view',
    },
    {
        id: 'tt-history',
        labelKey: 'navigation.tt_history',
        href: '/timetable/history',
        icon: History,
        group: 'timetable',
        order: 9,
        permission: 'timetable_changes.view',
    },
    {
        id: 'tt-exceptions',
        labelKey: 'navigation.tt_exceptions',
        href: '/timetable/exceptions',
        icon: Sliders,
        group: 'timetable',
        order: 10,
        permission: 'timetable_changes.view',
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
    {
        id: 'account-settings',
        labelKey: 'navigation.settings',
        href: '/settings/profile',
        icon: Settings,
        group: 'settings',
        order: 12,
    },
];

export function getVisibleNavigationGroups(permissions: string[]): NavigationGroupConfig[] {
    const canSee = (item: NavigationItemConfig): boolean =>
        !item.permission || permissions.includes(item.permission);

    return GROUP_ORDER.map((group) => ({
        ...group,
        items: navigationItems
            .filter((item) => item.group === group.id && canSee(item))
            .sort((a, b) => a.order - b.order),
    })).filter((group) => group.items.length > 0);
}
