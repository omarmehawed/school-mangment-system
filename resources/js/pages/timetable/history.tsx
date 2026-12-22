import { Head } from '@inertiajs/react';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { TimetableSubNav } from '@/components/timetable/timetable-sub-nav';
import { TimetableSectionTabs } from '@/components/timetable/timetable-section-tabs';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type LogRow = {
    id: number;
    action: string;
    reason: string | null;
    created_at: string;
    version?: { id: number; name: string; code: string; status: string } | null;
    actor?: { id: number; name: string; username: string | null } | null;
};

type Props = {
    logs: { data: LogRow[]; total: number };
};

export default function TimetableChangeHistoryPage({ logs }: Props) {
    const { t, formatDate, formatNumber } = useLocale();

    useBreadcrumbs([
        { title: t('tt.section'), href: '/timetable/dashboard' },
        { title: t('navigation.tt_group_exceptions'), href: '/timetable/exceptions' },
        { title: t('tt.tabs.history'), href: '/timetable/history' },
    ]);

    return (
        <>
            <Head title={t('tt.history.title')} />
            <TimetableSectionTabs section="exceptions" />
            <PageHeader title={t('tt.history.title')} description={t('tt.history.description')} />
            <TimetableSubNav group="exceptions" />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('tt.history.title')} ({formatNumber(logs.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {logs.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        logs.data.map((log) => (
                            <div key={log.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <Badge variant="outline">{log.action}</Badge>
                                        <span>{log.version?.name ?? '—'}</span>
                                        {log.version && <LtrText className="font-mono text-xs text-muted-foreground">{log.version.code}</LtrText>}
                                    </div>
                                    {log.reason && <p className="text-xs text-muted-foreground">{log.reason}</p>}
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    {log.actor?.name ?? '—'} · {formatDate(log.created_at)}
                                </div>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>
        </>
    );
}
