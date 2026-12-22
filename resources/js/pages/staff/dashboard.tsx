import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, Briefcase, GraduationCap, Plus, Tag, UserCheck, UserMinus, Users } from 'lucide-react';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type RecentEmployee = {
    id: number;
    employee_number: string;
    first_name: string | null;
    last_name: string | null;
    first_name_en: string | null;
    last_name_en: string | null;
    first_name_ar: string | null;
    last_name_ar: string | null;
    job_title_en: string;
    job_title_ar: string;
    staff_type: string;
    status: string;
    hire_date: string;
    branch?: { name_en: string; name_ar: string } | null;
    department?: { name_en: string; name_ar: string } | null;
};

type Props = {
    metrics: {
        total_employees: number;
        active_employees: number;
        teachers: number;
        administrative: number;
        support: number;
        on_leave: number;
        suspended: number;
        unlinked_accounts: number;
        expiring_contracts: number;
        expiring_certifications: number;
        expiring_documents: number;
    };
    recentEmployees: RecentEmployee[];
};

export default function StaffDashboard({ metrics, recentEmployees }: Props) {
    const { locale, t, localized, enumLabel, formatDate, formatNumber } = useLocale();

    useBreadcrumbs([
        { title: t('staff.section'), href: '/staff' },
        { title: t('staff.dashboard.title'), href: '/staff/dashboard' },
    ]);

    const employeeName = (emp: RecentEmployee): string => {
        const single = `${emp.first_name ?? ''} ${emp.last_name ?? ''}`.trim();
        if (single) {
            return single;
        }
        const ar = `${emp.first_name_ar ?? ''} ${emp.last_name_ar ?? ''}`.trim();
        const en = `${emp.first_name_en ?? ''} ${emp.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    return (
        <>
            <Head title={t('staff.dashboard.title')} />
            <PageHeader
                title={t('staff.dashboard.title')}
                description={t('staff.dashboard.description')}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild variant="outline">
                            <Link href="/staff/classifications">
                                <Tag className="me-1.5 h-4 w-4" />
                                {t('navigation.staff_classifications')}
                            </Link>
                        </Button>
                        <Button asChild>
                            <Link href="/staff/create">
                                <Plus className="me-1.5 h-4 w-4" />
                                {t('staff.directory.create')}
                            </Link>
                        </Button>
                    </div>
                }
            />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label={t('staff.dashboard.total_employees')} value={formatNumber(metrics.total_employees)} icon={Users} />
                <StatCard label={t('staff.dashboard.active_employees')} value={formatNumber(metrics.active_employees)} icon={UserCheck} />
                <StatCard label={t('staff.dashboard.teachers')} value={formatNumber(metrics.teachers)} icon={GraduationCap} />
                <StatCard label={t('staff.dashboard.administrative')} value={formatNumber(metrics.administrative)} icon={Briefcase} />
                <StatCard label={t('staff.dashboard.support')} value={formatNumber(metrics.support)} icon={Users} />
                <StatCard label={t('staff.dashboard.on_leave')} value={formatNumber(metrics.on_leave)} icon={UserMinus} />
                <StatCard label={t('staff.dashboard.suspended')} value={formatNumber(metrics.suspended)} icon={AlertTriangle} />
                <StatCard label={t('staff.dashboard.unlinked_accounts')} value={formatNumber(metrics.unlinked_accounts)} icon={UserMinus} />
            </div>

            <div className="grid gap-4 sm:grid-cols-3">
                <StatCard label={t('staff.dashboard.expiring_contracts')} value={formatNumber(metrics.expiring_contracts)} icon={AlertTriangle} />
                <StatCard
                    label={t('staff.dashboard.expiring_certifications')}
                    value={formatNumber(metrics.expiring_certifications)}
                    icon={AlertTriangle}
                />
                <StatCard label={t('staff.dashboard.expiring_documents')} value={formatNumber(metrics.expiring_documents)} icon={AlertTriangle} />
            </div>

            <Card>
                <CardHeader className="flex flex-row items-center justify-between gap-2">
                    <CardTitle>{t('staff.dashboard.recent_employees')}</CardTitle>
                    <Button asChild size="sm" variant="outline">
                        <Link href="/staff">{t('navigation.staff_directory')}</Link>
                    </Button>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {recentEmployees.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        recentEmployees.map((emp) => (
                            <div key={emp.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <Link href={`/staff/${emp.id}`} className="hover:underline">
                                            {employeeName(emp)}
                                        </Link>
                                        <LtrText className="font-mono text-xs text-muted-foreground">{emp.employee_number}</LtrText>
                                        <Badge variant="secondary">{enumLabel('staff_type', emp.staff_type)}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {localized(emp, 'job_title')} · {localized(emp.branch)} · {formatDate(emp.hire_date)}
                                    </div>
                                </div>
                                <StatusBadge status={emp.status} />
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>
        </>
    );
}
