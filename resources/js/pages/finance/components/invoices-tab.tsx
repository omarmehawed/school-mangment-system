import { router, useForm } from '@inertiajs/react';
import { Ban, FileText, Percent, Plus, Sparkles } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useLocale } from '@/lib/i18n';
import type {
    ChargeRow,
    FinanceLookups,
    InstallmentPlanRow,
    InvoiceRow,
    Paginated,
} from '../types';
import { studentDisplayName } from '../types';
import { AssignFeesDialog } from './assign-fees-dialog';
import { StudentPicker } from './student-picker';

type Props = {
    charges: Paginated<ChargeRow>;
    invoices: Paginated<InvoiceRow>;
    installmentPlans: Paginated<InstallmentPlanRow>;
    lookups: FinanceLookups;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export function InvoicesTab({ charges, invoices, installmentPlans, lookups }: Props) {
    const { t, locale, localization } = useLocale();
    const isAr = locale === 'ar';
    const defaultCurrency = lookups.default_currency ?? localization?.currency_code ?? 'EGP';

    const [assignOpen, setAssignOpen] = useState(false);
    const [chargeOpen, setChargeOpen] = useState(false);
    const [invoiceOpen, setInvoiceOpen] = useState(false);
    const [planOpen, setPlanOpen] = useState(false);
    const [applyDiscountTarget, setApplyDiscountTarget] = useState<ChargeRow | null>(null);
    const [cancelChargeTarget, setCancelChargeTarget] = useState<ChargeRow | null>(null);
    const [voidInvoiceTarget, setVoidInvoiceTarget] = useState<InvoiceRow | null>(null);

    const chargeForm = useForm({
        student_id: String(lookups.students[0]?.id ?? ''),
        academic_year_id: String(lookups.academic_years[0]?.id ?? ''),
        branch_id: String(lookups.branches[0]?.id ?? ''),
        billable_item_id: String(lookups.billable_items[0]?.id ?? ''),
        quantity: '1',
        unit_amount: '',
        currency_code: defaultCurrency,
        due_date: '',
    });

    const invoiceForm = useForm({
        branch_id: String(lookups.branches[0]?.id ?? ''),
        academic_year_id: String(lookups.academic_years[0]?.id ?? ''),
        student_id: String(lookups.students[0]?.id ?? ''),
        charge_ids: [] as number[],
        due_date: '',
        notes: '',
    });

    const planForm = useForm({
        student_id: '',
        academic_year_id: String(
            lookups.academic_years.find((y) => y.is_current)?.id ?? lookups.academic_years[0]?.id ?? '',
        ),
        name_en: '',
        name_ar: '',
        total_planned_amount: '',
        installment_count: '3',
        first_due_date: new Date().toISOString().slice(0, 10),
        interval_days: '30',
    });

    const handlePlanStudentChange = (studentId: string) => {
        planForm.setData('student_id', studentId);
        const stu = lookups.students.find((s) => String(s.id) === studentId);
        if (stu?.outstanding_balance && Number.parseFloat(stu.outstanding_balance) > 0) {
            planForm.setData('total_planned_amount', stu.outstanding_balance);
        }
    };

    const applyDiscountForm = useForm({
        discount_id: String(lookups.discounts[0]?.id ?? ''),
        reason: '',
    });

    const toggleChargeForInvoice = (id: number) => {
        const current = invoiceForm.data.charge_ids;
        invoiceForm.setData(
            'charge_ids',
            current.includes(id) ? current.filter((c) => c !== id) : [...current, id],
        );
    };

    return (
        <div className="space-y-6">
            {lookups.billable_items.length === 0 && (
                <div className="flex flex-col gap-2 rounded-xl border border-sky-200 bg-sky-50/80 p-4 text-sm text-sky-950 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p className="font-semibold">
                            {isAr ? 'الخطوة الأولى: إعداد المصروفات وقوائم الأسعار' : 'Step 1 First: Set Up Fee Items & Price Lists'}
                        </p>
                        <p className="text-xs text-sky-900/80">
                            {isAr
                                ? 'قبل إسناد مصروفات أو إصدار فواتير للطلاب، أنشئ فئة وبند مصروفات في تبويب "إعداد المصروفات".'
                                : 'Before billing students or creating installment plans, create at least one Fee Item and Price List in Step 1 (Fee Setup).'}
                        </p>
                    </div>
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => router.get('/finance', { tab: 'catalog' }, { preserveState: true })}
                    >
                        {isAr ? 'الانتقال لإعداد المصروفات' : 'Go to Fee Setup'}
                    </Button>
                </div>
            )}

            <div className="flex flex-wrap items-center gap-2">
                <Button size="sm" onClick={() => setAssignOpen(true)} data-test="assign-fees-unified-btn">
                    <Sparkles className="me-1.5 size-4" />
                    {isAr ? 'إسناد مصروفات وإصدار فاتورة' : 'Assign Fees & Generate Invoice'}
                </Button>
                <Button size="sm" variant="outline" onClick={() => setPlanOpen(true)}>
                    <Plus className="me-1.5 size-4" />
                    {isAr ? 'إنشاء خطة تقسيط' : 'Create Installment Plan'}
                </Button>
            </div>

            <AssignFeesDialog
                open={assignOpen}
                onOpenChange={setAssignOpen}
                lookups={lookups}
                defaultCurrency={defaultCurrency}
                isAr={isAr}
            />

            {/* Invoices */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('finance.billing.invoices')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="rounded-md border overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('finance.billing.invoice_number')}</TableHead>
                                    <TableHead>{t('finance.common.student')}</TableHead>
                                    <TableHead>{t('finance.common.total')}</TableHead>
                                    <TableHead>{t('finance.common.balance')}</TableHead>
                                    <TableHead>{t('finance.common.status')}</TableHead>
                                    <TableHead className="text-end">{t('finance.common.actions')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {invoices.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={6} className="py-6 text-center text-muted-foreground">
                                            {t('finance.common.no_records')}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    invoices.data.map((inv) => (
                                        <TableRow key={inv.id}>
                                            <TableCell className="font-mono text-xs">{inv.invoice_number}</TableCell>
                                            <TableCell>{studentDisplayName(inv.student, isAr)}</TableCell>
                                            <TableCell>
                                                {inv.total_amount} {inv.currency_code}
                                            </TableCell>
                                            <TableCell>{inv.balance_amount}</TableCell>
                                            <TableCell>
                                                <Badge variant={inv.status === 'paid' ? 'default' : 'secondary'}>
                                                    {inv.status}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-end space-x-2">
                                                <Button size="sm" variant="outline" asChild>
                                                    <a
                                                        href={`/finance/invoices/${inv.id}/invoice.pdf`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                    >
                                                        <FileText className="me-1 size-3.5" />
                                                        {t('finance.billing.download_pdf')}
                                                    </a>
                                                </Button>
                                                {inv.status !== 'void' && inv.status !== 'paid' && (
                                                    <Button
                                                        size="sm"
                                                        variant="destructive"
                                                        onClick={() => setVoidInvoiceTarget(inv)}
                                                    >
                                                        <Ban className="me-1 size-3.5" />
                                                        {t('finance.billing.void_invoice')}
                                                    </Button>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            {/* Charges */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('finance.billing.charges')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="rounded-md border overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('finance.billing.charge_number')}</TableHead>
                                    <TableHead>{t('finance.common.student')}</TableHead>
                                    <TableHead>{t('finance.catalog.billable_item')}</TableHead>
                                    <TableHead>{t('finance.common.amount')}</TableHead>
                                    <TableHead>{t('finance.common.balance')}</TableHead>
                                    <TableHead>{t('finance.common.status')}</TableHead>
                                    <TableHead className="text-end">{t('finance.common.actions')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {charges.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={7} className="py-6 text-center text-muted-foreground">
                                            {t('finance.common.no_records')}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    charges.data.map((ch) => (
                                        <TableRow key={ch.id}>
                                            <TableCell className="font-mono text-xs">{ch.charge_number}</TableCell>
                                            <TableCell>{studentDisplayName(ch.student, isAr)}</TableCell>
                                            <TableCell>
                                                {isAr
                                                    ? ch.description_ar_snapshot || ch.billable_item?.name_ar || '—'
                                                    : ch.description_en_snapshot || ch.billable_item?.name_en || '—'}
                                            </TableCell>
                                            <TableCell>
                                                {ch.net_amount} {ch.currency_code}
                                            </TableCell>
                                            <TableCell>{ch.balance_amount}</TableCell>
                                            <TableCell>
                                                <Badge variant={ch.status === 'paid' ? 'default' : 'secondary'}>
                                                    {ch.status}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-end space-x-2">
                                                {ch.status !== 'cancelled' && ch.status !== 'paid' && (
                                                    <>
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() => setApplyDiscountTarget(ch)}
                                                        >
                                                            <Percent className="me-1 size-3.5" />
                                                            {t('finance.discounts.apply')}
                                                        </Button>
                                                        <Button
                                                            size="sm"
                                                            variant="destructive"
                                                            onClick={() => setCancelChargeTarget(ch)}
                                                        >
                                                            <Ban className="me-1 size-3.5" />
                                                            {t('finance.billing.cancel_charge')}
                                                        </Button>
                                                    </>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            {/* Installment Plans */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('finance.billing.installment_plans')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="rounded-md border overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('finance.common.name')}</TableHead>
                                    <TableHead>{t('finance.common.student')}</TableHead>
                                    <TableHead>{t('finance.common.total')}</TableHead>
                                    <TableHead>{t('finance.billing.installment_count')}</TableHead>
                                    <TableHead>{t('finance.common.status')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {installmentPlans.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={5} className="py-6 text-center text-muted-foreground">
                                            {t('finance.common.no_records')}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    installmentPlans.data.map((plan) => (
                                        <TableRow key={plan.id}>
                                            <TableCell>{isAr ? plan.name_ar : plan.name_en}</TableCell>
                                            <TableCell>
                                                {studentDisplayName(plan.financial_account?.student, isAr)}
                                            </TableCell>
                                            <TableCell>{plan.total_planned_amount}</TableCell>
                                            <TableCell>{plan.installment_count}</TableCell>
                                            <TableCell>
                                                <Badge variant="secondary">{plan.status}</Badge>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            {/* Create Charge FormDialog */}
            <FormDialog
                open={chargeOpen}
                onOpenChange={setChargeOpen}
                title={t('finance.billing.create_charge')}
                processing={chargeForm.processing}
                isDirty={chargeForm.isDirty}
                onReset={() => chargeForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    chargeForm.post('/finance/charges', {
                        preserveScroll: true,
                        onSuccess: () => {
                            chargeForm.reset();
                            setChargeOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label>{t('finance.common.student')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={chargeForm.data.student_id}
                            onChange={(e) => chargeForm.setData('student_id', e.target.value)}
                            required
                        >
                            {lookups.students.map((s) => (
                                <option key={s.id} value={s.id}>
                                    {studentDisplayName(s, isAr)}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <Label>{t('finance.common.branch')}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={chargeForm.data.branch_id}
                                onChange={(e) => chargeForm.setData('branch_id', e.target.value)}
                                required
                            >
                                {lookups.branches.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {isAr ? b.name_ar : b.name_en}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <Label>{t('finance.common.academic_year')}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={chargeForm.data.academic_year_id}
                                onChange={(e) => chargeForm.setData('academic_year_id', e.target.value)}
                                required
                            >
                                {lookups.academic_years.map((y) => (
                                    <option key={y.id} value={y.id}>
                                        {isAr ? y.name_ar : y.name_en}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>
                    <div>
                        <Label>{t('finance.catalog.billable_item')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={chargeForm.data.billable_item_id}
                            onChange={(e) => chargeForm.setData('billable_item_id', e.target.value)}
                            required
                        >
                            {lookups.billable_items.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.code} — {isAr ? item.name_ar : item.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid grid-cols-3 gap-3">
                        <div>
                            <Label>{t('finance.billing.quantity')}</Label>
                            <Input
                                type="number"
                                min="1"
                                value={chargeForm.data.quantity}
                                onChange={(e) => chargeForm.setData('quantity', e.target.value)}
                            />
                        </div>
                        <div>
                            <Label>{t('finance.common.amount')}</Label>
                            <Input
                                type="number"
                                step="0.01"
                                min="0"
                                value={chargeForm.data.unit_amount}
                                onChange={(e) => chargeForm.setData('unit_amount', e.target.value)}
                            />
                        </div>
                        <div>
                            <Label>{t('finance.billing.due_date')}</Label>
                            <Input
                                type="date"
                                value={chargeForm.data.due_date}
                                onChange={(e) => chargeForm.setData('due_date', e.target.value)}
                            />
                        </div>
                    </div>
                </div>
            </FormDialog>

            {/* Create Invoice FormDialog */}
            <FormDialog
                open={invoiceOpen}
                onOpenChange={setInvoiceOpen}
                title={t('finance.billing.create_invoice')}
                processing={invoiceForm.processing}
                isDirty={invoiceForm.isDirty}
                onReset={() => invoiceForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    invoiceForm.post('/finance/invoices', {
                        preserveScroll: true,
                        onSuccess: () => {
                            invoiceForm.reset();
                            setInvoiceOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <Label>{t('finance.common.branch')}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={invoiceForm.data.branch_id}
                                onChange={(e) => invoiceForm.setData('branch_id', e.target.value)}
                                required
                            >
                                {lookups.branches.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {isAr ? b.name_ar : b.name_en}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <Label>{t('finance.common.academic_year')}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={invoiceForm.data.academic_year_id}
                                onChange={(e) => invoiceForm.setData('academic_year_id', e.target.value)}
                                required
                            >
                                {lookups.academic_years.map((y) => (
                                    <option key={y.id} value={y.id}>
                                        {isAr ? y.name_ar : y.name_en}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>
                    <div>
                        <Label>{t('finance.billing.select_charges')}</Label>
                        <div className="max-h-40 space-y-1 overflow-y-auto rounded-md border p-2">
                            {charges.data.map((ch) => (
                                <label key={ch.id} className="flex items-center gap-2 text-xs">
                                    <input
                                        type="checkbox"
                                        checked={invoiceForm.data.charge_ids.includes(ch.id)}
                                        onChange={() => toggleChargeForInvoice(ch.id)}
                                    />
                                    <span className="font-mono">{ch.charge_number}</span>
                                    <span>
                                        ({ch.net_amount} {ch.currency_code})
                                    </span>
                                </label>
                            ))}
                        </div>
                    </div>
                    <div>
                        <Label>{t('finance.billing.due_date')}</Label>
                        <Input
                            type="date"
                            value={invoiceForm.data.due_date}
                            onChange={(e) => invoiceForm.setData('due_date', e.target.value)}
                        />
                    </div>
                </div>
            </FormDialog>

            {/* Create Installment Plan FormDialog */}
            <FormDialog
                open={planOpen}
                onOpenChange={setPlanOpen}
                title={t('finance.billing.create_installment_plan')}
                processing={planForm.processing}
                isDirty={planForm.isDirty}
                onReset={() => planForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    planForm.post('/finance/installment-plans', {
                        preserveScroll: true,
                        onSuccess: () => {
                            planForm.reset();
                            setPlanOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    {Object.keys(planForm.errors).length > 0 && (
                        <div className="rounded-md border border-destructive/30 bg-destructive/10 p-2.5 text-xs text-destructive">
                            {Object.values(planForm.errors).join(' ')}
                        </div>
                    )}
                    <div>
                        <Label className="mb-1 block">{isAr ? 'الطالب' : 'Student'}</Label>
                        <StudentPicker
                            students={lookups.students}
                            value={planForm.data.student_id}
                            onChange={handlePlanStudentChange}
                            isAr={isAr}
                            required
                        />
                    </div>
                    <div>
                        <Label>{t('finance.common.academic_year')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={planForm.data.academic_year_id}
                            onChange={(e) => planForm.setData('academic_year_id', e.target.value)}
                            required
                        >
                            {lookups.academic_years.map((y) => (
                                <option key={y.id} value={y.id}>
                                    {isAr ? y.name_ar : y.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label>{isAr ? 'اسم الخطة (اختياري)' : 'Plan Name (Optional)'}</Label>
                        <Input
                            placeholder={isAr ? 'خطة تقسيط' : 'Installment Plan'}
                            value={isAr ? planForm.data.name_ar : planForm.data.name_en}
                            onChange={(e) =>
                                isAr
                                    ? planForm.setData('name_ar', e.target.value)
                                    : planForm.setData('name_en', e.target.value)
                            }
                        />
                    </div>
                    <div className="grid grid-cols-3 gap-3">
                        <div>
                            <Label>{t('finance.common.total')} ({defaultCurrency})</Label>
                            <Input
                                type="number"
                                step="0.01"
                                min="0.01"
                                dir="ltr"
                                value={planForm.data.total_planned_amount}
                                onChange={(e) => planForm.setData('total_planned_amount', e.target.value)}
                                required
                            />
                        </div>
                        <div>
                            <Label>{t('finance.billing.installment_count')}</Label>
                            <Input
                                type="number"
                                min="1"
                                max="24"
                                value={planForm.data.installment_count}
                                onChange={(e) => planForm.setData('installment_count', e.target.value)}
                                required
                            />
                        </div>
                        <div>
                            <Label>{t('finance.billing.first_due_date')}</Label>
                            <Input
                                type="date"
                                value={planForm.data.first_due_date}
                                onChange={(e) => planForm.setData('first_due_date', e.target.value)}
                                required
                            />
                        </div>
                    </div>
                </div>
            </FormDialog>

            {/* Apply Discount to Charge FormDialog */}
            <FormDialog
                open={applyDiscountTarget !== null}
                onOpenChange={(open) => !open && setApplyDiscountTarget(null)}
                title={t('finance.discounts.apply')}
                processing={applyDiscountForm.processing}
                isDirty={applyDiscountForm.isDirty}
                onReset={() => applyDiscountForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!applyDiscountTarget) {
                        return;
                    }
                    applyDiscountForm.post(`/finance/charges/${applyDiscountTarget.id}/discounts`, {
                        preserveScroll: true,
                        onSuccess: () => {
                            applyDiscountForm.reset();
                            setApplyDiscountTarget(null);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label>{t('finance.discounts.rule')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={applyDiscountForm.data.discount_id}
                            onChange={(e) => applyDiscountForm.setData('discount_id', e.target.value)}
                            required
                        >
                            {lookups.discounts.map((d) => (
                                <option key={d.id} value={d.id}>
                                    {d.code} — {isAr ? d.name_ar : d.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label>{t('finance.refunds.reason')}</Label>
                        <Input
                            value={applyDiscountForm.data.reason}
                            onChange={(e) => applyDiscountForm.setData('reason', e.target.value)}
                        />
                    </div>
                </div>
            </FormDialog>

            {/* Cancel Charge ConfirmDialog */}
            <ConfirmDialog
                open={cancelChargeTarget !== null}
                onOpenChange={(open) => !open && setCancelChargeTarget(null)}
                title={t('finance.billing.cancel_charge_title')}
                description={t('finance.billing.cancel_charge_desc')}
                destructive
                onConfirm={() => {
                    if (!cancelChargeTarget) {
                        return;
                    }
                    router.post(
                        `/finance/charges/${cancelChargeTarget.id}/cancel`,
                        {},
                        {
                            preserveScroll: true,
                            onFinish: () => setCancelChargeTarget(null),
                        },
                    );
                }}
            />

            {/* Void Invoice ConfirmDialog */}
            <ConfirmDialog
                open={voidInvoiceTarget !== null}
                onOpenChange={(open) => !open && setVoidInvoiceTarget(null)}
                title={t('finance.billing.void_invoice_title')}
                description={t('finance.billing.void_invoice_desc')}
                destructive
                onConfirm={() => {
                    if (!voidInvoiceTarget) {
                        return;
                    }
                    router.post(
                        `/finance/invoices/${voidInvoiceTarget.id}/void`,
                        {},
                        {
                            preserveScroll: true,
                            onFinish: () => setVoidInvoiceTarget(null),
                        },
                    );
                }}
            />
        </div>
    );
}
