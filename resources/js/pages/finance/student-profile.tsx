import { Head, Link, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    Banknote,
    FileText,
    Image as ImageIcon,
    Percent,
    Printer,
} from 'lucide-react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { AuditAttribution, type AuditActor } from '@/components/shared/audit-attribution';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    currencyCode: string;
    student: {
        id: number;
        student_number: string | null;
        name_en: string;
        name_ar: string;
        avatar_url: string | null;
        grade_en: string;
        grade_ar: string;
        branch_en: string;
        branch_ar: string;
        guardian_name_en: string | null;
        guardian_name_ar: string | null;
        guardian_phone: string | null;
        is_platform_suspended: boolean;
        platform_suspension_type: string | null;
        statement_url: string | null;
    };
    summary: {
        total_charged: string;
        total_discounted: string;
        total_paid: string;
        remaining_due: string;
        previous_arrears_total?: string;
    };
    previousYearArrears?: Array<{
        invoice_id: number;
        invoice_number: string;
        academic_year_id: number;
        academic_year_en: string;
        academic_year_ar: string;
        description_en: string;
        description_ar: string;
        total_amount: string;
        paid_amount: string;
        remaining_amount: string;
        due_date: string | null;
    }>;
    invoices: Array<{
        id: number;
        invoice_number: string;
        fee_pillar: string;
        total_amount: string;
        discount_total: string;
        paid_amount: string;
        outstanding_amount: string;
        status: string;
        due_date: string | null;
        items: Array<{ id: number; description_en: string; description_ar: string; line_total: string }>;
    }>;
    installments: Array<{
        id: number;
        sequence_number: number;
        due_date: string;
        amount_due: string;
        paid_amount: string;
        remaining_amount: string;
        status: string;
        is_overdue: boolean;
        paid_at: string | null;
    }>;
    payments: Array<{
        id: number;
        reference: string;
        amount: string;
        currency_code: string;
        payment_channel: string;
        status: string;
        has_pos_slip: boolean;
        pos_slip_url: string | null;
        receipt_url: string;
        invoice_numbers: string[];
        paid_at: string | null;
        actor: AuditActor;
    }>;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs';

