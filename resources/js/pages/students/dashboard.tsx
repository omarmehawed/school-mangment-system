import { Head, Link, router } from '@inertiajs/react';
import { CheckCircle2, Clock, FileText, GraduationCap, UserCheck, UserPlus, Users, XCircle } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type BreakdownRow = { id: number; name_en: string; name_ar: string; count: number };

type Props = {
    metrics: {
        total_students: number;
        active_students: number;
        prospective_students: number;
        new_admissions: number;
        pending_applications: number;
        accepted_applications: number;
        rejected_applications: number;
        active_enrollments: number;
        unassigned_students: number;
    };
    byBranch: BreakdownRow[];
    byGrade: BreakdownRow[];
    academicYears: { id: number; name_en: string; name_ar: string }[];
    branches: { id: number; name_en: string; name_ar: string }[];
    filters: { academic_year_id: string; branch_id: string };
};

export default function StudentDashboard({ metrics, byBranch, byGrade, academicYears, branches, filters }: Props) {
    const { t, localized, formatNumber } = useLocale();

    useBreadcrumbs([
        { title: t('students.section'), href: '/students' },
        { title: t('students.dashboard.title'), href: '/students/dashboard' },
    ]);

    const applyFilter = (key: 'academic_year_id' | 'branch_id', value: string) => {
        router.get('/students/dashboard', { ...filters, [key]: value }, { preserveState: true, replace: true });
    };

    return (
        <>
            <Head title={t('students.dashboard.title')} />
            <PageHeader
                title={t('students.dashboard.title')}
                description={t('students.dashboard.description')}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild variant="outline">
                            <Link href="/students/applications">{t('navigation.admission_applications')}</Link>
                        </Button>
                        <Button asChild>
                            <Link href="/students">{t('navigation.students_directory')}</Link>
                        </Button>
                    </div>
                }
            />

            <div className="flex flex-wrap gap-3">
                <select
                    value={filters.academic_year_id}
                    onChange={(e) => applyFilter('academic_year_id', e.target.value)}
                    className="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">{t('academic.offerings.academic_year')}</option>
                    {academicYears.map((y) => (
                        <option key={y.id} value={y.id}>
                            {localized(y)}
                        </option>
                    ))}
                </select>
                <select
                    value={filters.branch_id}
                    onChange={(e) => applyFilter('branch_id', e.target.value)}
                    className="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">{t('academic.offerings.branch')}</option>
                    {branches.map((b) => (
                        <option key={b.id} value={b.id}>
                            {localized(b)}
                        </option>
                    ))}
                </select>
            </div>

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <StatCard label={t('students.dashboard.total_students')} value={formatNumber(metrics.total_students)} icon={Users} />
                <StatCard label={t('students.dashboard.active_students')} value={formatNumber(metrics.active_students)} icon={UserCheck} />
                <StatCard label={t('students.dashboard.prospective_students')} value={formatNumber(metrics.prospective_students)} icon={UserPlus} />
                <StatCard label={t('students.dashboard.new_admissions')} value={formatNumber(metrics.new_admissions)} icon={FileText} />
                <StatCard label={t('students.dashboard.pending_applications')} value={formatNumber(metrics.pending_applications)} icon={Clock} />
                <StatCard label={t('students.dashboard.accepted_applications')} value={formatNumber(metrics.accepted_applications)} icon={CheckCircle2} />
                <StatCard label={t('students.dashboard.rejected_applications')} value={formatNumber(metrics.rejected_applications)} icon={XCircle} />
                <StatCard label={t('students.dashboard.active_enrollments')} value={formatNumber(metrics.active_enrollments)} icon={GraduationCap} />
                <StatCard label={t('students.dashboard.unassigned_students')} value={formatNumber(metrics.unassigned_students)} icon={Clock} />
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>{t('students.dashboard.by_branch')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {byBranch.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            byBranch.map((row) => (
                                <div key={row.id} className="flex items-center justify-between rounded border p-2.5">
                                    <span>{localized(row)}</span>
                                    <span className="font-mono font-semibold">{formatNumber(row.count)}</span>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('students.dashboard.by_grade')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {byGrade.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            byGrade.map((row) => (
                                <div key={row.id} className="flex items-center justify-between rounded border p-2.5">
                                    <span>{localized(row)}</span>
                                    <span className="font-mono font-semibold">{formatNumber(row.count)}</span>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
