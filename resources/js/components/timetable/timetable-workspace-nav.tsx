import { Link } from '@inertiajs/react';
import { Calendar, CheckCircle2, Clock, Eye, History, LayoutGrid, Users } from 'lucide-react';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';

export type TimetableSection =
    | 'overview'
    | 'basic-timings'
    | 'class-planning'
    | 'builder'
    | 'publishing'
    | 'views'
    | 'history';

const SECTIONS: { key: TimetableSection; href: string; labelKey: TranslationKey; icon: typeof LayoutGrid }[] = [
    { key: 'overview', href: '/timetable', labelKey: 'tt.nav.overview', icon: LayoutGrid },
    { key: 'basic-timings', href: '/timetable/basic-timings', labelKey: 'tt.nav.basic_timings', icon: Clock },
    { key: 'class-planning', href: '/timetable/class-planning', labelKey: 'tt.nav.class_planning', icon: Users },
    { key: 'builder', href: '/timetable/builder', labelKey: 'tt.nav.builder', icon: Calendar },
    { key: 'publishing', href: '/timetable/publishing', labelKey: 'tt.nav.publishing', icon: CheckCircle2 },
    { key: 'views', href: '/timetable/views', labelKey: 'tt.nav.views', icon: Eye },
    { key: 'history', href: '/timetable/history', labelKey: 'tt.nav.history', icon: History },
];

export function TimetableWorkspaceNav({ active }: { active: TimetableSection }) {
    const { t } = useLocale();

    return (
        <div className="no-print mb-5 overflow-x-auto border-b pb-3">
            <nav className="inline-flex min-w-full items-center gap-1 rounded-xl border bg-muted/40 p-1 sm:min-w-0">
                {SECTIONS.map((s) => {
                    const Icon = s.icon;
                    const isActive = active === s.key;
                    return (
                        <Link
                            key={s.key}
                            href={s.href}
                            className={`inline-flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium transition ${
                                isActive
                                    ? 'bg-background text-foreground shadow-xs'
                                    : 'text-muted-foreground hover:bg-background/60 hover:text-foreground'
                            }`}
                        >
                            <Icon className="size-4" />
                            <span>{t(s.labelKey)}</span>
                        </Link>
                    );
                })}
            </nav>
        </div>
    );
}
