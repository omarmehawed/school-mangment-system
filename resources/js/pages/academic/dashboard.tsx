import { Head, Link, router } from '@inertiajs/react';
import {
    BookOpen,
    Building2,
    Calendar,
    DoorOpen,
    FolderTree,
    GitBranch,
    GraduationCap,
    Layers,
    ListChecks,
    RotateCcw,
    Sliders,
    Users,
} from 'lucide-react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Cell,
    Legend,
    Pie,
    PieChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Option = { id: number; code?: string; name_en: string; name_ar: string };

type Props = {
    stats: {
        total_stages: number;
        total_grades: number;
        total_departments: number;
        active_department_teachers: number;
        total_subjects: number;
        active_offerings: number;
        total_classes: number;
        total_classrooms: number;
        active_classrooms: number;
        academic_years_count: number;
        branch_availabilities_count: number;
    };
    charts: {
        classesByGrade: Array<{ name_en: string; name_ar: string; count: number }>;
        subjectsByDepartment: Array<{ name_en: string; name_ar: string; count: number }>;
        subjectsByType: Array<{ type: string; count: number }>;
        capacityUtilization: { occupied: number; available: number; total: number };
        branchStructure: Array<{ name_en: string; name_ar: string; classes: number; offerings: number }>;
    };
    academicYears: Array<Option & { is_current?: boolean; status?: string }>;
    branches: Option[];
    stages: Option[];
    grades: Option[];
    filters: { academic_year_id: string; branch_id: string; stage_id: string; grade_level_id: string };
};

const PIE_COLORS = ['#1d4ed8', '#059669', '#7c3aed', '#d97706', '#0891b2', '#db2777'];

