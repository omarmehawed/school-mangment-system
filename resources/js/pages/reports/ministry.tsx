import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Download,
    FileSpreadsheet,
    FileText,
    Printer,
} from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    activeReport: 'registry' | 'density' | 'movements' | 'roster_12d';
    readiness: {
        total_scanned: number;
        missing_national_id_count: number;
        missing_dob_count: number;
        missing_gender_count: number;
        missing_guardian_count: number;
        ready_count: number;
        issues: Array<{
            student_id: number;
            student_number: string | null;
            name_en: string;
            name_ar: string;
            grade_en: string;
            grade_ar: string;
            gaps: string[];
            profile_url: string;
        }>;
    };
    reports: {
        registry: Array<Record<string, string | number>>;
        registry_total: number;
        density: {
            rows: Array<{
                grade_level_id: number;
                stage_en: string;
                stage_ar: string;
                grade_en: string;
                grade_ar: string;
                classes_count: number;
                male_count: number;
                female_count: number;
                total_students: number;
                avg_density: number;
            }>;
            grand_total: {
                classes_count: number;
                male_count: number;
                female_count: number;
                total_students: number;
                avg_density: number;
            };
        };
        movements: Array<Record<string, string | number>>;
        roster_12d: Array<Record<string, string | number>>;
    };
    filters: {
        academic_year_id: string;
        branch_id: string;
        stage_id: string;
        grade_level_id: string;
    };
    lookups: {
        academic_years: Array<{ id: number; name_en: string; name_ar: string }>;
        branches: Array<{ id: number; name_en: string; name_ar: string }>;
        stages: Array<{ id: number; name_en: string; name_ar: string }>;
        grade_levels: Array<{ id: number; name_en: string; name_ar: string }>;
    };
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs';

