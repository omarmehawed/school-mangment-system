import { Link, usePage } from '@inertiajs/react';
import {
    Building2,
    Calendar,
    Clock,
    GitBranch,
    Globe,
    Palette,
    Puzzle,
    Scale,
    Settings,
    Sliders,
    Sparkles,
    UserCheck,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { PropsWithChildren } from 'react';
import { useLocale } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type SettingsNavItem = {
    id: string;
    href: string;
    labelEn: string;
    labelAr: string;
    icon: LucideIcon;
    anyPermissions: string[];
};

type SettingsNavSection = {
    id: string;
    titleEn: string;
    titleAr: string;
    items: SettingsNavItem[];
};

const SETTINGS_SECTIONS: SettingsNavSection[] = [
    {
        id: 'identity_structure',
        titleEn: 'School Identity & Structure',
        titleAr: 'الهوية والهيكل المدرسي',
        items: [
            {
                id: 'profile',
                href: '/school-setup/profile',
                labelEn: 'School Profile',
                labelAr: 'ملف المدرسة',
                icon: Building2,
                anyPermissions: ['school_profile.view', 'school.settings.view'],
            },
            {
                id: 'branding',
                href: '/school-setup/branding',
                labelEn: 'Branding & Logo',
                labelAr: 'الهوية والشعار',
                icon: Palette,
                anyPermissions: ['school_branding.view', 'school.settings.view'],
            },
            {
                id: 'branches',
                href: '/school-setup/branches',
                labelEn: 'Branches',
                labelAr: 'الفروع',
                icon: GitBranch,
                anyPermissions: ['branches.view'],
            },
            {
                id: 'departments',
                href: '/school-setup/departments',
                labelEn: 'Departments',
                labelAr: 'الإدارات والأقسام',
                icon: Sliders,
                anyPermissions: ['departments.view'],
            },
            {
                id: 'academic-years',
                href: '/school-setup/academic-years',
                labelEn: 'Academic Years & Terms',
                labelAr: 'الأعوام الدراسية والترمات',
                icon: Calendar,
                anyPermissions: ['academic_years.view', 'academics.years.view', 'school.settings.view'],
            },
        ],
    },
    {
        id: 'operational_policies',
        titleEn: 'Operational Policies',
        titleAr: 'السياسات التشغيلية',
        items: [
            {
                id: 'calendar',
                href: '/school-setup/calendar',
                labelEn: 'School Calendar',
                labelAr: 'التقويم المدرسي',
                icon: Calendar,
                anyPermissions: ['school_calendar.view'],
            },
            {
                id: 'schedule',
                href: '/school-setup/schedule',
                labelEn: 'Schedule & Bell Timings',
                labelAr: 'مواعيد اليوم الدراسي',
                icon: Clock,
                anyPermissions: ['school.settings.view'],
            },
            {
                id: 'attendance',
                href: '/school-setup/attendance',
                labelEn: 'Attendance Policies',
                labelAr: 'سياسات الحضور والغياب',
                icon: UserCheck,
                anyPermissions: ['attendance_policies.view'],
            },
            {
                id: 'grading',
                href: '/school-setup/grading',
                labelEn: 'Grading & Results Policies',
                labelAr: 'سياسات الدرجات والنتائج',
                icon: Scale,
                anyPermissions: ['grading_policies.view'],
            },
            {
                id: 'localization',
                href: '/school-setup/localization',
                labelEn: 'Localization & Timezone',
                labelAr: 'اللغة والمنطقة الزمنية',
                icon: Globe,
                anyPermissions: ['school.settings.view'],
            },
        ],
    },
    {
        id: 'system_health',
        titleEn: 'System & Modules',
        titleAr: 'النظام والوحدات',
        items: [
            {
                id: 'modules',
                href: '/school-setup/modules',
                labelEn: 'System Modules',
                labelAr: 'وحدات النظام',
                icon: Puzzle,
                anyPermissions: ['modules.view'],
            },
            {
                id: 'wizard',
                href: '/school-setup/wizard',
                labelEn: 'Setup Wizard',
                labelAr: 'معالج الإعداد السريع',
                icon: Sparkles,
                anyPermissions: ['school_setup.wizard'],
            },
        ],
    },
];

export default function SchoolSettingsLayout({ children }: PropsWithChildren) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';
    const page = usePage();
    const auth = (page.props as { auth?: { permissions?: string[]; roles?: string[] } }).auth;
    const currentPath = (page.url ?? '').split('?')[0];
    const perms = new Set<string>(auth?.permissions ?? []);
    const isAdmin =
        (auth?.roles ?? []).includes('School Administrator') ||
        (auth?.roles ?? []).includes('super_admin');

    const visibleSections = SETTINGS_SECTIONS.map((sec) => ({
        ...sec,
        items: sec.items.filter(
            (item) => isAdmin || item.anyPermissions.some((p) => perms.has(p)),
        ),
    })).filter((sec) => sec.items.length > 0);

    const flatVisibleItems = visibleSections.flatMap((s) => s.items);

    return (
        <div className="space-y-4">
            {/* Mobile Horizontal Pill Navigation (< lg) */}
            <div className="overflow-x-auto pb-1 lg:hidden">
                <div className="flex items-center gap-1.5 whitespace-nowrap">
                    {flatVisibleItems.map((item) => {
                        const Icon = item.icon;
                        const active = currentPath === item.href || currentPath.startsWith(`${item.href}/`);
                        return (
                            <Link
                                key={item.id}
                                href={item.href}
                                className={cn(
                                    'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition-colors',
                                    active
                                        ? 'border-primary bg-primary text-primary-foreground shadow-xs'
                                        : 'border-border bg-white text-muted-foreground hover:bg-muted/50 hover:text-foreground',
                                )}
                            >
                                <Icon className="size-3.5 shrink-0" />
                                <span>{isAr ? item.labelAr : item.labelEn}</span>
                            </Link>
                        );
                    })}
                </div>
            </div>

            {/* 2-Column Unified Settings Hub (Desktop >= lg) */}
            <div className="flex flex-col gap-6 lg:flex-row lg:items-start">
                <aside className="hidden w-64 shrink-0 lg:sticky lg:top-20 lg:block">
                    <div className="rounded-xl border bg-white p-3 shadow-xs">
                        <div className="mb-3 flex items-center gap-2 border-b px-2 pb-2.5">
                            <div className="flex size-7 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <Settings className="size-4" />
                            </div>
                            <div className="min-w-0">
                                <p className="truncate text-sm font-semibold text-foreground">
                                    {isAr ? 'إعدادات المدرسة والنظام' : 'School & System Settings'}
                                </p>
                            </div>
                        </div>

                        <nav className="space-y-4">
                            {visibleSections.map((sec) => (
                                <div key={sec.id} className="space-y-1">
                                    <p className="px-2 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
                                        {isAr ? sec.titleAr : sec.titleEn}
                                    </p>
                                    {sec.items.map((item) => {
                                        const Icon = item.icon;
                                        const active = currentPath === item.href || currentPath.startsWith(`${item.href}/`);
                                        return (
                                            <Link
                                                key={item.id}
                                                href={item.href}
                                                className={cn(
                                                    'flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-xs font-medium transition-colors',
                                                    active
                                                        ? 'bg-primary/10 text-primary'
                                                        : 'text-muted-foreground hover:bg-muted/60 hover:text-foreground',
                                                )}
                                            >
                                                <Icon className="size-4 shrink-0" />
                                                <span className="truncate">{isAr ? item.labelAr : item.labelEn}</span>
                                            </Link>
                                        );
                                    })}
                                </div>
                            ))}
                        </nav>
                    </div>
                </aside>

                <div className="min-w-0 flex-1">{children}</div>
            </div>
        </div>
    );
}
