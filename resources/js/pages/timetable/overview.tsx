import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, ArrowRight, Calendar, CheckCircle2, Clock, Eye, Layers, Users } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { TimetableWorkspaceNav } from '@/components/timetable/timetable-workspace-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Branch = { id: number; name_en: string; name_ar: string };
type AcademicYear = { id: number; name_en: string; name_ar: string };
type Version = {
    id: number;
    version_number: number;
    name_en: string;
    name_ar: string;
    status: string;
    published_at: string | null;
    branch?: Branch;
    academic_year?: AcademicYear;
};
type ClassSummary = {
    school_class_id: number;
    class_name_en: string;
    class_name_ar: string;
    grade_name_en: string;
    grade_name_ar: string;
    required_slots: number;
    filled_slots: number;
    missing_slots: number;
    is_complete: boolean;
};
type ChangeLog = {
    id: number;
    action: string;
    reason: string | null;
    created_at: string;
    actor?: { id: number; name: string } | null;
    version?: { id: number; name_en: string; name_ar: string; version_number: number } | null;
};

type Props = {
    branches: Branch[];
    academicYears: AcademicYear[];
    filters: { branch_id: number | null; academic_year_id: number | null };
    kpis: {
        classes_needing_timetable: number;
        completed_classes: number;
        incomplete_classes: number;
        allocated_teachers: number;
        allocated_assignments: number;
        total_requirements: number;
        scheduled_periods: number;
        remaining_periods: number;
        total_required_slots: number;
        teacher_conflicts: number;
        classroom_conflicts: number;
        pending_change_requests: number;
    };
    latestVersion: Version | null;
    publishedVersion: Version | null;
    classesSummary: ClassSummary[];
    recentChanges: ChangeLog[];
};