export default function MinistryReportsPage({ activeReport, readiness, reports, filters, lookups }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'تقارير الوزارة والإحصاء' : 'Ministry & Statistical Reports', href: '/reports/ministry' },
    ]);

    const [tab, setTab] = useState(activeReport);
    const [showGaps, setShowGaps] = useState(false);

    const applyFilter = (patch: Partial<typeof filters>) => {
        router.get('/reports/ministry', { ...filters, ...patch, report: tab }, { preserveState: true, replace: true });
    };

    const exportUrl = (format: 'xlsx' | 'csv' | 'pdf') => {
        const qs = new URLSearchParams(
            Object.entries(filters).filter(([, v]) => v !== ''),
        ).toString();
        return `/reports/ministry/export/${tab}/${format}${qs ? `?${qs}` : ''}`;
    };

    const hasGaps = readiness.issues.length > 0;

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={isAr ? 'تقارير الوزارة والإحصاء' : 'Ministry Compliance Reports'} />

            <PageHeader
                title={isAr ? 'تقارير وزارة التربية والتعليم والإحصاء' : 'Ministry of Education Compliance & Statistical Reports'}
                description={
                    isAr
                        ? 'فحص جاهزية بيانات الطلاب وتصدير الكشوف الرسمية (Excel بنص كامل للرقم القومي، CSV، وPDF معتمد للطباعة).'
                        : 'Pre-flight data readiness check and official Ministry exports (RTL Excel with string National IDs, UTF-8 CSV, and official PDF).'
                }
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button asChild size="sm" variant="default">
                            <a href={exportUrl('xlsx')}>
                                <FileSpreadsheet className="me-1.5 size-4" />
                                Excel (.xlsx)
                            </a>
                        </Button>
                        <Button asChild size="sm" variant="outline">
                            <a href={exportUrl('csv')}>
                                <Download className="me-1.5 size-4" />
                                CSV
                            </a>
                        </Button>
                        <Button asChild size="sm" variant="outline">
                            <a href={exportUrl('pdf')} target="_blank" rel="noreferrer">
                                <Printer className="me-1.5 size-4" />
                                PDF
                            </a>
                        </Button>
                    </div>
                }
            />

            {/* Filter Bar */}
            <Card className="bg-white">
                <CardContent className="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
                    <select className={SELECT_CLASS} value={filters.academic_year_id} onChange={(e) => applyFilter({ academic_year_id: e.target.value })}>
                        {lookups.academic_years.map((y) => (
                            <option key={y.id} value={String(y.id)}>{isAr ? y.name_ar : y.name_en}</option>
                        ))}
                    </select>
                    <select className={SELECT_CLASS} value={filters.branch_id} onChange={(e) => applyFilter({ branch_id: e.target.value })}>
                        <option value="">{isAr ? 'كل الفروع' : 'All Branches'}</option>
                        {lookups.branches.map((b) => (
                            <option key={b.id} value={String(b.id)}>{isAr ? b.name_ar : b.name_en}</option>
                        ))}
                    </select>
                    <select className={SELECT_CLASS} value={filters.stage_id} onChange={(e) => applyFilter({ stage_id: e.target.value })}>
                        <option value="">{isAr ? 'كل المراحل الدراسية' : 'All Educational Stages'}</option>
                        {lookups.stages.map((s) => (
                            <option key={s.id} value={String(s.id)}>{isAr ? s.name_ar : s.name_en}</option>
                        ))}
                    </select>
                    <select className={SELECT_CLASS} value={filters.grade_level_id} onChange={(e) => applyFilter({ grade_level_id: e.target.value })}>
                        <option value="">{isAr ? 'كل الصفوف الدراسية' : 'All Grade Levels'}</option>
                        {lookups.grade_levels.map((g) => (
                            <option key={g.id} value={String(g.id)}>{isAr ? g.name_ar : g.name_en}</option>
                        ))}
                    </select>
                </CardContent>
            </Card>

            {/* Pre-Flight Data Readiness Panel */}
            <Card className={hasGaps ? 'border-amber-300 bg-amber-50/70' : 'border-emerald-300 bg-emerald-50/60'}>
                <CardHeader className="flex flex-col gap-2 pb-2 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex items-center gap-2">
                        {hasGaps ? <AlertTriangle className="size-5 text-amber-700" /> : <CheckCircle2 className="size-5 text-emerald-700" />}
                        <CardTitle className="text-base">
                            {isAr ? 'فحص جاهزية البيانات قبل التسليم للإدارة التعليمية' : 'Pre-Flight Ministry Data Readiness Check'}
                        </CardTitle>
                    </div>
                    {hasGaps && (
                        <Button size="sm" variant="outline" onClick={() => setShowGaps(!showGaps)}>
                            {showGaps
                                ? (isAr ? 'إخفاء القائمة' : 'Hide Students')
                                : (isAr ? `عرض الطلاب (${readiness.issues.length})` : `View Gaps (${readiness.issues.length})`)}
                        </Button>
                    )}
                </CardHeader>
                <CardContent className="space-y-3 text-xs">
                    <div className="flex flex-wrap gap-2">
                        <Badge variant="outline" className="bg-white">
                            {isAr ? `إجمالي المفحوصين: ${readiness.total_scanned}` : `Scanned: ${readiness.total_scanned}`}
                        </Badge>
                        <Badge variant="outline" className="bg-white text-emerald-700">
                            {isAr ? `مكتمل البيانات: ${readiness.ready_count}` : `Ready: ${readiness.ready_count}`}
                        </Badge>
                        {readiness.missing_national_id_count > 0 && (
                            <Badge variant="destructive">
                                {isAr ? `${readiness.missing_national_id_count} طلاب ينقصهم الرقم القومي (14 رقم)` : `${readiness.missing_national_id_count} missing 14-digit National ID`}
                            </Badge>
                        )}
                        {readiness.missing_dob_count > 0 && (
                            <Badge variant="destructive">
                                {isAr ? `${readiness.missing_dob_count} ينقصهم تاريخ الميلاد` : `${readiness.missing_dob_count} missing DOB`}
                            </Badge>
                        )}
                        {readiness.missing_gender_count > 0 && (
                            <Badge variant="destructive">
                                {isAr ? `${readiness.missing_gender_count} ينقصهم النوع` : `${readiness.missing_gender_count} missing Gender`}
                            </Badge>
                        )}
                        {readiness.missing_guardian_count > 0 && (
                            <Badge variant="destructive">
                                {isAr ? `${readiness.missing_guardian_count} ينقصهم بيانات ولي الأمر` : `${readiness.missing_guardian_count} missing Guardian`}
                            </Badge>
                        )}
                    </div>

                    {showGaps && readiness.issues.length > 0 && (
                        <div className="max-h-56 space-y-1.5 overflow-y-auto rounded-lg border bg-white p-3">
                            {readiness.issues.map((iss) => (
                                <div key={iss.student_id} className="flex items-center justify-between border-b pb-1.5 last:border-0">
                                    <div>
                                        <span className="font-semibold">{isAr ? iss.name_ar : iss.name_en}</span>
                                        <span className="ms-2 font-mono text-muted-foreground">{iss.student_number}</span>
                                        <span className="ms-2 text-rose-600">({iss.gaps.join(', ')})</span>
                                    </div>
                                    <Button asChild size="sm" variant="link" className="h-auto p-0 text-xs">
                                        <Link href={iss.profile_url}>{isAr ? 'استكمال البيانات' : 'Fix Profile'}</Link>
                                    </Button>
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* 4 Report Tabs */}
            <div className="flex flex-wrap gap-2">
                {([
                    ['registry', isAr ? '1. سجل قيد الطلاب الشامل' : '1. Student Registry'],
                    ['density', isAr ? '2. الإحصاء العددي والكثافات' : '2. Enrollment & Density'],
                    ['movements', isAr ? '3. كشف حركة الطلاب' : '3. Student Movements'],
                    ['roster_12d', isAr ? '4. كشف 12 د (أرقام الجلوس)' : '4. 12-D Exam Roster'],
                ] as const).map(([key, label]) => (
                    <Button key={key} size="sm" variant={tab === key ? 'default' : 'outline'} onClick={() => setTab(key)}>
                        <FileText className="me-1.5 size-4" />
                        {label}
                    </Button>
                ))}
            </div>

            {/* Active Report Preview */}
            <Card className="bg-white">
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        {tab === 'registry' && (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>#</TableHead>
                                        <TableHead>{isAr ? 'الاسم' : 'Name'}</TableHead>
                                        <TableHead>{isAr ? 'الرقم القومي' : 'National ID'}</TableHead>
                                        <TableHead>{isAr ? 'النوع' : 'Gender'}</TableHead>
                                        <TableHead>{isAr ? 'تاريخ الميلاد' : 'DOB'}</TableHead>
                                        <TableHead>{isAr ? 'السن في 1 أكتوبر' : 'Age on Oct 1'}</TableHead>
                                        <TableHead>{isAr ? 'الصف / الفصل' : 'Grade / Class'}</TableHead>
                                        <TableHead>{isAr ? 'ولي الأمر' : 'Guardian'}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {reports.registry.map((r) => (
                                        <TableRow key={String(r.student_id)}>
                                            <TableCell>{r.serial}</TableCell>
                                            <TableCell className="font-medium">{isAr ? r.name_ar : r.name_en}</TableCell>
                                            <TableCell className="font-mono text-xs" dir="ltr">{r.national_id || '—'}</TableCell>
                                            <TableCell className="text-xs">{isAr ? r.gender_ar : r.gender}</TableCell>
                                            <TableCell className="text-xs" dir="ltr">{r.date_of_birth || '—'}</TableCell>
                                            <TableCell className="text-xs">{isAr ? r.age_oct1_ar : r.age_oct1_en}</TableCell>
                                            <TableCell className="text-xs">{isAr ? r.grade_ar : r.grade_en} / {r.class_name}</TableCell>
                                            <TableCell className="text-xs">{isAr ? r.guardian_name_ar : r.guardian_name_en}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}

                        {tab === 'density' && (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{isAr ? 'المرحلة' : 'Stage'}</TableHead>
                                        <TableHead>{isAr ? 'الصف الدراسي' : 'Grade Level'}</TableHead>
                                        <TableHead>{isAr ? 'عدد الفصول' : 'Classes'}</TableHead>
                                        <TableHead>{isAr ? 'بنين' : 'Male'}</TableHead>
                                        <TableHead>{isAr ? 'بنات' : 'Female'}</TableHead>
                                        <TableHead>{isAr ? 'الإجمالي' : 'Total'}</TableHead>
                                        <TableHead>{isAr ? 'متوسط الكثافة' : 'Avg Density'}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {reports.density.rows.map((r) => (
                                        <TableRow key={r.grade_level_id}>
                                            <TableCell className="text-xs">{isAr ? r.stage_ar : r.stage_en}</TableCell>
                                            <TableCell className="font-medium">{isAr ? r.grade_ar : r.grade_en}</TableCell>
                                            <TableCell dir="ltr">{r.classes_count}</TableCell>
                                            <TableCell dir="ltr">{r.male_count}</TableCell>
                                            <TableCell dir="ltr">{r.female_count}</TableCell>
                                            <TableCell className="font-bold" dir="ltr">{r.total_students}</TableCell>
                                            <TableCell dir="ltr">{r.avg_density}</TableCell>
                                        </TableRow>
                                    ))}
                                    <TableRow className="bg-slate-50 font-bold">
                                        <TableCell colSpan={2}>{isAr ? 'الإجمالي العام للمدرسة' : 'School Grand Total'}</TableCell>
                                        <TableCell dir="ltr">{reports.density.grand_total.classes_count}</TableCell>
                                        <TableCell dir="ltr">{reports.density.grand_total.male_count}</TableCell>
                                        <TableCell dir="ltr">{reports.density.grand_total.female_count}</TableCell>
                                        <TableCell dir="ltr">{reports.density.grand_total.total_students}</TableCell>
                                        <TableCell dir="ltr">{reports.density.grand_total.avg_density}</TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        )}

                        {tab === 'movements' && (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{isAr ? 'كود الطالب' : 'Student Code'}</TableHead>
                                        <TableHead>{isAr ? 'الطالب' : 'Student'}</TableHead>
                                        <TableHead>{isAr ? 'الصف' : 'Grade'}</TableHead>
                                        <TableHead>{isAr ? 'نوع الحركة' : 'Movement'}</TableHead>
                                        <TableHead>{isAr ? 'التاريخ' : 'Date'}</TableHead>
                                        <TableHead>{isAr ? 'السبب' : 'Reason'}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {reports.movements.length === 0 ? (
                                        <TableRow><TableCell colSpan={6} className="py-8 text-center text-sm text-muted-foreground">{isAr ? 'لا توجد حركات مسجلة.' : 'No student movements recorded.'}</TableCell></TableRow>
                                    ) : (
                                        reports.movements.map((r, i) => (
                                            <TableRow key={i}>
                                                <TableCell className="font-mono text-xs">{r.student_number}</TableCell>
                                                <TableCell className="font-medium">{isAr ? r.name_ar : r.name_en}</TableCell>
                                                <TableCell className="text-xs">{isAr ? r.grade_ar : r.grade_en}</TableCell>
                                                <TableCell><Badge variant="outline">{r.movement_type}</Badge></TableCell>
                                                <TableCell className="text-xs" dir="ltr">{r.effective_date}</TableCell>
                                                <TableCell className="text-xs">{r.reason}</TableCell>
                                            </TableRow>
                                        ))
                                    )}
                                </TableBody>
                            </Table>
                        )}

                        {tab === 'roster_12d' && (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>#</TableHead>
                                        <TableHead>{isAr ? 'الطالب' : 'Student'}</TableHead>
                                        <TableHead>{isAr ? 'الرقم القومي' : 'National ID'}</TableHead>
                                        <TableHead>{isAr ? 'الصف' : 'Grade'}</TableHead>
                                        <TableHead>{isAr ? 'رقم الجلوس' : 'Seat Number'}</TableHead>
                                        <TableHead>{isAr ? 'اللجنة' : 'Committee'}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {reports.roster_12d.length === 0 ? (
                                        <TableRow><TableCell colSpan={6} className="py-8 text-center text-sm text-muted-foreground">{isAr ? 'لا توجد أرقام جلوس أو لجان مسجلة للامتحانات حالياً.' : 'No exam seating allocations found yet.'}</TableCell></TableRow>
                                    ) : (
                                        reports.roster_12d.map((r) => (
                                            <TableRow key={String(r.serial)}>
                                                <TableCell>{r.serial}</TableCell>
                                                <TableCell className="font-medium">{isAr ? r.name_ar : r.name_en}</TableCell>
                                                <TableCell className="font-mono text-xs" dir="ltr">{r.national_id || '—'}</TableCell>
                                                <TableCell className="text-xs">{isAr ? r.grade_ar : r.grade_en}</TableCell>
                                                <TableCell className="font-mono font-bold" dir="ltr">{r.seat_number}</TableCell>
                                                <TableCell className="text-xs">{r.committee}</TableCell>
                                            </TableRow>
                                        ))
                                    )}
                                </TableBody>
                            </Table>
                        )}
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
