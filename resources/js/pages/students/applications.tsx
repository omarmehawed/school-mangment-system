import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    ClipboardList,
    Copy,
    ExternalLink,
    FileSpreadsheet,
    Plus,
    Settings,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useLocale } from '@/lib/i18n';

type Option = { id: number; name_en: string; name_ar: string; code?: string };

type AppRow = {
    id: number;
    application_number: string;
    status: string;
    documents_pending: boolean;
    application_date: string;
    contact_phone: string | null;
    contact_email: string | null;
    application_documents_count: number;
    form_payload?: { student?: { first_name?: string; father_full_name?: string } } | null;
    student?: { id: number; student_number: string | null; first_name?: string | null; last_name?: string | null; father_full_name?: string | null } | null;
    academic_year?: Option | null;
    educational_system?: Option | null;
    requested_grade_level?: Option | null;
    branch?: Option | null;
};

type Props = {
    applications: { data: AppRow[]; links: Array<{ url: string | null; label: string; active: boolean }>; total: number };
    stats: {
        total: number;
        draft: number;
        submitted: number;
        under_review: number;
        waitlisted: number;
        accepted: number;
        accepted_pending_docs: number;
        rejected: number;
    };
    academicYears: Array<Option & { is_current?: boolean }>;
    currentYearCode: string | null;
    publicApplyUrl: string;
    branches: Option[];
    educationalSystems: Option[];
    gradeLevels: Option[];
    statuses: string[];
    filters: {
        academic_year_id: string;
        status: string;
        grade_level_id: string;
        educational_system_id: string;
        branch_id: string;
        documents_pending: string;
        search: string;
    };
};

