import type { LucideIcon } from 'lucide-react';
import {
    BookOpen,
    Building2,
    Calendar,
    Clock,
    DoorOpen,
    FolderTree,
    GitBranch,
    Globe,
    GraduationCap,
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
    Users,
    UserCheck,
} from 'lucide-react';

export type NavigationGroupId =
    | 'overview'
    | 'administration'
    | 'academic'
    | 'student_affairs'
    | 'operations'
    | 'finance'
    | 'reports'
    | 'settings';

export type NavigationItemConfig = {
    id: string;
    labelKey: string;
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
    labelKey: string;
    order: number;
    items: NavigationItemConfig[];
};

const GROUP_ORDER: { id: NavigationGroupId; labelKey: string; order: number }[] = [
    { id: 'overview', labelKey: 'navigation.groups.overview', order: 1 },
    { id: 'administration', labelKey: 'navigation.groups.administration', order: 2 },
    { id: 'academic', labelKey: 'navigation.groups.academic', order: 3 },
    { id: 'student_affairs', labelKey: 'navigation.groups.student_affairs', order: 4 },
    { id: 'operations', labelKey: 'navigation.groups.operations', order: 5 },
    { id: 'finance', labelKey: 'navigation.groups.finance', order: 6 },
    { id: 'reports', labelKey: 'navigation.groups.reports', order: 7 },
    { id: 'settings', labelKey: 'navigation.groups.settings', order: 8 },
];

/**
 * Centralized navigation registry.
 * Only implemented routes are registered here; future phases will append module links
 * under their respective structural groups.
 */
export const navigationItems: NavigationItemConfig[] = [
    {
        id: 'dashboard',
        labelKey: 'navigation.dashboard',
        href: '/dashboard',
        icon: LayoutGrid,
        group: 'overview',
        order: 1,
    },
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
    {
        id: 'school-wizard',
        labelKey: 'Setup Wizard',
        href: '/school-setup/wizard',
        icon: Sparkles,
        group: 'settings',
        order: 1,
        permission: 'school_setup.wizard',
    },
    {
        id: 'school-profile',
        labelKey: 'School Profile',
        href: '/school-setup/profile',
        icon: Building2,
        group: 'settings',
        order: 2,
        permission: 'school_profile.view',
    },
    {
        id: 'school-branding',
        labelKey: 'School Branding',
        href: '/school-setup/branding',
        icon: Palette,
        group: 'settings',
        order: 3,
        permission: 'school_branding.view',
    },
    {
        id: 'school-branches',
        labelKey: 'Branches',
        href: '/school-setup/branches',
        icon: GitBranch,
        group: 'settings',
        order: 4,
        permission: 'branches.view',
    },
    {
        id: 'school-departments',
        labelKey: 'Departments',
        href: '/school-setup/departments',
        icon: Sliders,
        group: 'settings',
        order: 5,
        permission: 'departments.view',
    },
    {
        id: 'school-localization',
        labelKey: 'Localization',
        href: '/school-setup/localization',
        icon: Globe,
        group: 'settings',
        order: 6,
        permission: 'school.settings.view',
    },
    {
        id: 'school-academic-years',
        labelKey: 'Academic Years',
        href: '/school-setup/academic-years',
        icon: GraduationCap,
        group: 'academic',
        order: 1,
        permission: 'academic_years.view',
    },
    {
        id: 'school-calendar',
        labelKey: 'School Calendar',
        href: '/school-setup/calendar',
        icon: Calendar,
        group: 'academic',
        order: 2,
        permission: 'school_calendar.view',
    },
    {
        id: 'school-schedule',
        labelKey: 'Working Days & Hours',
        href: '/school-setup/schedule',
        icon: Clock,
        group: 'academic',
        order: 3,
        permission: 'school.settings.view',
    },
    {
        id: 'school-grading',
        labelKey: 'Grading Policies',
        href: '/school-setup/grading',
        icon: Scale,
        group: 'academic',
        order: 4,
        permission: 'grading_policies.view',
    },
    {
        id: 'school-attendance',
        labelKey: 'Attendance Policies',
        href: '/school-setup/attendance',
        icon: UserCheck,
        group: 'academic',
        order: 5,
        permission: 'attendance_policies.view',
    },
    {
        id: 'academic-dashboard',
        labelKey: 'Academic Structure',
        href: '/academic',
        icon: Layers,
        group: 'academic',
        order: 6,
        permission: 'educational_stages.view',
    },
    {
        id: 'academic-stages',
        labelKey: 'Educational Stages',
        href: '/academic/stages',
        icon: FolderTree,
        group: 'academic',
        order: 7,
        permission: 'educational_stages.view',
    },
    {
        id: 'academic-grades',
        labelKey: 'Grade Levels',
        href: '/academic/grade-levels',
        icon: GraduationCap,
        group: 'academic',
        order: 8,
        permission: 'grade_levels.view',
    },
    {
        id: 'academic-branch-structure',
        labelKey: 'Branch Availability',
        href: '/academic/branch-structure',
        icon: GitBranch,
        group: 'academic',
        order: 9,
        permission: 'grade_levels.view',
    },
    {
        id: 'academic-departments',
        labelKey: 'Academic Departments',
        href: '/academic/departments',
        icon: Sliders,
        group: 'academic',
        order: 10,
        permission: 'academic_departments.view',
    },
    {
        id: 'academic-categories',
        labelKey: 'Subject Categories',
        href: '/academic/subject-categories',
        icon: Tag,
        group: 'academic',
        order: 11,
        permission: 'subjects.view',
    },
    {
        id: 'academic-subjects',
        labelKey: 'navigation.subjects',
        href: '/academic/subjects',
        icon: BookOpen,
        group: 'academic',
        order: 12,
        permission: 'subjects.view',
    },
    {
        id: 'academic-offerings',
        labelKey: 'Subject Offerings',
        href: '/academic/subject-offerings',
        icon: ListChecks,
        group: 'academic',
        order: 13,
        permission: 'subject_offerings.view',
    },
    {
        id: 'academic-curricula',
        labelKey: 'Curricula & Units',
        href: '/academic/curricula',
        icon: BookOpen,
        group: 'academic',
        order: 14,
        permission: 'curricula.view',
    },
    {
        id: 'academic-teaching-plans',
        labelKey: 'Teaching Plans',
        href: '/academic/teaching-plans',
        icon: Calendar,
        group: 'academic',
        order: 15,
        permission: 'teaching_plans.view',
    },
    {
        id: 'academic-classes',
        labelKey: 'Academic Classes',
        href: '/academic/classes',
        icon: Users,
        group: 'academic',
        order: 16,
        permission: 'academic_classes.view',
    },
    {
        id: 'academic-classrooms',
        labelKey: 'Classrooms',
        href: '/academic/classrooms',
        icon: DoorOpen,
        group: 'academic',
        order: 17,
        permission: 'classrooms.view',
    },
    {
        id: 'school-modules',
        labelKey: 'System Modules',
        href: '/school-setup/modules',
        icon: Puzzle,
        group: 'settings',
        order: 7,
        permission: 'modules.view',
    },
    {
        id: 'account-settings',
        labelKey: 'navigation.settings',
        href: '/settings/profile',
        icon: Settings,
        group: 'settings',
        order: 8,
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
