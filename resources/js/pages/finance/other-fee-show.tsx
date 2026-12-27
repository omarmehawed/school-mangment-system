import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    CheckCircle2,
    Clock,
    ExternalLink,
    FileText,
    Pencil,
    Percent,
    Search,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { AuditAttribution, type AuditActor } from '@/components/shared/audit-attribution';
import { PaginationBar, type LaravelPaginatorLike } from '@/components/shared/pagination-bar';
import { StatCard } from '@/components/shared/stat-card';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type StudentRow = {
    student_id: number;
    student_number: string;
    name_en: string;
    name_ar: string;
    avatar_url: string | null;
    grade_level_id: number | null;
    grade_en: string;
    grade_ar: string;
    payment_status: 'paid' | 'unpaid';
    amount_paid: string;
    paid_at: string | null;
    payment_channel: string | null;
    gateway_code: string | null;
    receipt_url: string | null;
    profile_url: string;
};

type Props = {
    currencyCode: string;
    otherFee: {
        id: number;
        academic_year_id: number;
        academic_year_en: string;
        academic_year_ar: string;
        name_en: string;
        name_ar: string;
        amount: string;
        currency_code: string;
        obligation_type: 'mandatory' | 'optional';
        expires_at: string | null;
        is_expired: boolean;
        target_scope: 'all_grades' | 'specific_grades' | 'specific_students';
        target_ids: number[];
        target_grade_names_en: string[];
        target_grade_names_ar: string[];
        payment_gateway_id: number | null;
        gateway_name_en: string | null;
        gateway_name_ar: string | null;
        allowed_online_methods: 'card_only' | 'wallet_only' | 'both';
        notes: string | null;
        actor: AuditActor;
        updated_at: string | null;
    };
    kpis: {
        total_targeted: number;
        paid_count: number;
        collected_amount: string;
        unpaid_count: number;
        remaining_amount: string;
        collection_rate: number;
    };
    students: LaravelPaginatorLike & {
        data: StudentRow[];
    };
    onlineGateways: Array<{ id: number; code: string; name: string }>;
    filters: { search: string; grade_level_id: string; status: string };
    lookups: {
        grade_levels: Array<{ id: number; name_en: string; name_ar: string }>;
        academic_years: Array<{ id: number; name_en: string; name_ar: string }>;
    };
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export default function FinanceOtherFeeShowPage({
    currencyCode,
    otherFee,
    kpis,
    students,
    onlineGateways,
    filters,
    lookups,
}: Props) {
    const { locale, formatDateTime } = useLocale();
    const isAr = locale === 'ar';

    const feeTitle = isAr ? otherFee.name_ar : otherFee.name_en;

    useBreadcrumbs([
        { title: isAr ? 'الشؤون المالية' : 'Finance', href: '/finance' },
        { title: isAr ? 'المصروفات الأخرى' : 'Other Fees', href: '/finance/other-fees' },
        { title: feeTitle, href: `/finance/other-fees/${otherFee.id}` },
    ]);

    const [search, setSearch] = useState(filters.search);
    const [gradeId, setGradeId] = useState(filters.grade_level_id);
    const [status, setStatus] = useState(filters.status || 'all');
    const [editOpen, setEditOpen] = useState(false);

    const editForm = useForm({
        academic_year_id: String(otherFee.academic_year_id),
        name_en: otherFee.name_en,
        name_ar: otherFee.name_ar,
        amount: otherFee.amount,
        obligation_type: otherFee.obligation_type,
        expires_at: otherFee.expires_at ?? '',
        payment_gateway_id: otherFee.payment_gateway_id ? String(otherFee.payment_gateway_id) : '',
        allowed_online_methods: otherFee.allowed_online_methods,
    });

    const applyFilters = (next?: Partial<{ search: string; grade_level_id: string; status: string }>) => {
        router.get(
            `/finance/other-fees/${otherFee.id}`,
            {
                search: next?.search ?? search,
                grade_level_id: next?.grade_level_id ?? gradeId,
                status: next?.status ?? status,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const targetSummary =
        otherFee.target_scope === 'all_grades'
            ? (isAr ? 'جميع الصفوف' : 'All Grades')
            : otherFee.target_scope === 'specific_students'
              ? (isAr ? `${otherFee.target_ids.length} طالب محدد` : `${otherFee.target_ids.length} Selected Students`)
              : ((isAr ? otherFee.target_grade_names_ar : otherFee.target_grade_names_en).join('، ') || (isAr ? 'صفوف محددة' : 'Specific Grades'));

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={`${feeTitle} — ${isAr ? 'تفاصيل المصروف' : 'Other Fee Details'}`} />

            {/* Header Card */}
            <Card className="border-primary/20 bg-white">
                <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div className="space-y-1.5">
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-xl font-bold">{feeTitle}</h1>
                            <Badge variant="outline">{isAr ? otherFee.academic_year_ar : otherFee.academic_year_en}</Badge>
                            <Badge variant={otherFee.obligation_type === 'mandatory' ? 'default' : 'secondary'}>
                                {otherFee.obligation_type === 'mandatory'
                                    ? (isAr ? 'إجباري' : 'Mandatory')
                                    : (isAr ? 'اختياري' : 'Optional')}
                            </Badge>
                            {otherFee.expires_at && (
                                <Badge variant={otherFee.is_expired ? 'destructive' : 'outline'} dir="ltr">
                                    {isAr ? 'ينتهي:' : 'Expires:'} {otherFee.expires_at}
                                </Badge>
                            )}
                        </div>
                        <p className="text-xs text-muted-foreground">
                            {isAr ? 'النطاق:' : 'Scope:'} <strong>{targetSummary}</strong>
                            {' · '}
                            {isAr ? 'المبلغ:' : 'Amount:'} <strong dir="ltr">{otherFee.amount} {currencyCode}</strong>
                            {' · '}
                            {isAr ? 'البوابة:' : 'Gateway:'} <strong>{otherFee.gateway_name_en || (isAr ? 'الافتراضية' : 'Default')}</strong>
                        </p>
                        <AuditAttribution actor={otherFee.actor} timestamp={otherFee.updated_at} />
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Button size="sm" variant="outline" onClick={() => setEditOpen(true)}>
                            <Pencil className="me-1.5 size-4" />
                            {isAr ? 'تعديل' : 'Edit'}
                        </Button>
                        <Button asChild size="sm" variant="ghost">
                            <Link href="/finance/other-fees">
                                {isAr ? <ArrowRight className="me-1 size-4" /> : <ArrowLeft className="me-1 size-4" />}
                                {isAr ? 'العودة للمصروفات الأخرى' : 'Back to Other Fees'}
                            </Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>

            {/* 4 Mini-Dashboard KPI Cards */}
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    label={isAr ? 'إجمالي الطلاب المستهدفين' : 'Total Targeted Students'}
                    value={String(kpis.total_targeted)}
                    icon={Users}
                />
                <StatCard
                    label={isAr ? 'الطلاب المسددون والمحصّل' : 'Paid Students & Collected'}
                    value={`${kpis.paid_count} · ${kpis.collected_amount} ${currencyCode}`}
                    icon={CheckCircle2}
                />
                <StatCard
                    label={isAr ? 'غير المسددين والمتبقي' : 'Unpaid & Remaining'}
                    value={`${kpis.unpaid_count} · ${kpis.remaining_amount} ${currencyCode}`}
                    icon={Clock}
                />
                <StatCard
                    label={isAr ? 'نسبة التحصيل' : 'Collection Rate'}
                    value={`${kpis.collection_rate}%`}
                    icon={Percent}
                />
            </div>

            {/* Filters */}
            <Card className="bg-white">
                <CardContent className="grid grid-cols-1 gap-3 p-4 sm:grid-cols-4">
                    <div className="relative sm:col-span-2">
                        <Search className="pointer-events-none absolute start-3 top-2.5 size-4 text-muted-foreground" />
                        <Input
                            className="ps-9"
                            placeholder={isAr ? 'بحث بالاسم أو كود الطالب (STU-...)...' : 'Search by name or student number...'}
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                        />
                    </div>
                    <select
                        className={SELECT_CLASS}
                        value={gradeId}
                        onChange={(e) => {
                            setGradeId(e.target.value);
                            applyFilters({ grade_level_id: e.target.value });
                        }}
                    >
                        <option value="">{isAr ? 'كل الصفوف' : 'All Grades'}</option>
                        {lookups.grade_levels.map((g) => (
                            <option key={g.id} value={String(g.id)}>{isAr ? g.name_ar : g.name_en}</option>
                        ))}
                    </select>
                    <select
                        className={SELECT_CLASS}
                        value={status}
                        onChange={(e) => {
                            setStatus(e.target.value);
                            applyFilters({ status: e.target.value });
                        }}
                    >
                        <option value="all">{isAr ? 'كل الحالات' : 'All Statuses'}</option>
                        <option value="paid">{isAr ? 'دفع' : 'Paid'}</option>
                        <option value="unpaid">{isAr ? 'لم يدفع' : 'Unpaid'}</option>
                    </select>
                </CardContent>
            </Card>

            {/* Student Table */}
            <Card className="bg-white">
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'الطالب' : 'Student'}</TableHead>
                                    <TableHead>{isAr ? 'الصف' : 'Grade'}</TableHead>
                                    <TableHead>{isAr ? 'حالة السداد' : 'Status'}</TableHead>
                                    <TableHead>{isAr ? 'المبلغ المدفوع' : 'Amount Paid'}</TableHead>
                                    <TableHead>{isAr ? 'التاريخ والساعة' : 'Date & Time'}</TableHead>
                                    <TableHead>{isAr ? 'قناة الدفع' : 'Channel / Gateway'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'إجراءات' : 'Actions'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {students.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={7} className="py-10 text-center text-sm text-muted-foreground">
                                            {isAr ? 'لا يوجد طلاب مطابقون للبحث.' : 'No matching students.'}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    students.data.map((row) => (
                                        <TableRow key={row.student_id}>
                                            <TableCell>
                                                <div className="flex items-center gap-2.5">
                                                    <UserAvatar src={row.avatar_url} name={isAr ? row.name_ar : row.name_en} size="sm" />
                                                    <div>
                                                        <p className="text-sm font-medium">{isAr ? row.name_ar : row.name_en}</p>
                                                        <p className="font-mono text-xs text-muted-foreground">{row.student_number}</p>
                                                    </div>
                                                </div>
                                            </TableCell>
                                            <TableCell className="text-xs">{isAr ? row.grade_ar : row.grade_en}</TableCell>
                                            <TableCell>
                                                <Badge variant={row.payment_status === 'paid' ? 'default' : 'secondary'}>
                                                    {row.payment_status === 'paid'
                                                        ? (isAr ? 'دفع' : 'Paid')
                                                        : (isAr ? 'لم يدفع' : 'Unpaid')}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="font-semibold" dir="ltr">
                                                {row.amount_paid} {currencyCode}
                                            </TableCell>
                                            <TableCell className="text-xs" dir="ltr">
                                                {row.paid_at ? formatDateTime(row.paid_at) : '—'}
                                            </TableCell>
                                            <TableCell className="text-xs">
                                                {row.gateway_code || row.payment_channel || '—'}
                                            </TableCell>
                                            <TableCell className="text-end">
                                                <div className="flex items-center justify-end gap-1.5">
                                                    <Button asChild size="sm" variant="outline">
                                                        <Link href={row.profile_url}>
                                                            <ExternalLink className="me-1 size-3.5" />
                                                            {isAr ? 'الملف المالي' : 'Profile'}
                                                        </Link>
                                                    </Button>
                                                    {row.receipt_url && (
                                                        <Button asChild size="sm" variant="ghost">
                                                            <a href={row.receipt_url} target="_blank" rel="noreferrer">
                                                                <FileText className="me-1 size-3.5" />
                                                                PDF
                                                            </a>
                                                        </Button>
                                                    )}
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                    <div className="p-4">
                        <PaginationBar paginator={students} />
                    </div>
                </CardContent>
            </Card>

            {/* Quick Edit Modal */}
            <FormDialog
                open={editOpen}
                onOpenChange={setEditOpen}
                title={isAr ? 'تعديل المصروف' : 'Edit Other Fee'}
                submitLabel={isAr ? 'حفظ التعديلات' : 'Save Changes'}
                processing={editForm.processing}
                onSubmit={() => {
                    editForm.patch(`/finance/other-fees/${otherFee.id}`, {
                        preserveScroll: true,
                        onSuccess: () => setEditOpen(false),
                    });
                }}
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'الاسم بالعربية' : 'Arabic Name'}</Label>
                        <Input value={editForm.data.name_ar} onChange={(e) => editForm.setData('name_ar', e.target.value)} />
                    </div>
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'الاسم بالإنجليزية' : 'English Name'}</Label>
                        <Input value={editForm.data.name_en} onChange={(e) => editForm.setData('name_en', e.target.value)} />
                    </div>
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'المبلغ' : 'Amount'}</Label>
                        <Input type="number" step="0.01" value={editForm.data.amount} onChange={(e) => editForm.setData('amount', e.target.value)} />
                    </div>
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'بوابة الدفع' : 'Payment Gateway'}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={editForm.data.payment_gateway_id}
                            onChange={(e) => editForm.setData('payment_gateway_id', e.target.value)}
                        >
                            <option value="">{isAr ? 'الافتراضية' : 'Default'}</option>
                            {onlineGateways.map((g) => (
                                <option key={g.id} value={String(g.id)}>{g.name}</option>
                            ))}
                        </select>
                    </div>
                    <div className="space-y-1.5 sm:col-span-2">
                        <Label>{isAr ? 'وسيلة الدفع المسموحة' : 'Allowed Online Method'}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={editForm.data.allowed_online_methods}
                            onChange={(e) => editForm.setData('allowed_online_methods', e.target.value as 'card_only' | 'wallet_only' | 'both')}
                        >
                            <option value="both">{isAr ? 'كلاهما' : 'Both'}</option>
                            <option value="card_only">{isAr ? 'بطاقة فقط' : 'Card Only'}</option>
                            <option value="wallet_only">{isAr ? 'محفظة فقط' : 'Wallet Only'}</option>
                        </select>
                    </div>
                </div>
            </FormDialog>
        </div>
    );
}
