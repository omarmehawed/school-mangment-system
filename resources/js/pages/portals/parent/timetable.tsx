import { Head } from '@inertiajs/react';
import { Calendar, CalendarClock, Clock, DoorOpen } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { ChildSwitcherBar } from './components/child-switcher-bar';
import type { ParentPortalBaseProps } from './types';
import { pickLocale, withChildQuery } from './types';

type TimetableEntryItem = {
    id: number;
    day_of_week: number;
    period_order: number;
    period_name_en: string;
    period_name_ar: string;
    start_time: string | null;
    end_time: string | null;
    subject_id: number | null;
    subject_name_en: string | null;
    subject_name_ar: string | null;
    classroom_name_en: string | null;
    classroom_name_ar: string | null;
    entry_type: string;
};

type DayGroup = {
    day_of_week: number;
    entries: TimetableEntryItem[];
};

type Props = ParentPortalBaseProps & {
    today_day_of_week: number;
    days: DayGroup[];
    today_entries: TimetableEntryItem[];
};

export default function ParentTimetablePage({
    children,
    selectedChild,
    selected_child_id,
    today_day_of_week,
    days,
    today_entries,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('portal.parent.title'), href: withChildQuery('/portal/parent', selected_child_id) },
        {
            title: t('portal.parent.timetable_title'),
            href: withChildQuery('/portal/parent/timetable', selected_child_id),
        },
    ]);

    const dayLabel = (dayOfWeek: number): string => t(`portal.parent.day_${dayOfWeek}`);

    const renderEntryRow = (entry: TimetableEntryItem) => {
        const subjectName = pickLocale(isAr, entry.subject_name_en, entry.subject_name_ar);
        const periodName = pickLocale(isAr, entry.period_name_en, entry.period_name_ar);
        const roomName = pickLocale(isAr, entry.classroom_name_en, entry.classroom_name_ar);

        return (
            <div
                key={entry.id}
                className="flex flex-col gap-2 rounded-lg border p-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div className="min-w-0 space-y-0.5">
                    <p className="font-medium">{subjectName || periodName}</p>
                    <div className="flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                        <span>{periodName}</span>
                        {roomName && (
                            <span className="inline-flex items-center gap-1">
                                <DoorOpen className="size-3.5" />
                                {t('portal.parent.room_label')}: {roomName}
                            </span>
                        )}
                    </div>
                </div>
                {(entry.start_time || entry.end_time) && (
                    <Badge variant="outline" className="w-fit shrink-0 font-mono text-xs">
                        <Clock className="me-1 size-3" />
                        {entry.start_time ?? ''}
                        {entry.end_time ? ` - ${entry.end_time}` : ''}
                    </Badge>
                )}
            </div>
        );
    };

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.timetable_title')} />

            <PageHeader
                title={t('portal.parent.timetable_title')}
                description={t('portal.parent.timetable_subtitle')}
            />

            <ChildSwitcherBar childrenList={children} selectedChild={selectedChild} />

            {/* Today's Classes Strip */}
            <Card className="border-primary/20">
                <CardHeader className="pb-3">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <CalendarClock className="size-4 text-primary" />
                        {t('portal.parent.today_schedule')} — {dayLabel(today_day_of_week)}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    {today_entries.length === 0 ? (
                        <p className="py-4 text-center text-sm text-muted-foreground">
                            {t('portal.parent.no_classes_today')}
                        </p>
                    ) : (
                        <div className="grid gap-2.5 md:grid-cols-2">{today_entries.map(renderEntryRow)}</div>
                    )}
                </CardContent>
            </Card>

            {/* Full Weekly Grid */}
            {days.length === 0 ? (
                <Card>
                    <CardContent className="py-12 text-center text-sm text-muted-foreground">
                        {t('portal.parent.no_timetable')}
                    </CardContent>
                </Card>
            ) : (
                <div className="grid gap-4 lg:grid-cols-2">
                    {days.map((day) => {
                        const isToday = day.day_of_week === today_day_of_week;
                        return (
                            <Card key={day.day_of_week} className={isToday ? 'border-primary/40' : undefined}>
                                <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-3">
                                    <CardTitle className="flex items-center gap-2 text-base">
                                        <Calendar className="size-4 text-primary" />
                                        {dayLabel(day.day_of_week)}
                                    </CardTitle>
                                    {isToday && <Badge variant="default">{t('portal.parent.today_badge')}</Badge>}
                                </CardHeader>
                                <CardContent className="space-y-2.5">
                                    {day.entries.length === 0 ? (
                                        <p className="py-4 text-center text-sm text-muted-foreground">
                                            {t('portal.parent.no_classes_day')}
                                        </p>
                                    ) : (
                                        day.entries.map(renderEntryRow)
                                    )}
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
