import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    BellRing,
    CheckCircle2,
    Clock,
    Download,
    FileText,
    Search,
    Users,
    XCircle,
} from 'lucide-react';
import { useState } from 'react';
import { AuditAttribution, type AuditActor } from '@/components/shared/audit-attribution';
import { PaginationBar, type LaravelPaginatorLike } from '@/components/shared/pagination-bar';
import { StatCard } from '@/components/shared/stat-card';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type ResponseRow = {
    id: number;
    student_id: number;
    student_number: string;
    student_name_en: string;
    student_name_ar: string;
    avatar_url: string | null;
    grade_en: string;
    grade_ar: string;
    guardian_name_en: string | null;
    guardian_name_ar: string | null;
    decision: 'pending' | 'approved' | 'declined' | 'acknowledged';
    notes: string | null;
    signed_at: string | null;
    verification_code: string | null;
    pdf_url: string | null;
};

type Props = {
    form: {
        id: number;
        title_en: string;
        title_ar: string;
        body_en: string;
        body_ar: string;
        response_mode: string;
        status: string;
        deadline_at: string | null;
        academic_year_en: string | null;
        academic_year_ar: string | null;
        actor: AuditActor;
        updated_at: string | null;
    };
    kpis: {
        total: number;
        signed_count: number;
        declined_count: number;
        pending_count: number;
        completion_rate: number;
    };
    responses: LaravelPaginatorLike & {
        data: ResponseRow[];
    };
    filters: { decision: string; grade_level_id: string; search: string };
    lookups: { grade_levels: Array<{ id: number; name_en: string; name_ar: string }> };
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs';

export default function ConsentFormShowPage({ form, kpis, responses, filters, lookups }: Props) {
    const { locale, formatDateTime } = useLocale();
    const isAr = locale === 'ar';
    const title = isAr ? form.title_ar : form.title_en;

    useBreadcrumbs([
        { title: isAr ? 'الإقرارات الرقمية' : 'Digital Consent Forms', href: '/consent-forms' },
        { title, href: `/consent-forms/${form.id}` },
    ]);

    const [search, setSearch] = useState(filters.search);
    const [decision, setDecision] = useState(filters.decision || 'all');
    const [gradeId, setGradeId] = useState(filters.grade_level_id);
    const [reminding, setReminding] = useState(false);

    const applyFilters = (patch?: Partial<{ search: string; decision: string; grade_level_id: string }>) => {
        router.get(
            `/consent-forms/${form.id}`,
            {
                search: patch?.search ?? search,
                decision: patch?.decision ?? decision,
                grade_level_id: patch?.grade_level_id ?? gradeId,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const sendReminder = () => {
        setReminding(true);
        router.post(`/consent-forms/${form.id}/remind`, {}, { preserveScroll: true, onFinish: () => setReminding(false) });
    };

    const decisionBadge = (d: string) => {
        if (d === 'approved' || d === 'acknowledged') {
            return <Badge className="bg-emerald-600 text-white">{d === 'approved' ? (isAr ? 'موافق' : 'Approved') : (isAr ? 'تم العلم' : 'Acknowledged')}</Badge>;
        }
        if (d === 'declined') {
            return <Badge variant="destructive">{isAr ? 'غير موافق' : 'Declined'}</Badge>;
        }
        return <Badge variant="secondary">{isAr ? 'لم يرد' : 'Pending'}</Badge>;
    };

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={title} />

            <Card className="bg-white">
                <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div className="space-y-1.5">
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-xl font-bold">{title}</h1>
                            <Badge>{form.status}</Badge>
                            {form.deadline_at && <Badge variant="outline" dir="ltr">{isAr ? 'الموعد:' : 'Deadline:'} {form.deadline_at}</Badge>}
                        </div>
                        <p className="text-xs text-muted-foreground">{isAr ? form.body_ar : form.body_en}</p>
                        <AuditAttribution actor={form.actor} timestamp={form.updated_at} />
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Button size="sm" variant="default" disabled={reminding || kpis.pending_count === 0} onClick={sendReminder}>
                            <BellRing className="me-1.5 size-4" />
                            {isAr ? 'إرسال تذكير لمن لم يرد' : 'Remind Pending Parents'}
                        </Button>
                        <Button asChild size="sm" variant="outline">
                            <a href={`/consent-forms/${form.id}/export.xlsx`}>
                                <Download className="me-1.5 size-4" />
                                {isAr ? 'تصدير Excel' : 'Export Excel'}
                            </a>
                        </Button>
                        <Button asChild size="sm" variant="ghost">
                            <Link href="/consent-forms">
                                {isAr ? <ArrowRight className="me-1 size-4" /> : <ArrowLeft className="me-1 size-4" />}
                                {isAr ? 'العودة' : 'Back'}
                            </Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label={isAr ? 'إجمالي المستهدفين' : 'Total Targeted'} value={String(kpis.total)} icon={Users} />
                <StatCard label={isAr ? 'موافق / موقّع' : 'Approved / Signed'} value={String(kpis.signed_count)} icon={CheckCircle2} />
                <StatCard label={isAr ? 'غير موافق' : 'Declined'} value={String(kpis.declined_count)} icon={XCircle} />
                <StatCard label={isAr ? 'بانتظار الرد' : 'Pending Response'} value={`${kpis.pending_count} (${kpis.completion_rate}%)`} icon={Clock} />
            </div>

            <Card className="bg-white">
                <CardContent className="grid grid-cols-1 gap-3 p-4 sm:grid-cols-4">
                    <div className="relative sm:col-span-2">
                        <Search className="pointer-events-none absolute start-3 top-2.5 size-4 text-muted-foreground" />
                        <Input
                            className="ps-9"
                            placeholder={isAr ? 'بحث باسم الطالب أو رقمه...' : 'Search student name or code...'}
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                        />
                    </div>
                    <select className={SELECT_CLASS} value={gradeId} onChange={(e) => { setGradeId(e.target.value); applyFilters({ grade_level_id: e.target.value }); }}>
                        <option value="">{isAr ? 'كل الصفوف' : 'All Grades'}</option>
                        {lookups.grade_levels.map((g) => (
                            <option key={g.id} value={String(g.id)}>{isAr ? g.name_ar : g.name_en}</option>
                        ))}
                    </select>
                    <select className={SELECT_CLASS} value={decision} onChange={(e) => { setDecision(e.target.value); applyFilters({ decision: e.target.value }); }}>
                        <option value="all">{isAr ? 'كل الحالات' : 'All Decisions'}</option>
                        <option value="approved">{isAr ? 'موافق' : 'Approved'}</option>
                        <option value="acknowledged">{isAr ? 'تم العلم' : 'Acknowledged'}</option>
                        <option value="declined">{isAr ? 'غير موافق' : 'Declined'}</option>
                        <option value="pending">{isAr ? 'لم يرد' : 'Pending'}</option>
                    </select>
                </CardContent>
            </Card>

            <Card className="bg-white">
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'الطالب' : 'Student'}</TableHead>
                                    <TableHead>{isAr ? 'الصف' : 'Grade'}</TableHead>
                                    <TableHead>{isAr ? 'القرار' : 'Decision'}</TableHead>
                                    <TableHead>{isAr ? 'الموقّع' : 'Signer'}</TableHead>
                                    <TableHead>{isAr ? 'تاريخ التوقيع' : 'Signed At'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'الإقرار الموقع' : 'Signed PDF'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {responses.data.map((r) => (
                                    <TableRow key={r.id}>
                                        <TableCell>
                                            <div className="flex items-center gap-2.5">
                                                <UserAvatar src={r.avatar_url} name={isAr ? r.student_name_ar : r.student_name_en} size="sm" />
                                                <div>
                                                    <p className="text-sm font-medium">{isAr ? r.student_name_ar : r.student_name_en}</p>
                                                    <p className="font-mono text-xs text-muted-foreground">{r.student_number}</p>
                                                </div>
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-xs">{isAr ? r.grade_ar : r.grade_en}</TableCell>
                                        <TableCell>{decisionBadge(r.decision)}</TableCell>
                                        <TableCell className="text-xs">{(isAr ? r.guardian_name_ar : r.guardian_name_en) ?? '—'}</TableCell>
                                        <TableCell className="text-xs" dir="ltr">{r.signed_at ? formatDateTime(r.signed_at) : '—'}</TableCell>
                                        <TableCell className="text-end">
                                            {r.pdf_url ? (
                                                <Button asChild size="sm" variant="outline">
                                                    <a href={r.pdf_url} target="_blank" rel="noreferrer">
                                                        <FileText className="me-1.5 size-3.5" />
                                                        {isAr ? 'تحميل الإقرار PDF' : 'Download PDF'}
                                                    </a>
                                                </Button>
                                            ) : '—'}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                    <div className="p-4">
                        <PaginationBar paginator={responses} />
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
