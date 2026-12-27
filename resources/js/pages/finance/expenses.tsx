import { Head, router, useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    Clock,
    Image as ImageIcon,
    Plus,
    Receipt,
    Repeat,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { AuditAttribution, type AuditActor } from '@/components/shared/audit-attribution';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type ChecklistItem = {
    id: number;
    branch_id: number;
    title: string;
    category: string;
    frequency: 'monthly' | 'annual';
    default_amount: string;
    due_day_of_month: number | null;
    due_month: number | null;
    notes: string | null;
    is_paid: boolean;
    payment: {
        id: number;
        amount_paid: string;
        payment_method: string;
        paid_at: string;
        reference_number: string | null;
        has_receipt: boolean;
        receipt_url: string | null;
        actor: AuditActor;
    } | null;
    actor: AuditActor;
    updated_at: string | null;
};

type LedgerRow = {
    id: number;
    school_expense_id: number;
    title: string;
    category: string;
    frequency: string;
    period_year: number;
    period_month: number | null;
    amount_paid: string;
    payment_method: string;
    paid_at: string;
    reference_number: string | null;
    has_receipt: boolean;
    receipt_url: string | null;
    notes: string | null;
    actor: AuditActor;
};

type Props = {
    currencyCode: string;
    filters: { year: number; month: number; frequency: string };
    summary: {
        total_month_paid: string;
        total_year_paid: string;
        unpaid_monthly_count: number;
    };
    recurringChecklist: ChecklistItem[];
    ledger: LedgerRow[];
    branches: Array<{ id: number; name_en: string; name_ar: string }>;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs';

export default function FinanceExpensesPage({
    currencyCode,
    filters,
    summary,
    recurringChecklist,
    ledger,
    branches,
}: Props) {
    const { locale, formatDateTime } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'الشؤون المالية' : 'Finance', href: '/finance' },
        { title: isAr ? 'المصروفات التشغيلية' : 'Operating Expenses', href: '/finance/expenses' },
    ]);

    const [oneTimeOpen, setOneTimeOpen] = useState(false);
    const [recurringOpen, setRecurringOpen] = useState(false);
    const [markPaidItem, setMarkPaidItem] = useState<ChecklistItem | null>(null);

    const oneTimeForm = useForm<{
        branch_id: string;
        title: string;
        category: string;
        amount_paid: string;
        payment_method: string;
        reference_number: string;
        receipt_photo: File | null;
        notes: string;
    }>({
        branch_id: String(branches[0]?.id ?? ''),
        title: '',
        category: '',
        amount_paid: '',
        payment_method: 'cash',
        reference_number: '',
        receipt_photo: null,
        notes: '',
    });

    const recurringForm = useForm({
        branch_id: String(branches[0]?.id ?? ''),
        title: '',
        category: '',
        frequency: 'monthly' as 'monthly' | 'annual',
        default_amount: '',
        due_day_of_month: '5',
        due_month: '9',
        notes: '',
    });

    const payForm = useForm<{
        period_year: number;
        period_month: number;
        amount_paid: string;
        payment_method: string;
        reference_number: string;
        receipt_photo: File | null;
        notes: string;
    }>({
        period_year: filters.year,
        period_month: filters.month,
        amount_paid: '',
        payment_method: 'cash',
        reference_number: '',
        receipt_photo: null,
        notes: '',
    });

    const navigatePeriod = (nextYear: number, nextMonth: number) => {
        router.get('/finance/expenses', { year: nextYear, month: nextMonth }, { preserveState: true, replace: true });
    };

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={isAr ? 'المصروفات التشغيلية للمدرسة' : 'School Operating Expenses'} />

            <PageHeader
                title={isAr ? 'المصروفات التشغيلية للمدرسة' : 'School Operating Expenses'}
                description={
                    isAr
                        ? 'إدارة المصروفات اليومية، الفواتير الشهرية المتكررة، والمصروفات السنوية بتواريخ وأوقات السداد الدقيقة.'
                        : 'Track one-time daily expenses, recurring monthly bills, and annual operating obligations with exact timestamps.'
                }
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button size="sm" onClick={() => setOneTimeOpen(true)} data-test="record-onetime-expense-btn">
                            <Plus className="me-1.5 size-4" />
                            {isAr ? 'تسجيل مصروف يومي' : "Record One-Time Expense"}
                        </Button>
                        <Button size="sm" variant="outline" onClick={() => setRecurringOpen(true)} data-test="add-recurring-expense-btn">
                            <Repeat className="me-1.5 size-4" />
                            {isAr ? 'إضافة مصروف شهري / سنوي' : 'Add Recurring Expense'}
                        </Button>
                    </div>
                }
            />

            {/* Period Selector & Summary KPIs */}
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                <Card className="bg-white">
                    <CardContent className="flex items-center gap-2 p-4">
                        <select
                            className={SELECT_CLASS}
                            value={filters.month}
                            onChange={(e) => navigatePeriod(filters.year, Number(e.target.value))}
                        >
                            {Array.from({ length: 12 }, (_, i) => i + 1).map((m) => (
                                <option key={m} value={m}>{isAr ? `شهر ${m}` : `Month ${m}`}</option>
                            ))}
                        </select>
                        <Input
                            type="number"
                            className="h-9 w-24"
                            dir="ltr"
                            value={filters.year}
                            onChange={(e) => navigatePeriod(Number(e.target.value), filters.month)}
                        />
                    </CardContent>
                </Card>
                <Card className="bg-white">
                    <CardContent className="p-4">
                        <p className="text-xs text-muted-foreground">{isAr ? 'مدفوعات الشهر المحدد' : 'Selected Month Paid'}</p>
                        <p className="mt-1 text-xl font-bold text-rose-700" dir="ltr">{summary.total_month_paid} {currencyCode}</p>
                    </CardContent>
                </Card>
                <Card className="bg-white">
                    <CardContent className="p-4">
                        <p className="text-xs text-muted-foreground">{isAr ? `إجمالي عام ${filters.year}` : `Total Paid (${filters.year})`}</p>
                        <p className="mt-1 text-xl font-bold" dir="ltr">{summary.total_year_paid} {currencyCode}</p>
                    </CardContent>
                </Card>
                <Card className={summary.unpaid_monthly_count > 0 ? 'border-amber-200 bg-amber-50/50' : 'bg-white'}>
                    <CardContent className="p-4">
                        <p className="text-xs text-muted-foreground">{isAr ? 'مصاريف شهرية غير مدفوعة' : 'Unpaid Monthly Bills'}</p>
                        <p className="mt-1 text-xl font-bold text-amber-800">{summary.unpaid_monthly_count}</p>
                    </CardContent>
                </Card>
            </div>

            {/* Recurring Monthly & Annual Obligations Checklist */}
            <Card className="bg-white" data-test="recurring-expenses-checklist">
                <CardHeader className="pb-3">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <Repeat className="size-4 text-primary" />
                        {isAr ? `التزامات المصروفات الشهرية والسنوية (${filters.month}/${filters.year})` : `Recurring Monthly & Annual Obligations (${filters.month}/${filters.year})`}
                    </CardTitle>
                </CardHeader>
                <CardContent className="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{isAr ? 'البند' : 'Expense'}</TableHead>
                                <TableHead>{isAr ? 'التصنيف' : 'Category'}</TableHead>
                                <TableHead>{isAr ? 'التكرار' : 'Frequency'}</TableHead>
                                <TableHead>{isAr ? 'القيمة' : 'Amount'}</TableHead>
                                <TableHead>{isAr ? 'الحالة' : 'Status'}</TableHead>
                                <TableHead className="text-end">{isAr ? 'إجراء' : 'Action'}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {recurringChecklist.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={6} className="py-6 text-center text-xs text-muted-foreground">
                                        {isAr ? 'لا توجد مصروفات متكررة مسجلة بعد.' : 'No recurring operating expenses configured yet.'}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                recurringChecklist.map((item) => (
                                    <TableRow key={item.id}>
                                        <TableCell className="font-medium">{item.title}</TableCell>
                                        <TableCell className="text-xs">{item.category}</TableCell>
                                        <TableCell>
                                            <Badge variant="outline">
                                                {item.frequency === 'monthly' ? (isAr ? 'شهري' : 'Monthly') : (isAr ? 'سنوي' : 'Annual')}
                                            </Badge>
                                        </TableCell>
                                        <TableCell dir="ltr">
                                            {item.is_paid && item.payment ? item.payment.amount_paid : item.default_amount} {currencyCode}
                                        </TableCell>
                                        <TableCell>
                                            {item.is_paid && item.payment ? (
                                                <div className="space-y-1">
                                                    <Badge className="gap-1 bg-emerald-600 text-white">
                                                        <CheckCircle2 className="size-3" />
                                                        {isAr ? 'تم الدفع' : 'Paid'}
                                                    </Badge>
                                                    <p className="text-[11px] text-muted-foreground" dir="ltr">
                                                        {formatDateTime(item.payment.paid_at)}
                                                    </p>
                                                    <AuditAttribution actor={item.payment.actor} timestamp={item.payment.paid_at} action="recorded" />
                                                </div>
                                            ) : (
                                                <Badge variant="destructive" className="gap-1">
                                                    <Clock className="size-3" />
                                                    {isAr ? 'لم يُدفع بعد' : 'Unpaid'}
                                                </Badge>
                                            )}
                                        </TableCell>
                                        <TableCell className="text-end">
                                            <div className="flex justify-end gap-1.5">
                                                {!item.is_paid && (
                                                    <Button
                                                        size="sm"
                                                        className="h-7 text-xs"
                                                        onClick={() => {
                                                            setMarkPaidItem(item);
                                                            payForm.setData({
                                                                period_year: filters.year,
                                                                period_month: filters.month,
                                                                amount_paid: item.default_amount,
                                                                payment_method: 'cash',
                                                                reference_number: '',
                                                                receipt_photo: null,
                                                                notes: '',
                                                            });
                                                        }}
                                                        data-test={`mark-expense-paid-${item.id}`}
                                                    >
                                                        {isAr ? 'تأكيد الدفع' : 'Mark as Paid'}
                                                    </Button>
                                                )}
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    className="size-7 text-rose-600"
                                                    onClick={() => router.delete(`/finance/expenses/${item.id}`, { preserveScroll: true })}
                                                >
                                                    <Trash2 className="size-3.5" />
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

            {/* Chronological Expense Payments Ledger */}
            <Card className="bg-white" data-test="expense-payments-ledger">
                <CardHeader className="pb-3">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <Receipt className="size-4 text-primary" />
                        {isAr ? 'سجل مدفوعات المصروفات التشغيلية' : 'Expense Payments Ledger'}
                    </CardTitle>
                </CardHeader>
                <CardContent className="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{isAr ? 'البند' : 'Expense'}</TableHead>
                                <TableHead>{isAr ? 'التصنيف' : 'Category'}</TableHead>
                                <TableHead>{isAr ? 'المبلغ المدفوع' : 'Amount Paid'}</TableHead>
                                <TableHead>{isAr ? 'طريقة الدفع' : 'Method'}</TableHead>
                                <TableHead>{isAr ? 'التاريخ والوقت الدقيق' : 'Exact Date & Time'}</TableHead>
                                <TableHead>{isAr ? 'بواسطة' : 'Paid By'}</TableHead>
                                <TableHead className="text-end">{isAr ? 'إجراءات' : 'Actions'}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {ledger.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={7} className="py-6 text-center text-xs text-muted-foreground">
                                        {isAr ? 'لا توجد مدفوعات مصروفات مسجلة لهذا العام.' : 'No expense payments recorded for this year.'}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                ledger.map((p) => (
                                    <TableRow key={p.id}>
                                        <TableCell className="font-medium">{p.title}</TableCell>
                                        <TableCell className="text-xs">{p.category}</TableCell>
                                        <TableCell className="font-bold text-rose-700" dir="ltr">{p.amount_paid} {currencyCode}</TableCell>
                                        <TableCell><Badge variant="secondary">{p.payment_method}</Badge></TableCell>
                                        <TableCell className="text-xs" dir="ltr">{formatDateTime(p.paid_at)}</TableCell>
                                        <TableCell><AuditAttribution actor={p.actor} timestamp={p.paid_at} action="recorded" /></TableCell>
                                        <TableCell className="text-end">
                                            <div className="flex justify-end gap-1">
                                                {p.has_receipt && p.receipt_url && (
                                                    <Button asChild size="sm" variant="outline" className="h-7 text-xs">
                                                        <a href={p.receipt_url} target="_blank" rel="noreferrer">
                                                            <ImageIcon className="me-1 size-3.5" />
                                                            {isAr ? 'الإيصال' : 'Receipt'}
                                                        </a>
                                                    </Button>
                                                )}
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    className="size-7 text-rose-600"
                                                    onClick={() => router.delete(`/finance/expense-payments/${p.id}`, { preserveScroll: true })}
                                                >
                                                    <Trash2 className="size-3.5" />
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

            {/* Record One-Time Expense Modal */}
            <FormDialog
                open={oneTimeOpen}
                onOpenChange={setOneTimeOpen}
                title={isAr ? 'تسجيل مصروف يومي / لمرة واحدة' : 'Record One-Time Expense'}
                processing={oneTimeForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    oneTimeForm.post('/finance/expenses/one-time', {
                        forceFormData: true,
                        onSuccess: () => {
                            oneTimeForm.reset();
                            setOneTimeOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label className="text-xs">{isAr ? 'وصف المصروف' : 'Expense Title'}</Label>
                        <Input value={oneTimeForm.data.title} onChange={(e) => oneTimeForm.setData('title', e.target.value)} required />
                    </div>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? 'التصنيف (حر)' : 'Category (Dynamic)'}</Label>
                            <Input value={oneTimeForm.data.category} onChange={(e) => oneTimeForm.setData('category', e.target.value)} required />
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? `المبلغ (${currencyCode})` : `Amount (${currencyCode})`}</Label>
                            <Input type="number" min="0.01" step="0.01" dir="ltr" value={oneTimeForm.data.amount_paid} onChange={(e) => oneTimeForm.setData('amount_paid', e.target.value)} required />
                        </div>
                    </div>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? 'طريقة الدفع' : 'Payment Method'}</Label>
                            <select className={SELECT_CLASS} value={oneTimeForm.data.payment_method} onChange={(e) => oneTimeForm.setData('payment_method', e.target.value)}>
                                <option value="cash">{isAr ? 'نقدي (كاش)' : 'Cash'}</option>
                                <option value="bank_transfer">{isAr ? 'تحويل بنكي' : 'Bank Transfer'}</option>
                                <option value="card">{isAr ? 'بطاقة' : 'Card'}</option>
                                <option value="cheque">{isAr ? 'شيك' : 'Cheque'}</option>
                            </select>
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'صورة الإيصال (اختياري)' : 'Receipt Photo (Optional)'}</Label>
                            <Input type="file" accept="image/*" onChange={(e) => oneTimeForm.setData('receipt_photo', e.target.files?.[0] ?? null)} />
                        </div>
                    </div>
                </div>
            </FormDialog>

            {/* Add Recurring Expense Modal */}
            <FormDialog
                open={recurringOpen}
                onOpenChange={setRecurringOpen}
                title={isAr ? 'إضافة مصروف متكرر (شهري / سنوي)' : 'Add Recurring Expense'}
                processing={recurringForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    recurringForm.post('/finance/expenses/recurring', {
                        onSuccess: () => {
                            recurringForm.reset();
                            setRecurringOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label className="text-xs">{isAr ? 'اسم البند' : 'Expense Title'}</Label>
                        <Input value={recurringForm.data.title} onChange={(e) => recurringForm.setData('title', e.target.value)} required />
                    </div>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? 'التصنيف' : 'Category'}</Label>
                            <Input value={recurringForm.data.category} onChange={(e) => recurringForm.setData('category', e.target.value)} required />
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'التكرار' : 'Frequency'}</Label>
                            <select className={SELECT_CLASS} value={recurringForm.data.frequency} onChange={(e) => recurringForm.setData('frequency', e.target.value as 'monthly' | 'annual')}>
                                <option value="monthly">{isAr ? 'شهري' : 'Monthly'}</option>
                                <option value="annual">{isAr ? 'سنوي' : 'Annual'}</option>
                            </select>
                        </div>
                    </div>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? `القيمة التقديرية (${currencyCode})` : `Default Amount (${currencyCode})`}</Label>
                            <Input type="number" min="0" step="0.01" dir="ltr" value={recurringForm.data.default_amount} onChange={(e) => recurringForm.setData('default_amount', e.target.value)} required />
                        </div>
                        <div>
                            <Label className="text-xs">{recurringForm.data.frequency === 'monthly' ? (isAr ? 'يوم الاستحقاق بالشهر' : 'Due Day of Month') : (isAr ? 'شهر الاستحقاق' : 'Due Month')}</Label>
                            {recurringForm.data.frequency === 'monthly' ? (
                                <Input type="number" min="1" max="31" dir="ltr" value={recurringForm.data.due_day_of_month} onChange={(e) => recurringForm.setData('due_day_of_month', e.target.value)} />
                            ) : (
                                <Input type="number" min="1" max="12" dir="ltr" value={recurringForm.data.due_month} onChange={(e) => recurringForm.setData('due_month', e.target.value)} />
                            )}
                        </div>
                    </div>
                </div>
            </FormDialog>

            {/* Mark Recurring Expense as Paid Modal */}
            <FormDialog
                open={Boolean(markPaidItem)}
                onOpenChange={(open) => { if (!open) setMarkPaidItem(null); }}
                title={isAr ? `تأكيد دفع: ${markPaidItem?.title ?? ''}` : `Mark Paid: ${markPaidItem?.title ?? ''}`}
                processing={payForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!markPaidItem) return;
                    payForm.post(`/finance/expenses/${markPaidItem.id}/mark-paid`, {
                        forceFormData: true,
                        onSuccess: () => setMarkPaidItem(null),
                    });
                }}
            >
                <div className="space-y-3">
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? `المبلغ الفعلي المدفوع (${currencyCode})` : `Actual Amount Paid (${currencyCode})`}</Label>
                            <Input type="number" min="0.01" step="0.01" dir="ltr" value={payForm.data.amount_paid} onChange={(e) => payForm.setData('amount_paid', e.target.value)} required />
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'طريقة الدفع' : 'Payment Method'}</Label>
                            <select className={SELECT_CLASS} value={payForm.data.payment_method} onChange={(e) => payForm.setData('payment_method', e.target.value)}>
                                <option value="cash">{isAr ? 'نقدي (كاش)' : 'Cash'}</option>
                                <option value="bank_transfer">{isAr ? 'تحويل بنكي' : 'Bank Transfer'}</option>
                                <option value="card">{isAr ? 'بطاقة' : 'Card'}</option>
                                <option value="cheque">{isAr ? 'شيك' : 'Cheque'}</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <Label className="text-xs">{isAr ? 'صورة الفاتورة / الإيصال (اختياري)' : 'Bill / Receipt Photo (Optional)'}</Label>
                        <Input type="file" accept="image/*" onChange={(e) => payForm.setData('receipt_photo', e.target.files?.[0] ?? null)} />
                    </div>
                </div>
            </FormDialog>
        </div>
    );
}
