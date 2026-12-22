import { Link, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    BookOpen,
    Calendar,
    Clock,
    GitBranch,
    History,
    LayoutGrid,
    ListChecks,
    Settings,
    Sliders,
    Sparkles,
    UserCheck,
} from 'lucide-react';
import { useMemo } from 'react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';
import type { Auth } from '@/types';

export type TimetableSectionId = 'timetables' | 'builder' | 'exceptions' | 'setup';

type TabDefinition = {
    id: string;
    href: string;
    labelKey: TranslationKey;
    permission: string;
    icon: LucideIcon;
};

const SECTION_TABS: Record<TimetableSectionId, TabDefinition[]> = {
    timetables: [
        {
            id: 'overview',
            href: '/timetable/dashboard',
            labelKey: 'tt.tabs.overview',
            permission: 'timetables.view',
            icon: LayoutGrid,
        },
        {
            id: 'views',
            href: '/timetable/views',
            labelKey: 'tt.tabs.views',
            permission: 'timetables.view',
            icon: BookOpen,
        },
    ],
    builder: [
        {
            id: 'versions',
            href: '/timetable/versions',
            labelKey: 'tt.tabs.versions',
            permission: 'timetables.view',
            icon: GitBranch,
        },
        {
            id: 'builder',
            href: '/timetable/builder',
            labelKey: 'tt.tabs.builder',
            permission: 'timetables.view',
            icon: Calendar,
        },
        {
            id: 'generator',
            href: '/timetable/generator',
            labelKey: 'tt.tabs.generator',
            permission: 'timetables.generate',
            icon: Sparkles,
        },
    ],
    exceptions: [
        {
            id: 'exceptions',
            href: '/timetable/exceptions',
            labelKey: 'tt.tabs.exceptions',
            permission: 'timetable_changes.view',
            icon: Sliders,
        },
        {
            id: 'history',
            href: '/timetable/history',
            labelKey: 'tt.tabs.history',
            permission: 'timetable_changes.view',
            icon: History,
        },
    ],
    setup: [
        {
            id: 'templates',
            href: '/timetable/templates',
            labelKey: 'tt.tabs.templates',
            permission: 'timetable_templates.view',
            icon: Clock,
        },
        {
            id: 'requirements',
            href: '/timetable/requirements',
            labelKey: 'tt.tabs.requirements',
            permission: 'class_subject_requirements.view',
            icon: ListChecks,
        },
        {
            id: 'assignments',
            href: '/timetable/assignments',
            labelKey: 'tt.tabs.assignments',
            permission: 'teaching_assignments.view',
            icon: UserCheck,
        },
        {
            id: 'settings',
            href: '/timetable/settings',
            labelKey: 'tt.tabs.settings',
            permission: 'timetable_settings.manage',
            icon: Settings,
        },
    ],
};

type Props = {
    section: TimetableSectionId;
    /** Optional version_id to carry across tabs inside the Builder & Versions section. */
    versionId?: number | string | null;
};

export function TimetableSectionTabs({ section, versionId }: Props) {
    const page = usePage<{ auth?: Auth }>();
    const permissions = page.props.auth?.permissions ?? [];
    const { t } = useLocale();
    const { isCurrentUrl } = useCurrentUrl();

    const activeVersionId = useMemo(() => {
        if (section !== 'builder') {
            return null;
        }
        if (versionId !== undefined && versionId !== null && String(versionId) !== '') {
            return String(versionId);
        }
        const queryIdx = page.url.indexOf('?');
        if (queryIdx === -1) {
            return null;
        }
        const params = new URLSearchParams(page.url.slice(queryIdx + 1));
        const fromUrl = params.get('version_id');
        return fromUrl && fromUrl.trim() !== '' ? fromUrl : null;
    }, [section, versionId, page.url]);

    const visibleTabs = useMemo(
        () => SECTION_TABS[section].filter((tab) => permissions.includes(tab.permission)),
        [section, permissions],
    );

    if (visibleTabs.length === 0) {
        return null;
    }

    const resolveHref = (baseHref: string): string => {
        if (section === 'builder' && activeVersionId) {
            return `${baseHref}?version_id=${encodeURIComponent(activeVersionId)}`;
        }
        return baseHref;
    };

    return (
        <nav
            aria-label={t('tt.section')}
            className="mb-4 flex items-center gap-1 overflow-x-auto border-b border-border/80 pb-2 print:hidden"
        >
            {visibleTabs.map((tab) => {
                const Icon = tab.icon;
                const active = isCurrentUrl(tab.href);

                return (
                    <Link
                        key={tab.id}
                        href={resolveHref(tab.href)}
                        className={`inline-flex shrink-0 items-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-colors ${
                            active
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                        }`}
                    >
                        <Icon className="size-4 shrink-0" />
                        <span>{t(tab.labelKey)}</span>
                    </Link>
                );
            })}
        </nav>
    );
}
