import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/shared/page-header';
import { TimetableSubNav } from '@/components/timetable/timetable-sub-nav';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type ActivityRow = {
    id: number;
    action: string;
    reason: string | null;
    created_at: string;
    version?: { id: number; name: string; code: string; status: string } | null;
    actor?: { id: number; name: string } | null;
};

type Props = {
    stats: {
        published_timetables: number;
        draft_timetables: number;
        assigned_classes: number;
        unassigned_requirements: number;
        scheduled_weekly_periods: number;
        unscheduled_required_periods: number;
        teacher_workload_warnings: number;
        classroom_utilization_percent: number;
    };
    recentActivity: ActivityRow[];
};

export default function TimetableDashboardPage({ stats, recentActivity }: Props) {
    const { t, formatDate, formatNumber } = useLocale();

    useBreadcrumbs([
        { title: t('navigation.groups.timetable'), href: '/timetable/views' },
        { title: t('tt.dashboard.title'), href: '/timetable/dashboard' },
    ]);

    const kpis = [
        { key: 'pub', label: t('tt.kpi.published'), value: formatNumber(stats.published_timetables) },
        { key: 'draft', label: t('tt.kpi.drafts'), value: formatNumber(stats.draft_timetables) },
        { key: 'cls', label: t('tt.kpi.assigned_classes'), value: formatNumber(stats.assigned_classes) },
        { key: 'unass', label: t('tt.kpi.unassigned_reqs'), value: formatNumber(stats.unassigned_requirements) },
        { key: 'sched', label: t('tt.kpi.scheduled_periods'), value: formatNumber(stats.scheduled_weekly_periods) },
        { key: 'unsched', label: t('tt.kpi.unscheduled_periods'), value: formatNumber(stats.unscheduled_required_periods) },
        { key: 'warn', label: t('tt.kpi.workload_warnings'), value: formatNumber(stats.teacher_workload_warnings) },
        { key: 'util', label: t('tt.kpi.room_utilization'), value: `${formatNumber(stats.classroom_utilization_percent)}%` },
    ];

    return (
        <>
            <Head title={t('tt.dashboard.title')} />
            <PageHeader title={t('tt.dashboard.title')} description={t('tt.dashboard.description')} />
            <TimetableSubNav group="views" />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {kpis.map((kpi) => (
                    <Card key={kpi.key}>
                        <CardHeader className="pb-2">
                            <CardTitle className="text-sm font-medium text-muted-foreground">{kpi.label}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">{kpi.value}</div>
                        </CardContent>
                    </Card>
                ))}
            </div>

            <Card className="mt-4">
                <CardHeader>
                    <CardTitle>{t('tt.history.title')}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {recentActivity.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        recentActivity.map((row) => (
                            <div key={row.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div className="space-y-0.5">
                                    <div className="flex items-center gap-2 font-medium">
                                        <Badge variant="outline">{row.action}</Badge>
                                        <span>{row.version?.name ?? '—'}</span>
                                    </div>
                                    {row.reason && <p className="text-xs text-muted-foreground">{row.reason}</p>}
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    {row.actor?.name ?? '—'} · {formatDate(row.created_at)}
                                </div>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>
        </>
    );
}
