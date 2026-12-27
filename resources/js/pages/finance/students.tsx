import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    CalendarClock,
    CreditCard,
    ExternalLink,
    Percent,
    Plus,
    Search,
    Trash2,
    Wallet,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { AuditAttribution, type AuditActor } from '@/components/shared/audit-attribution';
import { PageHeader } from '@/components/shared/page-header';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type StudentRow = {
    id: number;
    account_id: number | null;
    student_number: string | null;
    name_en: string;
    name_ar: string;
    avatar_url: string | null;
    grade_level_id: number | null;
    grade_en: string;
    grade_ar: string;
    guardian_name_en: string | null;
    guardian_name_ar: string | null;
    guardian_phone: string | null;
    tuition_total: string;
    other_mandatory_total: string;
    total_fees: string;
    discounts: string;
    paid_amount: string;
    remaining_due: string;
    credit_balance: string;
    has_overdue: boolean;
    is_platform_suspended: boolean;
};

type OtherFeeRow = {
    id: number;
    name_en: string;
    name_ar: string;
    amount: string;
    currency_code: string;
    obligation_type: 'mandatory' | 'optional';
    expires_at: string | null;
    is_expired: boolean;
    target_scope: string;
    gateway_name: string | null;
    allowed_online_methods: string;
    actor: AuditActor;
    updated_at: string | null;
};

type GatewayOption = { id: number; code: string; name: string; driver: string; is_active: boolean };