export default function FinanceStudentProfilePage({
    currencyCode,
    student,
    summary,
    previousYearArrears = [],
    invoices,
    installments,
    payments,
}: Props) {
    const { locale, formatDateTime } = useLocale();
    const isAr = locale === 'ar';
    const [discountOpen, setDiscountOpen] = useState(false);

    const discountForm = useForm({
        discount_type: 'fixed' as 'fixed' | 'percentage',
        value: '',
        reason: '',
    });

    const studentName = isAr ? student.name_ar || student.name_en : student.name_en || student.name_ar;

    useBreadcrumbs([
        { title: isAr ? 'الشؤون المالية' : 'Finance', href: '/finance' },
        { title: isAr ? 'مالية الطلاب' : 'Student Finance', href: '/finance/students' },
        { title: studentName, href: `/finance/students/${student.id}` },
    ]);

    const tuitionInvoices = invoices.filter((i) => i.fee_pillar === 'tuition');
    const otherInvoices = invoices.filter((i) => i.fee_pillar !== 'tuition');

    const channelBadge = (ch: string) => {
        if (ch === 'pos_visa_at_school') return isAr ? 'فيزا POS بالمدرسة' : 'POS Visa at School';
        if (ch === 'online_gateway') return isAr ? 'بوابة الدفع الأونلاين' : 'Online Gateway';
        return isAr ? 'كاش بالمدرسة' : 'Cash at School';
    };

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={`${studentName} — ${isAr ? 'الملف المالي' : 'Financial Profile'}`} />

            {/* 1. Student Financial Header Card */}
            <Card className="border-primary/20 bg-gradient-to-r from-primary/5 via-white to-white" data-test="student-finance-profile-header">
                <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex items-center gap-4">
                        <UserAvatar src={student.avatar_url} name={studentName} size="xl" shape="square" eager />
                        <div className="space-y-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <h1 className="text-xl font-bold">{studentName}</h1>
                                {student.student_number && <Badge variant="outline" className="font-mono">{student.student_number}</Badge>}
                                {student.is_platform_suspended && (
                                    <Badge variant="destructive">{isAr ? 'موقوف على المنصة' : 'Platform Suspended'}</Badge>
                                )}
                            </div>
                            <p className="text-xs text-muted-foreground">
                                {isAr ? student.grade_ar : student.grade_en} · {isAr ? student.branch_ar : student.branch_en}
                                {student.guardian_name_en ? ` · ${isAr ? student.guardian_name_ar : student.guardian_name_en}` : ''}
                                {student.guardian_phone ? ` (${student.guardian_phone})` : ''}
                            </p>
                        </div>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Button size="sm" variant="outline" onClick={() => setDiscountOpen(true)}>
                            <Percent className="me-1.5 size-4" />
                            {isAr ? 'إضافة خصم' : 'Apply Discount'}
                        </Button>
                        {student.statement_url && (
                            <Button asChild size="sm" variant="outline">
                                <a href={student.statement_url} target="_blank" rel="noreferrer">
                                    <Printer className="me-1.5 size-4" />
                                    {isAr ? 'كشف حساب PDF' : 'Account Statement PDF'}
                                </a>
                            </Button>
                        )}
                        <Button asChild size="sm" variant="ghost">
                            <Link href="/finance/students">
                                {isAr ? <ArrowRight className="me-1 size-4" /> : <ArrowLeft className="me-1 size-4" />}
                                {isAr ? 'العودة لمالية الطلاب' : 'Back to Student Finance'}
                            </Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>

            {/* KPI Strip */}
            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <Card className="bg-white"><CardContent className="p-4"><p className="text-xs text-muted-foreground">{isAr ? 'إجمالي المستحق' : 'Total Billed'}</p><p className="mt-1 text-xl font-bold" dir="ltr">{summary.total_charged} {currencyCode}</p></CardContent></Card>
                <Card className="bg-white"><CardContent className="p-4"><p className="text-xs text-muted-foreground">{isAr ? 'إجمالي الخصومات' : 'Total Discounts'}</p><p className="mt-1 text-xl font-bold" dir="ltr">{summary.total_discounted} {currencyCode}</p></CardContent></Card>
                <Card className="bg-white"><CardContent className="p-4"><p className="text-xs text-muted-foreground">{isAr ? 'إجمالي المدفوع' : 'Total Paid'}</p><p className="mt-1 text-xl font-bold text-emerald-700" dir="ltr">{summary.total_paid} {currencyCode}</p></CardContent></Card>
                <Card className="bg-white"><CardContent className="p-4"><p className="text-xs text-muted-foreground">{isAr ? 'المتبقي للسداد' : 'Remaining Due'}</p><p className="mt-1 text-xl font-bold text-amber-700" dir="ltr">{summary.remaining_due} {currencyCode}</p></CardContent></Card>
            </div>

            {/* Previous Academic Years Arrears Highlighted Card */}
            {previousYearArrears.length > 0 && (
                <Card className="border-amber-300 bg-amber-50/70" data-test="previous-year-arrears-card">
                    <CardHeader className="flex flex-col gap-2 pb-3 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-center gap-2">
                            <AlertTriangle className="size-5 text-amber-700" />
                            <CardTitle className="text-base text-amber-950">
                                {isAr ? 'متأخرات من سنوات سابقة' : 'Previous Academic Years Arrears'}
                            </CardTitle>
                            <Badge variant="outline" className="border-amber-400 bg-white font-bold text-amber-900" dir="ltr">
                                {summary.previous_arrears_total ?? '0.00'} {currencyCode}
                            </Badge>
                        </div>
                        <Button asChild size="sm" className="bg-amber-700 text-white hover:bg-amber-800">
                            <Link href={`/finance/hub?tab=payments&student_id=${student.id}`}>
                                <Banknote className="me-1.5 size-4" />
                                {isAr ? 'تحصيل المتأخرات' : 'Collect Arrears'}
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {previousYearArrears.map((item) => (
                            <div key={item.invoice_id} className="flex flex-col justify-between gap-2 rounded-lg border border-amber-200 bg-white p-3 text-xs sm:flex-row sm:items-center">
                                <div>
                                    <div className="flex items-center gap-2">
                                        <Badge variant="secondary">{isAr ? item.academic_year_ar : item.academic_year_en}</Badge>
                                        <span className="font-mono font-semibold">{item.invoice_number}</span>
                                    </div>
                                    <p className="mt-1 text-muted-foreground">{isAr ? item.description_ar : item.description_en}</p>
                                </div>
                                <div className="text-end" dir="ltr">
                                    <p className="text-sm font-bold text-amber-800">{item.remaining_amount} {currencyCode}</p>
                                    <p className="text-[11px] text-muted-foreground">
                                        {isAr ? 'الإجمالي:' : 'Total:'} {item.total_amount} · {isAr ? 'مدفوع:' : 'Paid:'} {item.paid_amount}
                                    </p>
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}

            {/* 2. Tuition & Installments + 3. Other Fees */}
            <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <Card className="bg-white">
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base">{isAr ? 'المصاريف الدراسية والأقساط' : 'Tuition Fees & Installment Schedule'}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {tuitionInvoices.map((inv) => (
                            <div key={inv.id} className="flex items-center justify-between rounded-lg border p-3 text-xs">
                                <div>
                                    <p className="font-mono font-semibold">{inv.invoice_number}</p>
                                    <p className="text-muted-foreground">{inv.items.map((it) => (isAr ? it.description_ar : it.description_en)).join(', ')}</p>
                                </div>
                                <div className="text-end" dir="ltr">
                                    <p className="font-bold">{inv.total_amount} {currencyCode}</p>
                                    <p className="text-amber-700">{isAr ? 'متبقي:' : 'Due:'} {inv.outstanding_amount}</p>
                                </div>
                            </div>
                        ))}
                        {installments.length > 0 && (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>#</TableHead>
                                        <TableHead>{isAr ? 'الاستحقاق' : 'Due Date'}</TableHead>
                                        <TableHead>{isAr ? 'المبلغ' : 'Amount'}</TableHead>
                                        <TableHead>{isAr ? 'الحالة' : 'Status'}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {installments.map((inst) => (
                                        <TableRow key={inst.id}>
                                            <TableCell>#{inst.sequence_number}</TableCell>
                                            <TableCell dir="ltr">{inst.due_date}</TableCell>
                                            <TableCell dir="ltr">{inst.amount_due}</TableCell>
                                            <TableCell>
                                                <Badge variant={inst.is_overdue ? 'destructive' : inst.status === 'paid' ? 'default' : 'secondary'}>
                                                    {inst.status}
                                                </Badge>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>

                <Card className="bg-white">
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base">{isAr ? 'المصروفات والمدفوعات الأخرى' : 'Other Fees'}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {otherInvoices.length === 0 ? (
                            <p className="py-6 text-center text-xs text-muted-foreground">{isAr ? 'لا توجد مصروفات أخرى على هذا الطالب.' : 'No other fees on this student account.'}</p>
                        ) : (
                            otherInvoices.map((inv) => (
                                <div key={inv.id} className="flex items-center justify-between rounded-lg border p-3 text-xs">
                                    <div>
                                        <p className="font-medium">{inv.items.map((it) => (isAr ? it.description_ar : it.description_en)).join(', ') || inv.invoice_number}</p>
                                        <Badge variant="outline" className="mt-1 text-[10px]">
                                            {inv.fee_pillar === 'other_optional' ? (isAr ? 'اختياري' : 'Optional') : (isAr ? 'أساسي' : 'Mandatory')}
                                        </Badge>
                                    </div>
                                    <div className="text-end" dir="ltr">
                                        <p className="font-bold">{inv.total_amount} {currencyCode}</p>
                                        <p className="text-muted-foreground">{inv.status}</p>
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* 4. Complete Chronological Payment History Table */}
            <Card className="bg-white" data-test="student-finance-payment-history">
                <CardHeader className="pb-3">
                    <CardTitle className="text-base">{isAr ? 'سجل المدفوعات الكامل والإيصالات' : 'Chronological Payment History & Receipts'}</CardTitle>
                </CardHeader>
                <CardContent className="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{isAr ? 'رقم الإيصال' : 'Reference'}</TableHead>
                                <TableHead>{isAr ? 'المبلغ' : 'Amount'}</TableHead>
                                <TableHead>{isAr ? 'قناة الدفع' : 'Channel'}</TableHead>
                                <TableHead>{isAr ? 'التاريخ والوقت' : 'Exact Date & Time'}</TableHead>
                                <TableHead>{isAr ? 'المحصل' : 'Cashier / Actor'}</TableHead>
                                <TableHead className="text-end">{isAr ? 'المرفقات' : 'Documents'}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {payments.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={6} className="py-6 text-center text-xs text-muted-foreground">
                                        {isAr ? 'لم تُسجل مدفوعات لهذا الطالب بعد.' : 'No payments recorded for this student yet.'}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                payments.map((p) => (
                                    <TableRow key={p.id}>
                                        <TableCell className="font-mono text-xs">{p.reference}</TableCell>
                                        <TableCell className="font-bold text-emerald-700" dir="ltr">{p.amount} {p.currency_code}</TableCell>
                                        <TableCell><Badge variant="secondary">{channelBadge(p.payment_channel)}</Badge></TableCell>
                                        <TableCell className="text-xs" dir="ltr">{p.paid_at ? formatDateTime(p.paid_at) : '—'}</TableCell>
                                        <TableCell><AuditAttribution actor={p.actor} timestamp={p.paid_at} action="recorded" /></TableCell>
                                        <TableCell className="text-end">
                                            <div className="flex justify-end gap-1.5">
                                                {p.has_pos_slip && p.pos_slip_url && (
                                                    <Button asChild size="sm" variant="outline" className="h-7 text-xs">
                                                        <a href={p.pos_slip_url} target="_blank" rel="noreferrer">
                                                            <ImageIcon className="me-1 size-3.5" />
                                                            {isAr ? 'سليب POS' : 'POS Slip'}
                                                        </a>
                                                    </Button>
                                                )}
                                                <Button asChild size="sm" variant="outline" className="h-7 text-xs">
                                                    <a href={p.receipt_url} target="_blank" rel="noreferrer">
                                                        <FileText className="me-1 size-3.5" />
                                                        PDF
                                                    </a>
                                                </Button>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <FormDialog
                open={discountOpen}
                onOpenChange={setDiscountOpen}
                title={isAr ? 'إضافة خصم على مصاريف الطالب' : 'Apply Quick Tuition Discount'}
                processing={discountForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    discountForm.post(`/finance/students/${student.id}/quick-discount`, {
                        onSuccess: () => {
                            discountForm.reset();
                            setDiscountOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-3">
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
                        <Label className="text-xs">{isAr ? 'السبب' : 'Reason'}</Label>
                        <Input value={discountForm.data.reason} onChange={(e) => discountForm.setData('reason', e.target.value)} />
                    </div>
                </div>
            </FormDialog>
        </div>
    );
}
