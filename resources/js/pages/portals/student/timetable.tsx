import { Head } from '@inertiajs/react';
import { Calendar, CalendarClock, Clock, DoorOpen } from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';
import type { StudentProfile } from './types';
import { pickLocale } from './types';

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

type Props = {
    student: StudentProfile;
    today_day_of_week: number;
    days: DayGroup[];
    today_entries: TimetableEntryItem[];
};

const DAY_KEYS: Record<number, TranslationKey> = {
    0: 'student_portal.day_0',
    1: 'student_portal.day_1',
    2: 'student_portal.day_2',
    3: 'student_portal.day_3',
    4: 'student_portal.day_4',
    5: 'student_portal.day_5',
    6: 'student_portal.day_6',
};

export default function StudentTimetablePage({ today_day_of_week, days, today_entries }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [mode, setMode] = useState<'daily' | 'weekly'>('weekly');

    useBreadcrumbs([
        { title: t('student_portal.title'), href: '/portal/student' },
        { title: t('student_portal.timetable_title'), href: '/portal/student/timetable' },
    ]);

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
                                {t('student_portal.room_label')}: {roomName}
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
            <Head title={t('student_portal.timetable_title')} />

            <PageHeader
                title={t('student_portal.timetable_title')}
                description={t('student_portal.timetable_subtitle')}
                actions={
                    <div className="flex items-center gap-1 rounded-lg border bg-background p-1">
                        <Button
                            type="button"
                            size="sm"
                            variant={mode === 'daily' ? 'default' : 'ghost'}
                            onClick={() => setMode('daily')}
                        >
                            <Calendar className="me-1.5 size-4" />
                            {t('student_portal.daily_view')}
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant={mode === 'weekly' ? 'default' : 'ghost'}
                            onClick={() => setMode('weekly')}
                        >
                            <CalendarClock className="me-1.5 size-4" />
                            {t('student_portal.weekly_view')}
                        </Button>
                    </div>
                }
            />

            {days.length === 0 ? (
                <Card>
                    <CardContent className="py-12 text-center text-sm text-muted-foreground">
                        {t('student_portal.no_timetable')}
                    </CardContent>
                </Card>
            ) : mode === 'daily' ? (
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <span>{t(DAY_KEYS[today_day_of_week] ?? 'student_portal.day_0')}</span>
                            <Badge variant="default">{t('student_portal.today_badge')}</Badge>
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {today_entries.length === 0 ? (
                            <p className="py-8 text-center text-sm text-muted-foreground">
                                {t('student_portal.no_classes_today')}
                            </p>
                        ) : (
                            <div className="space-y-2.5">{today_entries.map(renderEntryRow)}</div>
                        )}
                    </CardContent>
                </Card>
            ) : (
                <div className="grid gap-4 lg:grid-cols-2">
                    {days.map((day) => {
                        const isToday = day.day_of_week === today_day_of_week;
                        return (
                            <Card key={day.day_of_week} className={isToday ? 'border-primary/40' : undefined}>
                                <CardHeader className="pb-3">
                                    <CardTitle className="flex items-center gap-2 text-base">
                                        <span>{t(DAY_KEYS[day.day_of_week] ?? 'student_portal.day_0')}</span>
                                        {isToday && <Badge variant="default">{t('student_portal.today_badge')}</Badge>}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-2.5">
                                    {day.entries.map(renderEntryRow)}
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
