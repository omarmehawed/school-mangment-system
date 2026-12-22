import { Link, usePage } from '@inertiajs/react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';
import type { Auth } from '@/types';

export type TimetableSubNavGroup = 'views' | 'templates' | 'assignments' | 'builder' | 'exceptions';

type TabDef = {
    href: string;
    labelKey: TranslationKey;
    permission?: string;
};

const TABS_BY_GROUP: Record<TimetableSubNavGroup, TabDef[]> = {
    views: [
        { href: '/timetable/views', labelKey: 'tt.tabs.view_print', permission: 'timetables.view' },
        { href: '/timetable/dashboard', labelKey: 'tt.tabs.overview_kpis', permission: 'timetables.view' },
    ],
    templates: [
        { href: '/timetable/templates', labelKey: 'tt.tabs.bell_schedule', permission: 'timetable_templates.view' },
        { href: '/timetable/settings', labelKey: 'tt.tabs.policies', permission: 'timetable_settings.manage' },
    ],
    assignments: [
        { href: '/timetable/assignments', labelKey: 'tt.tabs.assignment_matrix', permission: 'teaching_assignments.view' },
        { href: '/timetable/requirements', labelKey: 'tt.tabs.requirements_list', permission: 'class_subject_requirements.view' },
    ],
    builder: [
        { href: '/timetable/builder', labelKey: 'tt.tabs.interactive_builder', permission: 'timetables.view' },
        { href: '/timetable/versions', labelKey: 'tt.tabs.versions_publishing', permission: 'timetables.view' },
        { href: '/timetable/generator', labelKey: 'tt.tabs.assisted_generator', permission: 'timetables.generate' },
    ],
    exceptions: [
        { href: '/timetable/exceptions', labelKey: 'tt.tabs.exceptions_subs', permission: 'timetable_changes.view' },
        { href: '/timetable/history', labelKey: 'tt.tabs.change_history', permission: 'timetable_changes.view' },
    ],
};

export function TimetableSubNav({ group }: { group: TimetableSubNavGroup }) {
    const page = usePage<{ auth?: Auth }>();
    const permissions = page.props.auth?.permissions ?? [];
    const { t } = useLocale();
    const { isCurrentUrl } = useCurrentUrl();

    const tabs = TABS_BY_GROUP[group].filter((tab) => !tab.permission || permissions.includes(tab.permission));

    if (tabs.length <= 1) {
        return null;
    }

    return (
        <div className="no-print mb-4 flex flex-wrap items-center gap-1 border-b pb-2">
            {tabs.map((tab) => {
                const active = isCurrentUrl(tab.href);
                return (
                    <Link
                        key={tab.href}
                        href={tab.href}
                        prefetch
                        className={`rounded-md px-3 py-1.5 text-sm font-medium transition-colors ${
                            active
                                ? 'bg-primary text-primary-foreground shadow-2xs'
                                : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                        }`}
                    >
                        {t(tab.labelKey)}
                    </Link>
                );
            })}
        </div>
    );
}