export default function AcademicDashboard({ stats, charts, academicYears, branches, stages, grades, filters }: Props) {
    const { locale, t, localized, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('navigation.academic_structure'), href: '/academic' }]);

    const applyFilter = (patch: Partial<Props['filters']>) => {
        const next = { ...filters, ...patch };
        router.get('/academic', next, { preserveState: true, preserveScroll: true, replace: true });
    };

    const classesByGradeData = charts.classesByGrade.map((r) => ({ name: isAr ? r.name_ar : r.name_en, count: r.count }));
    const subjectsByDeptData = charts.subjectsByDepartment.map((r) => ({ name: isAr ? r.name_ar : r.name_en, count: r.count }));
    const subjectsByTypeData = charts.subjectsByType.map((r) => ({ name: r.type.replace('_', ' '), value: r.count }));
    const capacityData = [
        { name: isAr ? 'المقاعد المشغولة' : 'Occupied Seats', value: charts.capacityUtilization.occupied },
        { name: isAr ? 'المقاعد المتاحة' : 'Available Seats', value: charts.capacityUtilization.available },
    ];
    const branchData = charts.branchStructure.map((b) => ({
        name: isAr ? b.name_ar : b.name_en,
        classes: b.classes,
        offerings: b.offerings,
    }));

    const quickAccess = [
        { href: '/school-setup/academic-years', icon: Calendar, label: isAr ? 'السنوات الدراسية' : 'Academic Years', count: stats.academic_years_count },
        { href: '/academic/stages', icon: FolderTree, label: isAr ? 'المراحل التعليمية' : 'Educational Stages', count: stats.total_stages },
        { href: '/academic/grade-levels', icon: GraduationCap, label: isAr ? 'الصفوف الدراسية' : 'Grade Levels', count: stats.total_grades },
        { href: '/academic/branch-structure', icon: GitBranch, label: isAr ? 'إتاحة الفروع الأكاديمية' : 'Branch Academic Availability', count: stats.branch_availabilities_count },
    ];

    return (
        <>
            <Head title={t('navigation.academic_structure')} />
            <PageHeader
                title={isAr ? 'الهيكل الأكاديمي' : 'Academic Structure'}
                description={isAr ? 'المركز الموحّد لإدارة السنوات والمراحل والصفوف والأقسام والمواد والفصول والقاعات.' : 'Central academic hub for years, stages, grades, departments, subjects, classes, and classrooms.'}
                actions={
                    <Button size="sm" variant="outline" onClick={() => router.get('/academic')}>
                        <RotateCcw className="me-1.5 h-4 w-4" />
                        {isAr ? 'إعادة ضبط الفلاتر' : 'Reset Filters'}
                    </Button>
                }
            />

            {/* Quick Access Navigation (4 approved shortcuts) */}
            <div className="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {quickAccess.map((item) => {
                    const Icon = item.icon;
                    return (
                        <Link
                            key={item.href}
                            href={item.href}
                            className="flex items-center justify-between rounded-xl border bg-card p-4 transition hover:border-primary/50 hover:bg-muted/30"
                        >
                            <div className="flex items-center gap-3">
                                <div className="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                    <Icon className="h-4 w-4" />
                                </div>
                                <span className="text-sm font-semibold">{item.label}</span>
                            </div>
                            <Badge variant="secondary">{formatNumber(item.count)}</Badge>
                        </Link>
                    );
                })}
            </div>

            {/* Dashboard Filters */}
            <Card className="mb-5">
                <CardContent className="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
                    <select
                        value={filters.academic_year_id}
                        onChange={(e) => applyFilter({ academic_year_id: e.target.value })}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {academicYears.map((y) => (
                            <option key={y.id} value={y.id}>
                                {localized(y)} {y.is_current ? (isAr ? '(الحالي)' : '(Current)') : ''}
                            </option>
                        ))}
                    </select>

                    {branches.length > 1 && (
                        <select
                            value={filters.branch_id}
                            onChange={(e) => applyFilter({ branch_id: e.target.value })}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">{isAr ? 'كل الفروع' : 'All Branches'}</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>{localized(b)}</option>
                            ))}
                        </select>
                    )}

                    <select
                        value={filters.stage_id}
                        onChange={(e) => applyFilter({ stage_id: e.target.value, grade_level_id: '' })}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">{isAr ? 'كل المراحل التعليمية' : 'All Educational Stages'}</option>
                        {stages.map((s) => <option key={s.id} value={s.id}>{localized(s)}</option>)}
                    </select>

                    <select
                        value={filters.grade_level_id}
                        onChange={(e) => applyFilter({ grade_level_id: e.target.value })}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">{isAr ? 'كل الصفوف الدراسية' : 'All Grade Levels'}</option>
                        {grades.map((g) => <option key={g.id} value={g.id}>{localized(g)}</option>)}
                    </select>
                </CardContent>
            </Card>

            {/* 9 Real DB-Backed Summary Cards */}
            <div className="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <StatCard label={isAr ? 'المراحل التعليمية' : 'Educational Stages'} value={formatNumber(stats.total_stages)} icon={FolderTree} />
                <StatCard label={isAr ? 'الصفوف الدراسية' : 'Grade Levels'} value={formatNumber(stats.total_grades)} icon={GraduationCap} />
                <StatCard label={isAr ? 'الأقسام الأكاديمية' : 'Academic Departments'} value={formatNumber(stats.total_departments)} icon={Sliders} />
                <StatCard label={isAr ? 'المعلمون النشطون بالأقسام' : 'Active Department Teachers'} value={formatNumber(stats.active_department_teachers)} icon={Users} />
                <StatCard label={isAr ? 'المواد الدراسية' : 'Total Subjects'} value={formatNumber(stats.total_subjects)} icon={BookOpen} />
                <StatCard label={isAr ? 'إتاحات المواد النشطة' : 'Active Subject Offerings'} value={formatNumber(stats.active_offerings)} icon={ListChecks} />
                <StatCard label={isAr ? 'الفصول الدراسية' : 'Academic Classes'} value={formatNumber(stats.total_classes)} icon={Layers} />
                <StatCard label={isAr ? 'إجمالي القاعات' : 'Total Classrooms'} value={formatNumber(stats.total_classrooms)} icon={Building2} />
                <StatCard label={isAr ? 'القاعات النشطة' : 'Active Classrooms'} value={formatNumber(stats.active_classrooms)} icon={DoorOpen} />
            </div>

            {/* 5 Real Data-Driven Recharts Visualizations */}
            <div className="grid gap-5 lg:grid-cols-2">
                {/* A. Academic Classes by Grade Level */}
                <Card>
                    <CardHeader><CardTitle className="text-base">{isAr ? 'الفصول الدراسية حسب الصف' : 'Academic Classes by Grade Level'}</CardTitle></CardHeader>
                    <CardContent className="h-64">
                        {classesByGradeData.length === 0 ? (
                            <p className="py-12 text-center text-sm text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={classesByGradeData}>
                                    <CartesianGrid strokeDasharray="3 3" opacity={0.25} />
                                    <XAxis dataKey="name" tick={{ fontSize: 11 }} />
                                    <YAxis allowDecimals={false} tick={{ fontSize: 11 }} />
                                    <Tooltip />
                                    <Bar dataKey="count" name={isAr ? 'الفصول' : 'Classes'} fill="#1d4ed8" radius={[6, 6, 0, 0]} />
                                </BarChart>
                            </ResponsiveContainer>
                        )}
                    </CardContent>
                </Card>

                {/* B. Subjects by Academic Department */}
                <Card>
                    <CardHeader><CardTitle className="text-base">{isAr ? 'المواد حسب القسم الأكاديمي' : 'Subjects by Academic Department'}</CardTitle></CardHeader>
                    <CardContent className="h-64">
                        {subjectsByDeptData.length === 0 ? (
                            <p className="py-12 text-center text-sm text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={subjectsByDeptData}>
                                    <CartesianGrid strokeDasharray="3 3" opacity={0.25} />
                                    <XAxis dataKey="name" tick={{ fontSize: 11 }} />
                                    <YAxis allowDecimals={false} tick={{ fontSize: 11 }} />
                                    <Tooltip />
                                    <Bar dataKey="count" name={isAr ? 'المواد' : 'Subjects'} fill="#059669" radius={[6, 6, 0, 0]} />
                                </BarChart>
                            </ResponsiveContainer>
                        )}
                    </CardContent>
                </Card>

                {/* C. Subjects by Subject Type */}
                <Card>
                    <CardHeader><CardTitle className="text-base">{isAr ? 'توزيع المواد حسب النوع' : 'Subjects by Subject Type'}</CardTitle></CardHeader>
                    <CardContent className="h-64">
                        {subjectsByTypeData.length === 0 ? (
                            <p className="py-12 text-center text-sm text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            <ResponsiveContainer width="100%" height="100%">
                                <PieChart>
                                    <Pie data={subjectsByTypeData} dataKey="value" nameKey="name" innerRadius={50} outerRadius={85} paddingAngle={3}>
                                        {subjectsByTypeData.map((_, i) => <Cell key={i} fill={PIE_COLORS[i % PIE_COLORS.length]} />)}
                                    </Pie>
                                    <Tooltip />
                                    <Legend />
                                </PieChart>
                            </ResponsiveContainer>
                        )}
                    </CardContent>
                </Card>

                {/* D. Classroom / Seat Capacity Utilization */}
                <Card>
                    <CardHeader><CardTitle className="text-base">{isAr ? 'استغلال سعة الفصول (المقاعد)' : 'Class Capacity Utilization'}</CardTitle></CardHeader>
                    <CardContent className="h-64">
                        {charts.capacityUtilization.total === 0 ? (
                            <p className="py-12 text-center text-sm text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            <ResponsiveContainer width="100%" height="100%">
                                <PieChart>
                                    <Pie data={capacityData} dataKey="value" nameKey="name" innerRadius={50} outerRadius={85} paddingAngle={3}>
                                        <Cell fill="#1d4ed8" />
                                        <Cell fill="#94a3b8" />
                                    </Pie>
                                    <Tooltip />
                                    <Legend />
                                </PieChart>
                            </ResponsiveContainer>
                        )}
                    </CardContent>
                </Card>

                {/* E. Branch Academic Structure */}
                <Card className="lg:col-span-2">
                    <CardHeader><CardTitle className="text-base">{isAr ? 'الهيكل الأكاديمي حسب الفرع' : 'Branch Academic Structure (Classes & Subject Offerings)'}</CardTitle></CardHeader>
                    <CardContent className="h-64">
                        {branchData.length === 0 ? (
                            <p className="py-12 text-center text-sm text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={branchData}>
                                    <CartesianGrid strokeDasharray="3 3" opacity={0.25} />
                                    <XAxis dataKey="name" tick={{ fontSize: 12 }} />
                                    <YAxis allowDecimals={false} tick={{ fontSize: 12 }} />
                                    <Tooltip />
                                    <Legend />
                                    <Bar dataKey="classes" name={isAr ? 'الفصول الدراسية' : 'Classes'} fill="#1d4ed8" radius={[6, 6, 0, 0]} />
                                    <Bar dataKey="offerings" name={isAr ? 'إتاحات المواد' : 'Subject Offerings'} fill="#7c3aed" radius={[6, 6, 0, 0]} />
                                </BarChart>
                            </ResponsiveContainer>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