type Props = {
    currencyCode: string;
    students: StudentRow[];
    otherFees: OtherFeeRow[];
    onlineGateways: GatewayOption[];
    hasOpenCashDrawer: boolean;
    openCashDrawerNumber: string | null;
    lookups: {
        branches: Array<{ id: number; name_en: string; name_ar: string }>;
        grade_levels: Array<{ id: number; name_en: string; name_ar: string }>;
        academic_years: Array<{ id: number; name_en: string; name_ar: string; is_current?: boolean }>;
    };
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export default function FinanceStudentsPage({
    currencyCode,
    students,
    otherFees,
    onlineGateways,
    hasOpenCashDrawer,
    lookups,
}: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'الشؤون المالية' : 'Finance', href: '/finance' },
        { title: isAr ? 'مالية الطلاب والتحصيل' : 'Student Finance & Collections', href: '/finance/students' },
    ]);

    const defaultYearId = String(lookups.academic_years.find((y) => y.is_current)?.id ?? lookups.academic_years[0]?.id ?? '');
    const defaultGatewayId = String(onlineGateways[0]?.id ?? '');

    const [search, setSearch] = useState('');
    const [filterPill, setFilterPill] = useState<'all' | 'unpaid' | 'overdue' | 'paid'>('all');
    const [selectedStudentId, setSelectedStudentId] = useState<number | null>(null);

    const [tuitionOpen, setTuitionOpen] = useState(false);
    const [installmentsOpen, setInstallmentsOpen] = useState(false);
    const [otherFeeOpen, setOtherFeeOpen] = useState(false);
    const [discountStudent, setDiscountStudent] = useState<StudentRow | null>(null);

    const tuitionForm = useForm({
        academic_year_id: defaultYearId,
        scope: 'all_grades' as 'all_grades' | 'specific_grades' | 'specific_students',
        base_amount: '10000',
        grade_prices: lookups.grade_levels.map((g) => ({ grade_level_id: g.id, amount: '' })),
        student_ids: [] as number[],
        student_amount: '',
        payment_gateway_id: defaultGatewayId,
        allowed_online_methods: 'both' as 'card_only' | 'wallet_only' | 'both',
    });

    const instForm = useForm({
        academic_year_id: defaultYearId,
        student_ids: [] as number[],
        stages: [
            { label: isAr ? 'القسط الأول' : 'Installment 1', amount: '4000', due_date: new Date().toISOString().slice(0, 10) },
            { label: isAr ? 'القسط الثاني' : 'Installment 2', amount: '4000', due_date: new Date(Date.now() + 30 * 86400000).toISOString().slice(0, 10) },
            { label: isAr ? 'القسط الثالث' : 'Installment 3', amount: '4000', due_date: new Date(Date.now() + 60 * 86400000).toISOString().slice(0, 10) },
        ],
        payment_gateway_id: defaultGatewayId,
        allowed_online_methods: 'both' as 'card_only' | 'wallet_only' | 'both',
    });

    const otherFeeForm = useForm({
        academic_year_id: defaultYearId,
        name_en: '',
        name_ar: '',
        amount: '',
        obligation_type: 'mandatory' as 'mandatory' | 'optional',
        expires_at: '',
        target_scope: 'all_grades' as 'all_grades' | 'specific_grades' | 'specific_students',
        target_ids: [] as number[],
        payment_gateway_id: defaultGatewayId,
        allowed_online_methods: 'both' as 'card_only' | 'wallet_only' | 'both',
        notes: '',
    });

    const discountForm = useForm({
        discount_type: 'fixed' as 'fixed' | 'percentage',
        value: '',
        reason: '',
    });

    const filteredStudents = useMemo(() => {
        const q = search.trim().toLowerCase();
        return students.filter((s) => {
            const due = Number.parseFloat(s.remaining_due) || 0;
            if (filterPill === 'unpaid' && due <= 0) return false;
            if (filterPill === 'overdue' && !s.has_overdue) return false;
            if (filterPill === 'paid' && due > 0) return false;
            if (!q) return true;
            return (
                s.name_en.toLowerCase().includes(q) ||
                s.name_ar.toLowerCase().includes(q) ||
                (s.student_number ?? '').toLowerCase().includes(q) ||
                (s.guardian_phone ?? '').toLowerCase().includes(q)
            );
        });
    }, [students, search, filterPill]);

    const spotlightStudent = useMemo(
        () => students.find((s) => s.id === selectedStudentId) ?? null,
        [students, selectedStudentId],
    );

    const toggleIdInList = (list: number[], id: number) =>
        list.includes(id) ? list.filter((x) => x !== id) : [...list, id];

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={isAr ? 'مالية الطلاب والتحصيل' : 'Student Finance & Collections'} />

            <PageHeader
                title={isAr ? 'مالية الطلاب والتحصيل' : 'Student Finance & Collections'}
                description={
                    isAr
                        ? 'ابحث عن أي طالب فوراً، أو أدر المصاريف الدراسية، الأقساط، والمصروفات الأخرى.'
                        : 'Search any student instantly, or manage Tuition Fees, Installments, and Mandatory/Optional Other Fees.'
                }
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button size="sm" onClick={() => setTuitionOpen(true)} data-test="pillar-tuition-btn">
                            <Wallet className="me-1.5 size-4" />
                            {isAr ? 'تحديد المصاريف الدراسية' : 'Set Tuition Fees'}
                        </Button>
                        <Button size="sm" variant="outline" onClick={() => setInstallmentsOpen(true)} data-test="pillar-installments-btn">
                            <CalendarClock className="me-1.5 size-4" />
                            {isAr ? 'إنشاء وتحديد الأقساط' : 'Create / Manage Installments'}
                        </Button>
                        <Button size="sm" variant="outline" onClick={() => setOtherFeeOpen(true)} data-test="pillar-other-fees-btn">
                            <Plus className="me-1.5 size-4" />
                            {isAr ? 'إضافة مصروفات أخرى' : 'Add Other Fee'}
                        </Button>
                    </div>
                }
            />

            {/* Instant Student Search & Large Preview Card */}
            <Card className="border-primary/20 bg-white shadow-xs" data-test="instant-student-search-card">
                <CardContent className="space-y-4 p-4">
                    <div className="relative">
                        <Search className="pointer-events-none absolute start-3 top-2.5 size-4 text-muted-foreground" />
                        <Input
                            className="ps-9"
                            placeholder={
                                isAr
                                    ? 'بحث فوري باسم الطالب، الرقم الطلابي، أو هاتف ولي الأمر...'
                                    : 'Instant search by student name, student number, or guardian phone...'
                            }
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                        />
                    </div>

                    {spotlightStudent && (
                        <div className="rounded-xl border-2 border-primary/20 bg-primary/5 p-4" data-test="student-spotlight-card">
                            <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                <div className="flex items-center gap-3.5">
                                    <UserAvatar
                                        src={spotlightStudent.avatar_url}
                                        name={isAr ? spotlightStudent.name_ar : spotlightStudent.name_en}
                                        size="xl"
                                    />
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h3 className="text-lg font-bold">
                                                {isAr ? spotlightStudent.name_ar : spotlightStudent.name_en}
                                            </h3>
                                            {spotlightStudent.student_number && (
                                                <Badge variant="outline" className="font-mono text-xs">{spotlightStudent.student_number}</Badge>
                                            )}
                                            {spotlightStudent.is_platform_suspended && (
                                                <Badge variant="destructive">{isAr ? 'موقوف' : 'Suspended'}</Badge>
                                            )}
                                        </div>
                                        <p className="text-xs text-muted-foreground">
                                            {isAr ? spotlightStudent.grade_ar : spotlightStudent.grade_en}
                                            {spotlightStudent.guardian_name_en ? ` · ${isAr ? spotlightStudent.guardian_name_ar : spotlightStudent.guardian_name_en}` : ''}
                                        </p>
                                    </div>
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    <Button asChild size="sm">
                                        <Link href={`/finance/students/${spotlightStudent.id}`}>
                                            <ExternalLink className="me-1.5 size-4" />
                                            {isAr ? 'فتح الملف المالي للطالب' : 'Open Student Financial Profile'}
                                        </Link>
                                    </Button>
                                    <Button size="sm" variant="outline" onClick={() => setDiscountStudent(spotlightStudent)}>
                                        <Percent className="me-1.5 size-4" />
                                        {isAr ? 'إضافة خصم' : 'Apply Discount'}
                                    </Button>
                                </div>
                            </div>
                            <div className="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-5">
                                <div className="rounded-lg bg-white p-2.5 border">
                                    <p className="text-[11px] text-muted-foreground">{isAr ? 'المصاريف الدراسية' : 'Tuition'}</p>
                                    <p className="font-bold" dir="ltr">{spotlightStudent.tuition_total} {currencyCode}</p>
                                </div>
                                <div className="rounded-lg bg-white p-2.5 border">
                                    <p className="text-[11px] text-muted-foreground">{isAr ? 'مصروفات أخرى' : 'Other Mandatory'}</p>
                                    <p className="font-bold" dir="ltr">{spotlightStudent.other_mandatory_total} {currencyCode}</p>
                                </div>
                                <div className="rounded-lg bg-white p-2.5 border">
                                    <p className="text-[11px] text-muted-foreground">{isAr ? 'الخصومات' : 'Discounts'}</p>
                                    <p className="font-bold" dir="ltr">{spotlightStudent.discounts} {currencyCode}</p>
                                </div>
                                <div className="rounded-lg bg-white p-2.5 border">
                                    <p className="text-[11px] text-muted-foreground">{isAr ? 'المدفوع' : 'Paid'}</p>
                                    <p className="font-bold text-emerald-700" dir="ltr">{spotlightStudent.paid_amount} {currencyCode}</p>
                                </div>
                                <div className="rounded-lg bg-white p-2.5 border">
                                    <p className="text-[11px] text-muted-foreground">{isAr ? 'المتبقي' : 'Remaining Due'}</p>
                                    <p className="font-bold text-amber-700" dir="ltr">{spotlightStudent.remaining_due} {currencyCode}</p>
                                </div>
                            </div>
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Student Balances Table */}
            <Card className="bg-white">
                <CardHeader className="flex flex-col gap-3 pb-3 sm:flex-row sm:items-center sm:justify-between">
                    <CardTitle className="text-base">{isAr ? 'حسابات وأرصدة الطلاب' : 'Student Balances'}</CardTitle>
                    <div className="flex flex-wrap gap-1.5">
                        {([
                            ['all', isAr ? 'الكل' : 'All'],
                            ['unpaid', isAr ? 'عليهم متبقي' : 'Has Balance'],
                            ['overdue', isAr ? 'متأخرين' : 'Overdue'],
                            ['paid', isAr ? 'مسددين' : 'Fully Paid'],
                        ] as const).map(([key, label]) => (
                            <Button
                                key={key}
                                size="sm"
                                variant={filterPill === key ? 'default' : 'outline'}
                                className="h-7 text-xs"
                                onClick={() => setFilterPill(key)}
                            >
                                {label}
                            </Button>
                        ))}
                    </div>
                </CardHeader>
                <CardContent className="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{isAr ? 'الطالب' : 'Student'}</TableHead>
                                <TableHead>{isAr ? 'الصف' : 'Grade'}</TableHead>
                                <TableHead>{isAr ? 'الإجمالي' : 'Total'}</TableHead>
                                <TableHead>{isAr ? 'الخصم' : 'Discount'}</TableHead>
                                <TableHead>{isAr ? 'المدفوع' : 'Paid'}</TableHead>
                                <TableHead>{isAr ? 'المتبقي' : 'Remaining'}</TableHead>
                                <TableHead className="text-end">{isAr ? 'إجراءات' : 'Actions'}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {filteredStudents.map((s) => (
                                <TableRow
                                    key={s.id}
                                    className="cursor-pointer"
                                    onClick={() => setSelectedStudentId(s.id)}
                                >
                                    <TableCell>
                                        <div className="flex items-center gap-2.5">
                                            <UserAvatar src={s.avatar_url} name={isAr ? s.name_ar : s.name_en} size="sm" />
                                            <div>
                                                <p className="font-medium">{isAr ? s.name_ar : s.name_en}</p>
                                                <p className="font-mono text-[11px] text-muted-foreground">{s.student_number}</p>
                                            </div>
                                        </div>
                                    </TableCell>
                                    <TableCell className="text-xs">{isAr ? s.grade_ar : s.grade_en}</TableCell>
                                    <TableCell dir="ltr">{s.total_fees}</TableCell>
                                    <TableCell dir="ltr">{s.discounts}</TableCell>
                                    <TableCell className="font-medium text-emerald-700" dir="ltr">{s.paid_amount}</TableCell>
                                    <TableCell dir="ltr">
                                        <span className={Number(s.remaining_due) > 0 ? 'font-bold text-amber-700' : 'text-muted-foreground'}>
                                            {s.remaining_due}
                                        </span>
                                        {s.has_overdue && <Badge variant="destructive" className="ms-1.5 text-[10px]">{isAr ? 'متأخر' : 'Overdue'}</Badge>}
                                    </TableCell>
                                    <TableCell className="text-end" onClick={(e) => e.stopPropagation()}>
                                        <div className="flex justify-end gap-1.5">
                                            <Button asChild size="sm" variant="outline" className="h-7 text-xs">
                                                <Link href={`/finance/students/${s.id}`}>
                                                    {isAr ? 'الملف المالي' : 'Finance Profile'}
                                                </Link>
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                className="h-7 px-2 text-xs"
                                                onClick={() => setDiscountStudent(s)}
                                                title={isAr ? 'إضافة خصم' : 'Apply Discount'}
                                            >
                                                <Percent className="size-3.5" />
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            {/* Pillar 3: Other Fees Registry */}
            <Card className="bg-white">
                <CardHeader className="flex flex-row items-center justify-between pb-3">
                    <CardTitle className="text-base">{isAr ? 'المصروفات والمدفوعات الأخرى' : 'Other Fees & Payments'}</CardTitle>
                    <Button size="sm" variant="outline" onClick={() => setOtherFeeOpen(true)}>
                        <Plus className="me-1.5 size-4" />
                        {isAr ? 'إضافة مصروف آخر' : 'Add Other Fee'}
                    </Button>
                </CardHeader>
                <CardContent className="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{isAr ? 'اسم المصروف' : 'Fee Name'}</TableHead>
                                <TableHead>{isAr ? 'النوع' : 'Obligation'}</TableHead>
                                <TableHead>{isAr ? 'المبلغ' : 'Amount'}</TableHead>
                                <TableHead>{isAr ? 'تاريخ الانتهاء' : 'Expires'}</TableHead>
                                <TableHead>{isAr ? 'البوابة / الطريقة' : 'Gateway / Method'}</TableHead>
                                <TableHead>{isAr ? 'بواسطة' : 'Audit'}</TableHead>
                                <TableHead className="text-end">{isAr ? 'حذف' : 'Delete'}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {otherFees.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={7} className="py-6 text-center text-xs text-muted-foreground">
                                        {isAr ? 'لا توجد مصروفات أخرى مضافة بعد.' : 'No other fees configured yet.'}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                otherFees.map((f) => (
                                    <TableRow key={f.id}>
                                        <TableCell className="font-medium">{isAr ? f.name_ar : f.name_en}</TableCell>
                                        <TableCell>
                                            <Badge variant={f.obligation_type === 'mandatory' ? 'default' : 'secondary'}>
                                                {f.obligation_type === 'mandatory' ? (isAr ? 'أساسي' : 'Mandatory') : (isAr ? 'اختياري' : 'Optional')}
                                            </Badge>
                                        </TableCell>
                                        <TableCell dir="ltr">{f.amount} {f.currency_code}</TableCell>
                                        <TableCell className="text-xs" dir="ltr">
                                            {f.expires_at ? (
                                                <span className={f.is_expired ? 'text-rose-600 line-through' : ''}>{f.expires_at}</span>
                                            ) : '—'}
                                        </TableCell>
                                        <TableCell className="text-xs">{f.gateway_name ?? '—'} · {f.allowed_online_methods}</TableCell>
                                        <TableCell>
                                            <AuditAttribution actor={f.actor} timestamp={f.updated_at} />
                                        </TableCell>
                                        <TableCell className="text-end">
                                            <Button
                                                size="icon"
                                                variant="ghost"
                                                className="size-7 text-rose-600"
                                                onClick={() => router.delete(`/finance/other-fees/${f.id}`, { preserveScroll: true })}
                                            >
                                                <Trash2 className="size-3.5" />
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            {/* PILLAR 1 MODAL: Set Tuition Fees */}
            <FormDialog
                open={tuitionOpen}
                onOpenChange={setTuitionOpen}
                title={isAr ? 'تحديد المصاريف الدراسية' : 'Set Tuition Fees'}
                processing={tuitionForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    tuitionForm.post('/finance/tuition/assign', { onSuccess: () => setTuitionOpen(false) });
                }}
            >
                <div className="space-y-4">
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? 'العام الدراسي' : 'Academic Year'}</Label>
                            <select className={SELECT_CLASS} value={tuitionForm.data.academic_year_id} onChange={(e) => tuitionForm.setData('academic_year_id', e.target.value)}>
                                {lookups.academic_years.map((y) => (
                                    <option key={y.id} value={y.id}>{isAr ? y.name_ar : y.name_en}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'نطاق التطبيق' : 'Target Scope'}</Label>
                            <select className={SELECT_CLASS} value={tuitionForm.data.scope} onChange={(e) => tuitionForm.setData('scope', e.target.value as 'all_grades' | 'specific_grades' | 'specific_students')}>
                                <option value="all_grades">{isAr ? 'جميع الصفوف' : 'All Grades'}</option>
                                <option value="specific_grades">{isAr ? 'صفوف محددة' : 'Specific Grades'}</option>
                                <option value="specific_students">{isAr ? 'طلاب محددين' : 'Specific Students'}</option>
                            </select>
                        </div>
                    </div>

                    {tuitionForm.data.scope === 'all_grades' && (
                        <div>
                            <Label className="text-xs">{isAr ? `السعر الأساسي لجميع الصفوف (${currencyCode})` : `Base Tuition for All Grades (${currencyCode})`}</Label>
                            <Input type="number" min="1" step="0.01" dir="ltr" value={tuitionForm.data.base_amount} onChange={(e) => tuitionForm.setData('base_amount', e.target.value)} required />
                        </div>
                    )}

                    {tuitionForm.data.scope === 'specific_grades' && (
                        <div className="space-y-2 rounded-lg border p-3">
                            {lookups.grade_levels.map((g, idx) => (
                                <div key={g.id} className="flex items-center justify-between gap-3">
                                    <span className="text-xs font-medium">{isAr ? g.name_ar : g.name_en}</span>
                                    <Input
                                        type="number"
                                        className="h-8 w-36 text-xs"
                                        dir="ltr"
                                        placeholder={currencyCode}
                                        value={tuitionForm.data.grade_prices[idx]?.amount ?? ''}
                                        onChange={(e) => {
                                            const copy = [...tuitionForm.data.grade_prices];
                                            copy[idx] = { grade_level_id: g.id, amount: e.target.value };
                                            tuitionForm.setData('grade_prices', copy);
                                        }}
                                    />
                                </div>
                            ))}
                        </div>
                    )}

                    {tuitionForm.data.scope === 'specific_students' && (
                        <div className="space-y-2">
                            <Label className="text-xs">{isAr ? `مبلغ المصاريف (${currencyCode})` : `Tuition Amount (${currencyCode})`}</Label>
                            <Input type="number" min="1" step="0.01" dir="ltr" value={tuitionForm.data.student_amount} onChange={(e) => tuitionForm.setData('student_amount', e.target.value)} required />
                            <div className="max-h-40 space-y-1 overflow-y-auto rounded-lg border p-2">
                                {students.map((s) => (
                                    <label key={s.id} className="flex items-center gap-2 text-xs">
                                        <input type="checkbox" checked={tuitionForm.data.student_ids.includes(s.id)} onChange={() => tuitionForm.setData('student_ids', toggleIdInList(tuitionForm.data.student_ids, s.id))} />
                                        <span>{isAr ? s.name_ar : s.name_en} ({s.student_number})</span>
                                    </label>
                                ))}
                            </div>
                        </div>
                    )}

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? 'بوابة الدفع (.env)' : 'Payment Gateway (.env)'}</Label>
                            <select className={SELECT_CLASS} value={tuitionForm.data.payment_gateway_id} onChange={(e) => tuitionForm.setData('payment_gateway_id', e.target.value)}>
                                {onlineGateways.map((g) => (
                                    <option key={g.id} value={g.id}>{g.name}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'طريقة الدفع الأونلاين' : 'Allowed Online Method'}</Label>
                            <select className={SELECT_CLASS} value={tuitionForm.data.allowed_online_methods} onChange={(e) => tuitionForm.setData('allowed_online_methods', e.target.value as 'card_only' | 'wallet_only' | 'both')}>
                                <option value="both">{isAr ? 'كلاهما (بطاقة أو محفظة)' : 'Both (Card or Wallet)'}</option>
                                <option value="card_only">{isAr ? 'بطاقة بنكية فقط' : 'Bank Card Only'}</option>
                                <option value="wallet_only">{isAr ? 'محفظة إلكترونية فقط' : 'Mobile Wallet Only'}</option>
                            </select>
                        </div>
                    </div>
                </div>
            </FormDialog>

            {/* PILLAR 2 MODAL: Flexible Custom Installments */}
            <FormDialog
                open={installmentsOpen}
                onOpenChange={setInstallmentsOpen}
                title={isAr ? 'إنشاء وتحديد الأقساط' : 'Create / Manage Installments'}
                size="lg"
                processing={instForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    instForm.post('/finance/installments/custom', { onSuccess: () => setInstallmentsOpen(false) });
                }}
            >
                <div className="space-y-4">
                    <div>
                        <Label className="text-xs">{isAr ? 'اختر الطلاب المستهدفين بالتقسيط' : 'Select Students for Installments'}</Label>
                        <div className="mt-1 max-h-36 space-y-1 overflow-y-auto rounded-lg border p-2">
                            {students.map((s) => (
                                <label key={s.id} className="flex items-center gap-2 text-xs">
                                    <input type="checkbox" checked={instForm.data.student_ids.includes(s.id)} onChange={() => instForm.setData('student_ids', toggleIdInList(instForm.data.student_ids, s.id))} />
                                    <span>{isAr ? s.name_ar : s.name_en} ({s.student_number})</span>
                                </label>
                            ))}
                        </div>
                    </div>

                    <div className="space-y-2">
                        <div className="flex items-center justify-between">
                            <Label className="text-xs font-semibold">{isAr ? 'مراحل ومواعيد الأقساط' : 'Installment Stages & Due Dates'}</Label>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                className="h-7 text-xs"
                                onClick={() =>
                                    instForm.setData('stages', [
                                        ...instForm.data.stages,
                                        { label: `${isAr ? 'قسط' : 'Installment'} ${instForm.data.stages.length + 1}`, amount: '0', due_date: new Date().toISOString().slice(0, 10) },
                                    ])
                                }
                            >
                                <Plus className="me-1 size-3" />
                                {isAr ? 'إضافة قسط' : 'Add Stage'}
                            </Button>
                        </div>
                        {instForm.data.stages.map((st, idx) => (
                            <div key={idx} className="grid grid-cols-1 gap-2 rounded-lg border p-2.5 sm:grid-cols-3">
                                <Input className="h-8 text-xs" value={st.label} onChange={(e) => { const c = [...instForm.data.stages]; c[idx] = { ...c[idx], label: e.target.value }; instForm.setData('stages', c); }} />
                                <Input className="h-8 text-xs" type="number" min="1" step="0.01" dir="ltr" value={st.amount} onChange={(e) => { const c = [...instForm.data.stages]; c[idx] = { ...c[idx], amount: e.target.value }; instForm.setData('stages', c); }} />
                                <Input className="h-8 text-xs" type="date" dir="ltr" value={st.due_date} onChange={(e) => { const c = [...instForm.data.stages]; c[idx] = { ...c[idx], due_date: e.target.value }; instForm.setData('stages', c); }} />
                            </div>
                        ))}
                    </div>
                </div>
            </FormDialog>

            {/* PILLAR 3 MODAL: Dynamic Other Fee (Mandatory vs Optional) */}
            <FormDialog
                open={otherFeeOpen}
                onOpenChange={setOtherFeeOpen}
                title={isAr ? 'إضافة مصروفات أخرى' : 'Add Other Fee'}
                processing={otherFeeForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    otherFeeForm.post('/finance/other-fees', {
                        onSuccess: () => {
                            otherFeeForm.reset();
                            setOtherFeeOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? 'اسم المصروف (عربي)' : 'Fee Name (Arabic)'}</Label>
                            <Input value={otherFeeForm.data.name_ar} onChange={(e) => otherFeeForm.setData('name_ar', e.target.value)} />
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'اسم المصروف (إنجليزي)' : 'Fee Name (English)'}</Label>
                            <Input value={otherFeeForm.data.name_en} onChange={(e) => otherFeeForm.setData('name_en', e.target.value)} />
                        </div>
                    </div>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? `المبلغ (${currencyCode})` : `Amount (${currencyCode})`}</Label>
                            <Input type="number" min="1" step="0.01" dir="ltr" value={otherFeeForm.data.amount} onChange={(e) => otherFeeForm.setData('amount', e.target.value)} required />
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'النوع (أساسي / اختياري)' : 'Obligation Type'}</Label>
                            <select className={SELECT_CLASS} value={otherFeeForm.data.obligation_type} onChange={(e) => otherFeeForm.setData('obligation_type', e.target.value as 'mandatory' | 'optional')}>
                                <option value="mandatory">{isAr ? 'أساسي / إجباري' : 'Mandatory'}</option>
                                <option value="optional">{isAr ? 'اختياري (بتاريخ انتهاء)' : 'Optional (with Expiry Date)'}</option>
                            </select>
                        </div>
                    </div>
                    {otherFeeForm.data.obligation_type === 'optional' && (
                        <div>
                            <Label className="text-xs">{isAr ? 'تاريخ انتهاء العرض / السداد الاختياري' : 'Expiry Date (Auto-hides after this date)'}</Label>
                            <Input type="date" dir="ltr" value={otherFeeForm.data.expires_at} onChange={(e) => otherFeeForm.setData('expires_at', e.target.value)} required />
                        </div>
                    )}
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? 'بوابة الدفع (.env)' : 'Payment Gateway (.env)'}</Label>
                            <select className={SELECT_CLASS} value={otherFeeForm.data.payment_gateway_id} onChange={(e) => otherFeeForm.setData('payment_gateway_id', e.target.value)}>
                                {onlineGateways.map((g) => (
                                    <option key={g.id} value={g.id}>{g.name}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'طريقة الدفع الأونلاين' : 'Allowed Online Method'}</Label>
                            <select className={SELECT_CLASS} value={otherFeeForm.data.allowed_online_methods} onChange={(e) => otherFeeForm.setData('allowed_online_methods', e.target.value as 'card_only' | 'wallet_only' | 'both')}>
                                <option value="both">{isAr ? 'كلاهما' : 'Both'}</option>
                                <option value="card_only">{isAr ? 'بطاقة بنكية فقط' : 'Bank Card Only'}</option>
                                <option value="wallet_only">{isAr ? 'محفظة إلكترونية فقط' : 'Mobile Wallet Only'}</option>
                            </select>
                        </div>
                    </div>
                </div>
            </FormDialog>

            {/* Quick Discount Modal */}
            <FormDialog
                open={Boolean(discountStudent)}
                onOpenChange={(open) => { if (!open) setDiscountStudent(null); }}
                title={isAr ? 'إضافة خصم على مصاريف الطالب' : 'Apply Quick Tuition Discount'}
                processing={discountForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!discountStudent) return;
                    discountForm.post(`/finance/students/${discountStudent.id}/quick-discount`, {
                        onSuccess: () => {
                            discountForm.reset();
                            setDiscountStudent(null);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <p className="text-sm font-medium">
                        {discountStudent ? (isAr ? discountStudent.name_ar : discountStudent.name_en) : ''}
                    </p>
                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <Label className="text-xs">{isAr ? 'نوع الخصم' : 'Discount Type'}</Label>
                            <select className={SELECT_CLASS} value={discountForm.data.discount_type} onChange={(e) => discountForm.setData('discount_type', e.target.value as 'fixed' | 'percentage')}>
                                <option value="fixed">{isAr ? `مبلغ ثابت (${currencyCode})` : `Fixed (${currencyCode})`}</option>
                                <option value="percentage">{isAr ? 'نسبة مئوية (%)' : 'Percentage (%)'}</option>
                            </select>
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'القيمة' : 'Value'}</Label>
                            <Input type="number" min="0.01" step="0.01" dir="ltr" value={discountForm.data.value} onChange={(e) => discountForm.setData('value', e.target.value)} required />
                        </div>
                    </div>
                    <div>
                        <Label className="text-xs">{isAr ? 'السبب (اختياري)' : 'Reason (Optional)'}</Label>
                        <Input value={discountForm.data.reason} onChange={(e) => discountForm.setData('reason', e.target.value)} />
                    </div>
                </div>
            </FormDialog>

            {!hasOpenCashDrawer && (
                <div className="rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-3 text-xs text-amber-900">
                    {isAr
                        ? 'ملاحظة: وردية الخزنة مغلقة حالياً. افتح وردية خزنة من صفحة التقارير/التحصيل قبل تحصيل الكاش.'
                        : 'Note: Cash drawer is currently closed. Open a cash drawer shift before collecting cash at school.'}
                </div>
            )}
        </div>
    );
}