export default function AdmissionApplicationsPage({
    applications,
    stats,
    academicYears,
    currentYearCode,
    publicApplyUrl,
    educationalSystems,
    gradeLevels,
    statuses,
    filters,
}: Props) {
    const { locale, localized, formatDate, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    const [search, setSearch] = useState(filters.search);
    const [yearId, setYearId] = useState(filters.academic_year_id);
    const [status, setStatus] = useState(filters.status);
    const [gradeId, setGradeId] = useState(filters.grade_level_id);
    const [systemId, setSystemId] = useState(filters.educational_system_id);
    const [docsPending, setDocsPending] = useState(filters.documents_pending);
    const [copied, setCopied] = useState(false);

    useInstantSearch('/students/applications', {
        search,
        academic_year_id: yearId,
        status,
        grade_level_id: gradeId,
        educational_system_id: systemId,
        documents_pending: docsPending,
    });

    useBreadcrumbs([
        { title: isAr ? 'شؤون الطلاب' : 'Student Affairs', href: '/student-affairs/dashboard' },
        { title: isAr ? 'طلبات الالتحاق' : 'Admission Applications', href: '/students/applications' },
    ]);

    const applicantName = (row: AppRow): string => {
        if (row.form_payload?.student?.first_name) {
            return `${row.form_payload.student.first_name} ${row.form_payload.student.father_full_name ?? ''}`.trim();
        }
        if (row.student) {
            return `${row.student.first_name ?? ''} ${row.student.father_full_name ?? row.student.last_name ?? ''}`.trim();
        }
        return '—';
    };

    const copyPublicLink = () => {
        navigator.clipboard.writeText(publicApplyUrl);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 2000);
    };

    return (
        <>
            <Head title={isAr ? 'طلبات الالتحاق' : 'Admission Applications'} />
            <PageHeader
                title={isAr ? 'طلبات الالتحاق' : 'Admission Applications'}
                description={isAr ? 'إدارة طلبات القبول حسب العام الدراسي، مراجعة المستندات، وقبول الطلاب الجدد.' : 'Manage admission applications by academic year, review documents, and accept new students.'}
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" size="sm" onClick={copyPublicLink}>
                            <Copy className="me-1.5 h-4 w-4" />
                            {copied ? (isAr ? 'تم النسخ!' : 'Copied!') : isAr ? 'نسخ رابط التقديم العام' : 'Copy Public Link'}
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <a href={publicApplyUrl} target="_blank" rel="noreferrer">
                                <ExternalLink className="me-1.5 h-4 w-4" />
                                {isAr ? 'الاستمارة العامة' : 'Public Form'}
                            </a>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href="/students/applications/settings">
                                <Settings className="me-1.5 h-4 w-4" />
                                {isAr ? 'إعدادات الاستمارة' : 'Form Settings'}
                            </Link>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href="/students/class-distribution">
                                <Users className="me-1.5 h-4 w-4" />
                                {isAr ? 'توزيع الفصول' : 'Class Distribution'}
                            </Link>
                        </Button>
                        <Button asChild size="sm">
                            <Link href={`/apply/${currentYearCode ?? ''}?internal=1`}>
                                <Plus className="me-1.5 h-4 w-4" />
                                {isAr ? 'إنشاء طلب التحاق' : 'Create Application'}
                            </Link>
                        </Button>
                    </div>
                }
            />

            {/* Mini-Dashboard */}
            <div className="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <StatCard label={isAr ? 'إجمالي الطلبات' : 'Total Applications'} value={formatNumber(stats.total)} icon={ClipboardList} />
                <StatCard label={isAr ? 'مُرسلة / قيد المراجعة' : 'Submitted / Review'} value={formatNumber(stats.submitted + stats.under_review)} icon={FileSpreadsheet} />
                <StatCard label={isAr ? 'مسودات' : 'Drafted'} value={formatNumber(stats.draft)} icon={ClipboardList} />
                <StatCard label={isAr ? 'مقبول' : 'Accepted'} value={formatNumber(stats.accepted)} icon={CheckCircle2} />
                <StatCard label={isAr ? 'مقبول — مستندات ناقصة' : 'Accepted – Docs Pending'} value={formatNumber(stats.accepted_pending_docs)} icon={AlertTriangle} />
            </div>

            {/* Instant Search & Filters */}
            <Card className="mb-5">
                <CardContent className="grid gap-3 p-4 md:grid-cols-6">
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder={isAr ? 'بحث فوري برقم الطلب، الاسم، الهاتف...' : 'Instant search by App #, name, phone...'}
                        className="md:col-span-2"
                    />
                    <select value={yearId} onChange={(e) => setYearId(e.target.value)} className="h-9 rounded-md border bg-background px-2 text-sm">
                        <option value="all">{isAr ? 'كل الأعوام الدراسية' : 'All Academic Years'}</option>
                        {academicYears.map((y) => (
                            <option key={y.id} value={y.id}>{localized(y)}</option>
                        ))}
                    </select>
                    <select value={status} onChange={(e) => setStatus(e.target.value)} className="h-9 rounded-md border bg-background px-2 text-sm">
                        <option value="">{isAr ? 'كل الحالات' : 'All Statuses'}</option>
                        {statuses.map((s) => (
                            <option key={s} value={s}>{s.replace('_', ' ')}</option>
                        ))}
                    </select>
                    <select value={gradeId} onChange={(e) => setGradeId(e.target.value)} className="h-9 rounded-md border bg-background px-2 text-sm">
                        <option value="">{isAr ? 'كل الصفوف' : 'All Grades'}</option>
                        {gradeLevels.map((g) => <option key={g.id} value={g.id}>{localized(g)}</option>)}
                    </select>
                    <select value={docsPending} onChange={(e) => setDocsPending(e.target.value)} className="h-9 rounded-md border bg-background px-2 text-sm">
                        <option value="">{isAr ? 'حالة المستندات (الكل)' : 'Documents (All)'}</option>
                        <option value="yes">{isAr ? 'مستندات ناقصة فقط' : 'Documents Pending Only'}</option>
                    </select>
                    {educationalSystems.length > 1 && (
                        <select value={systemId} onChange={(e) => setSystemId(e.target.value)} className="h-9 rounded-md border bg-background px-2 text-sm">
                            <option value="">{isAr ? 'كل الأنظمة التعليمية' : 'All Systems'}</option>
                            {educationalSystems.map((s) => <option key={s.id} value={s.id}>{localized(s)}</option>)}
                        </select>
                    )}
                </CardContent>
            </Card>

            {/* Table (15 records per page) */}
            <Card>
                <CardContent className="overflow-x-auto p-0">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-xs uppercase text-muted-foreground">
                            <tr>
                                <th className="p-3 text-start">{isAr ? 'رقم الطلب' : 'Application #'}</th>
                                <th className="p-3 text-start">{isAr ? 'اسم المتقدم' : 'Applicant'}</th>
                                <th className="p-3 text-start">{isAr ? 'الصف / النظام' : 'Grade / System'}</th>
                                <th className="p-3 text-start">{isAr ? 'التاريخ' : 'Date'}</th>
                                <th className="p-3 text-start">{isAr ? 'الحالة' : 'Status'}</th>
                                <th className="p-3 text-start">{isAr ? 'الرقم الطلابي' : 'Student ID'}</th>
                                <th className="p-3 text-end">{isAr ? 'إجراءات' : 'Actions'}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {applications.data.length === 0 ? (
                                <tr>
                                    <td colSpan={7} className="p-6 text-center text-muted-foreground">
                                        {isAr ? 'لا توجد طلبات التحاق مطابقة.' : 'No admission applications match your filters.'}
                                    </td>
                                </tr>
                            ) : (
                                applications.data.map((row) => (
                                    <tr key={row.id} className="hover:bg-muted/20">
                                        <td className="p-3"><LtrText className="font-mono text-xs font-semibold">{row.application_number}</LtrText></td>
                                        <td className="p-3">
                                            <div className="font-medium">{applicantName(row)}</div>
                                            <div className="text-xs text-muted-foreground">{row.contact_phone || row.contact_email || '—'}</div>
                                        </td>
                                        <td className="p-3">
                                            <div>{localized(row.requested_grade_level) || '—'}</div>
                                            {row.educational_system && <div className="text-xs text-muted-foreground">{localized(row.educational_system)}</div>}
                                        </td>
                                        <td className="p-3 text-xs">{formatDate(row.application_date)}</td>
                                        <td className="p-3">
                                            <div className="flex flex-wrap items-center gap-1.5">
                                                <StatusBadge status={row.status} />
                                                {row.documents_pending && (
                                                    <Badge variant="outline" className="border-amber-400 text-[10px] text-amber-700 dark:text-amber-400">
                                                        {isAr ? 'مستندات ناقصة' : 'Docs Pending'}
                                                    </Badge>
                                                )}
                                            </div>
                                        </td>
                                        <td className="p-3">
                                            {row.student?.student_number ? (
                                                <LtrText className="font-mono text-xs text-emerald-700 dark:text-emerald-400">{row.student.student_number}</LtrText>
                                            ) : (
                                                <span className="text-xs text-muted-foreground">—</span>
                                            )}
                                        </td>
                                        <td className="p-3 text-end">
                                            <Button asChild size="sm" variant="outline">
                                                <Link href={`/students/applications/${row.id}`}>{isAr ? 'عرض الطلب' : 'View'}</Link>
                                            </Button>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </CardContent>
            </Card>

            {/* Pagination */}
            {applications.links.length > 3 && (
                <div className="mt-4 flex flex-wrap justify-end gap-1.5">
                    {applications.links.map((link, idx) => (
                        <Button
                            key={idx}
                            size="sm"
                            variant={link.active ? 'default' : 'outline'}
                            disabled={!link.url}
                            onClick={() => link.url && router.visit(link.url, { preserveState: true })}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ))}
                </div>
            )}
        </>
    );
}