export default function TimetableOverview({
    branches,
    academicYears,
    filters,
    kpis,
    latestVersion,
    publishedVersion,
    classesSummary,
    recentChanges,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('tt.workspace.title'), href: '/timetable' }]);

    const applyFilter = (key: 'branch_id' | 'academic_year_id', value: string) => {
        router.get('/timetable', { ...filters, [key]: value || undefined }, { preserveState: true, replace: true });
    };

    const pct = (done: number, total: number) => (total > 0 ? Math.min(100, Math.round((done / total) * 100)) : 0);

    return (
        <>
            <Head title={t('tt.workspace.title')} />
            <PageHeader
                title={t('tt.workspace.title')}
                description={t('tt.workspace.subtitle')}
                actions={
                    <div className="flex flex-wrap gap-2">
                        {publishedVersion && (
                            <Button variant="outline" asChild>
                                <Link href={`/timetable/views?version_id=${publishedVersion.id}`}>
                                    <Eye className="size-4" />
                                    {isAr ? 'عرض الجدول المنشور' : 'View Published Timetable'}
                                </Link>
                            </Button>
                        )}
                        <Button asChild>
                            <Link href={latestVersion ? `/timetable/builder?version_id=${latestVersion.id}` : '/timetable/publishing'}>
                                <Calendar className="size-4" />
                                {isAr ? 'متابعة بناء الجدول' : 'Continue Building'}
                            </Link>
                        </Button>
                    </div>
                }
            />

            <TimetableWorkspaceNav active="overview" />

            {/* Branch & Year Filter */}
            <div className="mb-4 flex flex-wrap items-center gap-3">
                <select
                    className="h-9 rounded-md border bg-background px-3 text-sm"
                    value={filters.branch_id ?? ''}
                    onChange={(e) => applyFilter('branch_id', e.target.value)}
                >
                    {branches.map((b) => (
                        <option key={b.id} value={b.id}>
                            {isAr ? b.name_ar : b.name_en}
                        </option>
                    ))}
                </select>
                <select
                    className="h-9 rounded-md border bg-background px-3 text-sm"
                    value={filters.academic_year_id ?? ''}
                    onChange={(e) => applyFilter('academic_year_id', e.target.value)}
                >
                    {academicYears.map((y) => (
                        <option key={y.id} value={y.id}>
                            {isAr ? y.name_ar : y.name_en}
                        </option>
                    ))}
                </select>
                {kpis.pending_change_requests > 0 && (
                    <Link href="/timetable/history">
                        <Badge variant="destructive" className="gap-1">
                            <AlertTriangle className="size-3.5" />
                            {kpis.pending_change_requests}{' '}
                            {isAr ? 'طلبات تعديل معلقة بين الأقسام' : 'Pending Department Change Requests'}
                        </Badge>
                    </Link>
                )}
            </div>

            {/* KPI Summary Cards */}
            <div className="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardContent className="pt-4">
                        <div className="flex items-center justify-between text-xs text-muted-foreground">
                            <span>{isAr ? 'الفصول المكتملة / الإجمالي' : 'Completed Classes'}</span>
                            <Layers className="size-4" />
                        </div>
                        <div className="mt-1 text-2xl font-bold">
                            {kpis.completed_classes} <span className="text-sm font-normal text-muted-foreground">/ {kpis.classes_needing_timetable}</span>
                        </div>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {kpis.incomplete_classes} {isAr ? 'فصول غير مكتملة' : 'incomplete classes'}
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="pt-4">
                        <div className="flex items-center justify-between text-xs text-muted-foreground">
                            <span>{isAr ? 'الحصص المجدولة / المتبقية' : 'Scheduled Periods'}</span>
                            <Clock className="size-4" />
                        </div>
                        <div className="mt-1 text-2xl font-bold">
                            {kpis.scheduled_periods} <span className="text-sm font-normal text-muted-foreground">/ {kpis.total_required_slots}</span>
                        </div>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {kpis.remaining_periods} {isAr ? 'حصة متبقية' : 'remaining empty slots'}
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="pt-4">
                        <div className="flex items-center justify-between text-xs text-muted-foreground">
                            <span>{isAr ? 'المعلمون المسندون' : 'Allocated Teachers'}</span>
                            <Users className="size-4" />
                        </div>
                        <div className="mt-1 text-2xl font-bold">{kpis.allocated_teachers}</div>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {kpis.allocated_assignments} {isAr ? 'إسناد نشط' : 'active assignments'}
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="pt-4">
                        <div className="flex items-center justify-between text-xs text-muted-foreground">
                            <span>{isAr ? 'التعارضات الصارمة' : 'Active Conflicts'}</span>
                            <AlertTriangle className="size-4 text-amber-500" />
                        </div>
                        <div className="mt-1 text-2xl font-bold">
                            {kpis.teacher_conflicts + kpis.classroom_conflicts}
                        </div>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {kpis.teacher_conflicts} {isAr ? 'معلم' : 'teacher'} · {kpis.classroom_conflicts} {isAr ? 'قاعة' : 'room'}
                        </p>
                    </CardContent>
                </Card>
            </div>

            <div className="grid gap-6 lg:grid-cols-3">
                {/* Progress Overview & Version Status */}
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>{isAr ? 'نظرة عامة على التقدم' : 'Progress Overview'}</CardTitle>
                        <CardDescription>
                            {latestVersion
                                ? `${isAr ? 'أحدث إصدار:' : 'Latest Version:'} ${isAr ? latestVersion.name_ar : latestVersion.name_en} (v${latestVersion.version_number})`
                                : isAr
                                  ? 'لم يتم إنشاء إصدار جدول بعد — ابدأ من التوقيتات الأساسية ثم أنشئ مسودة.'
                                  : 'No timetable version yet — configure Basic Timings and create a draft version.'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {latestVersion && (
                            <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border bg-muted/30 p-3">
                                <div className="flex items-center gap-2">
                                    <StatusBadge status={latestVersion.status} />
                                    <span className="text-sm font-medium">
                                        {isAr ? latestVersion.name_ar : latestVersion.name_en}
                                    </span>
                                </div>
                                <div className="flex gap-2">
                                    <Button size="sm" variant="outline" asChild>
                                        <Link href={`/timetable/publishing?version_id=${latestVersion.id}`}>
                                            <CheckCircle2 className="size-3.5" />
                                            {isAr ? 'التحقق والنشر' : 'Validate & Publish'}
                                        </Link>
                                    </Button>
                                    <Button size="sm" asChild>
                                        <Link href={`/timetable/builder?version_id=${latestVersion.id}`}>
                                            {isAr ? 'فتح الباني' : 'Open Builder'}
                                            <ArrowRight className="size-3.5" />
                                        </Link>
                                    </Button>
                                </div>
                            </div>
                        )}

                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-3 py-2 text-start">{isAr ? 'البند' : 'Item'}</th>
                                        <th className="px-3 py-2 text-center">{isAr ? 'المكتمل' : 'Completed'}</th>
                                        <th className="px-3 py-2 text-center">{isAr ? 'الإجمالي' : 'Total'}</th>
                                        <th className="px-3 py-2 text-end">{isAr ? 'النسبة' : 'Progress'}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    <tr>
                                        <td className="px-3 py-2 font-medium">{isAr ? 'الفصول الجاهزة للنشر' : 'Classes Ready for Publishing'}</td>
                                        <td className="px-3 py-2 text-center">{kpis.completed_classes}</td>
                                        <td className="px-3 py-2 text-center">{kpis.classes_needing_timetable}</td>
                                        <td className="px-3 py-2 text-end font-semibold">{pct(kpis.completed_classes, kpis.classes_needing_timetable)}%</td>
                                    </tr>
                                    <tr>
                                        <td className="px-3 py-2 font-medium">{isAr ? 'إسناد المعلمين للمتطلبات' : 'Teacher Allocations'}</td>
                                        <td className="px-3 py-2 text-center">{kpis.allocated_assignments}</td>
                                        <td className="px-3 py-2 text-center">{kpis.total_requirements}</td>
                                        <td className="px-3 py-2 text-end font-semibold">{pct(kpis.allocated_assignments, kpis.total_requirements)}%</td>
                                    </tr>
                                    <tr>
                                        <td className="px-3 py-2 font-medium">{isAr ? 'الحصص المجدولة' : 'Scheduled Periods'}</td>
                                        <td className="px-3 py-2 text-center">{kpis.scheduled_periods}</td>
                                        <td className="px-3 py-2 text-center">{kpis.total_required_slots}</td>
                                        <td className="px-3 py-2 text-end font-semibold">{pct(kpis.scheduled_periods, kpis.total_required_slots)}%</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        {classesSummary.length > 0 && (
                            <div className="grid gap-2 sm:grid-cols-2">
                                {classesSummary.slice(0, 8).map((c) => (
                                    <Link
                                        key={c.school_class_id}
                                        href={`/timetable/builder?version_id=${latestVersion?.id ?? ''}&school_class_id=${c.school_class_id}`}
                                        className="flex items-center justify-between rounded-lg border px-3 py-2 text-sm transition hover:bg-muted/40"
                                    >
                                        <div>
                                            <div className="font-medium">{isAr ? c.class_name_ar : c.class_name_en}</div>
                                            <div className="text-xs text-muted-foreground">{isAr ? c.grade_name_ar : c.grade_name_en}</div>
                                        </div>
                                        <Badge variant={c.is_complete ? 'default' : 'secondary'}>
                                            {c.filled_slots}/{c.required_slots}
                                        </Badge>
                                    </Link>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Recent Activity */}
                <Card>
                    <CardHeader>
                        <CardTitle>{isAr ? 'آخر التعديلات' : 'Recent Changes'}</CardTitle>
                        <CardDescription>{isAr ? 'سجل التدقيق الحي للجداول' : 'Live audit trail'}</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {recentChanges.length === 0 ? (
                            <p className="text-sm text-muted-foreground">{isAr ? 'لا توجد تعديلات مسجلة بعد.' : 'No recorded changes yet.'}</p>
                        ) : (
                            recentChanges.map((log) => (
                                <div key={log.id} className="rounded-lg border p-2.5 text-xs">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="font-semibold">{log.action}</span>
                                        <span className="text-muted-foreground">{new Date(log.created_at).toLocaleDateString()}</span>
                                    </div>
                                    <div className="mt-1 text-muted-foreground">
                                        {log.actor?.name ?? 'System'}
                                        {log.version ? ` · v${log.version.version_number}` : ''}
                                    </div>
                                    {log.reason && <div className="mt-1 italic text-muted-foreground">{log.reason}</div>}
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
