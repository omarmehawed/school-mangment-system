import { Calendar } from 'lucide-react';
import { EmptyState } from '@/components/feedback/empty-state';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useLocale } from '@/lib/i18n';
import type { ScheduleEntry } from '../types';

type ScheduleTabProps = {
    schedule: ScheduleEntry[];
};

const DAY_KEYS: Record<number, string> = {
    0: 'day_sunday',
    1: 'day_monday',
    2: 'day_tuesday',
    3: 'day_wednesday',
    4: 'day_thursday',
    5: 'day_friday',
    6: 'day_saturday',
};

export function ScheduleTab({ schedule }: ScheduleTabProps) {
    const { t } = useLocale();

    if (schedule.length === 0) {
        return (
            <EmptyState
                title={t('teacher_portal.schedule_empty_title')}
                description={t('teacher_portal.schedule_empty_desc')}
                icon={Calendar}
            />
        );
    }

    const groupedByDay = new Map<number, ScheduleEntry[]>();
    for (const entry of schedule) {
        const list = groupedByDay.get(entry.day_of_week) ?? [];
        list.push(entry);
        groupedByDay.set(entry.day_of_week, list);
    }

    const sortedDays = Array.from(groupedByDay.keys()).sort((a, b) => a - b);

    return (
        <div className="space-y-4">
            {sortedDays.map((day) => {
                const entries = groupedByDay.get(day) ?? [];
                const dayKey = DAY_KEYS[day] ?? 'day_sunday';

                return (
                    <Card key={day}>
                        <CardHeader className="pb-3">
                            <CardTitle className="text-base">{t(`teacher_portal.${dayKey}`)}</CardTitle>
                            <CardDescription>
                                {entries.length} {t('teacher_portal.sessions_count_suffix')}
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div className="overflow-x-auto">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>{t('teacher_portal.col_period')}</TableHead>
                                            <TableHead>{t('teacher_portal.col_time')}</TableHead>
                                            <TableHead>{t('teacher_portal.col_subject')}</TableHead>
                                            <TableHead>{t('teacher_portal.col_class')}</TableHead>
                                            <TableHead>{t('teacher_portal.col_classroom')}</TableHead>
                                            <TableHead>{t('teacher_portal.col_delivery_mode')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {entries.map((entry) => (
                                            <TableRow key={entry.id}>
                                                <TableCell className="font-medium">{entry.period_name}</TableCell>
                                                <TableCell className="tabular-nums text-muted-foreground">
                                                    {entry.start_time && entry.end_time
                                                        ? `${entry.start_time.slice(0, 5)} – ${entry.end_time.slice(0, 5)}`
                                                        : '—'}
                                                </TableCell>
                                                <TableCell>{entry.subject_name}</TableCell>
                                                <TableCell>
                                                    {entry.class_name}
                                                    {entry.grade_level_name ? ` (${entry.grade_level_name})` : ''}
                                                </TableCell>
                                                <TableCell>{entry.classroom_name ?? '—'}</TableCell>
                                                <TableCell>
                                                    <Badge variant="outline">{entry.delivery_mode}</Badge>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>
                        </CardContent>
                    </Card>
                );
            })}
        </div>
    );
}
