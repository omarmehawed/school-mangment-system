import { Head } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Summary = {
    total_summons: number;
    overdue_summons: number;
    no_show_summons: number;
    total_meetings: number;
    total_incidents: number;
    total_requests: number;
};

type StatusCount = { status: string; count: number };

type Props = {
    summary: Summary;
    summonsByStatus: StatusCount[];
};

export default function StudentAffairsReportsPage({ summary, summonsByStatus }: Props) {
    const { t, enumLabel, formatNumber } = useLocale();

    useBreadcrumbs([
        { title: t('sa.section'), href: '/student-affairs/dashboard' },
        { title: t('sa.reports.title'), href: '/student-affairs/reports' },
    ]);

    const cards = [
        { label: t('sa.reports.total_summons'), value: summary.total_summons },
        { label: t('sa.reports.overdue_summons'), value: summary.overdue_summons },
        { label: t('sa.reports.no_show_summons'), value: summary.no_show_summons },
        { label: t('sa.reports.total_meetings'), value: summary.total_meetings },
        { label: t('sa.reports.total_incidents'), value: summary.total_incidents },
        { label: t('sa.reports.total_requests'), value: summary.total_requests },
    ];

    return (
        <>
            <Head title={t('sa.reports.title')} />
            <PageHeader
                title={t('sa.reports.title')}
                description={t('sa.reports.description')}
                actions={
                    <Button asChild>
                        <a href="/student-affairs/reports/export-summons">
                            <Download className="me-1.5 h-4 w-4" />
                            {t('sa.reports.export_csv')}
                        </a>
                    </Button>
                }
            />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {cards.map((card) => (
                    <Card key={card.label}>
                        <CardHeader className="pb-2">
                            <CardTitle className="text-sm font-medium text-muted-foreground">{card.label}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">{formatNumber(card.value)}</div>
                        </CardContent>
                    </Card>
                ))}
            </div>

            <Card className="mt-6">
                <CardHeader>
                    <CardTitle>{t('sa.reports.summons_by_status')}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {summonsByStatus.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        summonsByStatus.map((row) => (
                            <div key={row.status} className="flex items-center justify-between rounded border p-3">
                                <Badge variant="outline">{enumLabel('summons_status', row.status)}</Badge>
                                <span className="font-semibold">{formatNumber(row.count)}</span>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>
        </>
    );
}
