import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, Calendar, FileText, FolderTree, GraduationCap, Scale, ShieldAlert, Users } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Button } from '@/components/ui/button';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    metrics: {
        total_students: number;
        active_students: number;
        open_cases: number;
        unresolved_incidents: number;
        pending_discipline: number;
        pending_summons: number;
        upcoming_meetings: number;
        pending_requests: number;
        issued_certificates: number;
        pending_transfers: number;
        pending_withdrawals: number;
    };
};

export default function StudentAffairsDashboard({ metrics }: Props) {
    const { t, formatNumber } = useLocale();

    useBreadcrumbs([
        { title: t('sa.section'), href: '/student-affairs/dashboard' },
        { title: t('sa.dashboard.title'), href: '/student-affairs/dashboard' },
    ]);

    return (
        <>
            <Head title={t('sa.dashboard.title')} />
            <PageHeader
                title={t('sa.dashboard.title')}
                description={t('sa.dashboard.description')}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild variant="outline">
                            <Link href="/student-affairs/cases">{t('navigation.sa_cases')}</Link>
                        </Button>
                        <Button asChild>
                            <Link href="/student-affairs/summons">{t('navigation.sa_summons')}</Link>
                        </Button>
                    </div>
                }
            />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label={t('students.dashboard.total_students')} value={formatNumber(metrics.total_students)} icon={Users} />
                <StatCard label={t('students.dashboard.active_students')} value={formatNumber(metrics.active_students)} icon={GraduationCap} />
                <StatCard label={t('navigation.sa_cases')} value={formatNumber(metrics.open_cases)} icon={FolderTree} />
                <StatCard label={t('navigation.sa_incidents')} value={formatNumber(metrics.unresolved_incidents)} icon={ShieldAlert} />
                <StatCard label={t('navigation.sa_discipline')} value={formatNumber(metrics.pending_discipline)} icon={Scale} />
                <StatCard label={t('navigation.sa_summons')} value={formatNumber(metrics.pending_summons)} icon={AlertTriangle} />
                <StatCard label={t('navigation.sa_meetings')} value={formatNumber(metrics.upcoming_meetings)} icon={Calendar} />
                <StatCard label={t('navigation.sa_requests')} value={formatNumber(metrics.pending_requests)} icon={FileText} />
                <StatCard label={t('navigation.sa_certificates')} value={formatNumber(metrics.issued_certificates)} icon={FileText} />
                <StatCard label={t('navigation.sa_transfer_cases')} value={formatNumber(metrics.pending_transfers)} icon={FolderTree} />
                <StatCard label={t('navigation.sa_withdrawal_cases')} value={formatNumber(metrics.pending_withdrawals)} icon={AlertTriangle} />
            </div>
        </>
    );
}
