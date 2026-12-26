import { router, useForm, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    Banknote,
    Camera,
    Check,
    CheckCircle2,
    CreditCard,
    FileText,
    FlaskConical,
    Image as ImageIcon,
    Lock,
    Plus,
    RefreshCw,
    Split,
    Wallet,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { AuditAttribution } from '@/components/shared/audit-attribution';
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
    CashDrawerSessionRow,
    ChargeRow,
    FinanceLookups,
    Paginated,
    PaymentTransactionRow,
} from '../types';
import { studentDisplayName } from '../types';
import { StudentPicker } from './student-picker';

type DailyClosingSummary = {
    date: string;
    currency_code: string;
    cash: { total: string; count: number };
    pos_visa: { total: string; count: number };
    online: { total: string; count: number };
    grand_total: string;
    total_count: number;
};

type Props = {
    payments: Paginated<PaymentTransactionRow>;
    cashDrawers: CashDrawerSessionRow[];
    charges: Paginated<ChargeRow>;
    lookups: FinanceLookups;
    dailyClosing?: DailyClosingSummary;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

function csrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

export function PaymentsTab({ payments, cashDrawers, charges, lookups, dailyClosing }: Props) {
    const { t, locale, localization } = useLocale();
    const isAr = locale === 'ar';
    const defaultCurrency = lookups.default_currency ?? localization?.currency_code ?? 'EGP';
    const openDrawer = cashDrawers.find((d) => d.status === 'open') ?? null;
    const pageProps = usePage<{ flash?: { last_receipt_url?: string; last_payment_reference?: string } }>().props;
    const lastReceiptUrl = pageProps.flash?.last_receipt_url ?? null;
    const lastPaymentRef = pageProps.flash?.last_payment_reference ?? null;

    const [manualOpen, setManualOpen] = useState(false);
    const [posPreviewUrl, setPosPreviewUrl] = useState<string | null>(null);
    const [drawerOpen, setDrawerOpen] = useState(false);
    const [sandboxOpen, setSandboxOpen] = useState(false);
    const [allocateTarget, setAllocateTarget] = useState<PaymentTransactionRow | null>(null);
    const [closeDrawerTarget, setCloseDrawerTarget] = useState<CashDrawerSessionRow | null>(null);

    const [simTxId, setSimTxId] = useState<string>(String(payments.data[0]?.id ?? ''));
    const [simScenario, setSimScenario] = useState<string>(lookups.sandbox_scenarios[0] ?? 'success');
    const [simResult, setSimResult] = useState<string | null>(null);
    const [simLoading, setSimLoading] = useState(false);

    const manualForm = useForm<{
        student_id: string;
        branch_id: string;
        channel: 'cash_at_school' | 'pos_visa_at_school';
        amount: string;
        pos_receipt_photo: File | null;
        pos_reference_number: string;
    }>({
        student_id: '',
        branch_id: String(lookups.branches[0]?.id ?? ''),
        channel: 'cash_at_school',
        amount: '',
        pos_receipt_photo: null,
        pos_reference_number: '',
    });

    const selectedStudent = lookups.students.find((s) => String(s.id) === manualForm.data.student_id) ?? null;

    const handleStudentPick = (studentId: string) => {
        manualForm.setData('student_id', studentId);
        const stu = lookups.students.find((s) => String(s.id) === studentId);
        if (stu?.outstanding_balance && Number.parseFloat(stu.outstanding_balance) > 0) {
            manualForm.setData('amount', stu.outstanding_balance);
        }
    };

    const handlePosFileChange = (file: File | null) => {
        manualForm.setData('pos_receipt_photo', file);
        if (posPreviewUrl) URL.revokeObjectURL(posPreviewUrl);
        setPosPreviewUrl(file ? URL.createObjectURL(file) : null);
    };

    const drawerForm = useForm({
        branch_id: String(lookups.branches[0]?.id ?? ''),
        opening_float: '0.00',
        currency_code: defaultCurrency,
    });

    const sandboxForm = useForm({
        branch_id: String(lookups.branches[0]?.id ?? ''),
        payment_method_id: String(lookups.payment_methods[0]?.id ?? ''),
        amount: '100.00',
        currency_code: defaultCurrency,
        scenario: lookups.sandbox_scenarios[0] ?? 'success',
    });

    const allocateForm = useForm({
        charge_id: String(charges.data[0]?.id ?? ''),
        amount: '',
    });

    const handleSandboxInitiate = async (e: React.FormEvent) => {
        e.preventDefault();
        setSimLoading(true);
        try {
            const res = await fetch('/finance/sandbox/initiate', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify(sandboxForm.data),
            });
            const json = await res.json();
            setSimResult(JSON.stringify(json));
            setSandboxOpen(false);
            router.reload({ only: ['payments', 'metrics'] });
        } finally {
            setSimLoading(false);
        }
    };

    const handleSimulateWebhook = async () => {
        if (!simTxId) {
            return;
        }
        setSimLoading(true);
        try {
            const res = await fetch(`/finance/sandbox/${simTxId}/simulate-webhook`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify({ scenario: simScenario }),
            });
            const json = await res.json();
            setSimResult(JSON.stringify(json));
            router.reload({ only: ['payments', 'metrics'] });
        } finally {
            setSimLoading(false);
        }
    };

    return (
        <div className="space-y-6">
            {/* Friendly Cash Drawer Shift Status Banner */}
            {!openDrawer ? (
                <div
                    className="flex flex-col gap-3 rounded-xl border border-amber-300 bg-amber-50/80 p-4 sm:flex-row sm:items-center sm:justify-between"
                    data-test="cash-drawer-closed-banner"
                >
                    <div className="flex items-start gap-3">
                        <AlertTriangle className="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
                        <div className="space-y-0.5">
                            <p className="text-sm font-semibold text-amber-950">
                                {isAr ? 'لا توجد وردية خزنة مفتوحة حالياً' : 'No Cash Drawer Shift Is Currently Open'}
                            </p>
                            <p className="text-xs text-amber-900/80">
                                {isAr
                                    ? 'افتح وردية خزنة بنقرة واحدة قبل تحصيل أي دفعة نقدية لتسجيلها بسلاسة دون أخطاء.'
                                    : 'Open a Cash Drawer shift in one click before recording cash payments so they post cleanly without validation errors.'}
                            </p>
                        </div>
                    </div>
                    <Button size="sm" onClick={() => setDrawerOpen(true)} className="shrink-0">
                        <Wallet className="me-1.5 size-4" />
                        {isAr ? 'فتح وردية الخزنة' : 'Open Cash Drawer'}
                    </Button>
                </div>
            ) : (
                <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                    <span className="inline-flex items-center gap-2 font-medium">
                        <CheckCircle2 className="h-4 w-4 text-emerald-600" />
                        {isAr
                            ? `وردية الخزنة مفتوحة (#${openDrawer.id}) — جاهز لتحصيل الدفعات النقدية`
                            : `Cash Drawer Open (#${openDrawer.id}) — ready to collect cash payments`}
                    </span>
                </div>
            )}

            {/* Instant Post-Payment 1-Click PDF Receipt Banner */}
            {lastReceiptUrl && (
                <div
                    className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-950"
                    data-test="post-payment-receipt-banner"
                >
                    <div className="flex items-center gap-2 font-medium">
                        <CheckCircle2 className="size-5 text-emerald-600" />
                        <span>
                            {isAr
                                ? `تم تحصيل الدفعة بنجاح (${lastPaymentRef ?? ''}) — يمكنك طباعة الإيصال الآن.`
                                : `Payment recorded (${lastPaymentRef ?? ''}) — your branded PDF receipt is ready.`}
                        </span>
                    </div>
                    <Button size="sm" asChild>
                        <a href={lastReceiptUrl} target="_blank" rel="noreferrer">
                            <FileText className="me-1.5 size-4" />
                            {isAr ? 'تحميل / طباعة إيصال PDF' : 'Download / Print PDF Receipt'}
                        </a>
                    </Button>
                </div>
            )}

            <div className="flex flex-wrap items-center gap-2">
                <Button size="sm" onClick={() => setManualOpen(true)} data-test="collect-desk-payment-btn">
                    <Plus className="me-1.5 size-4" />
                    {isAr ? 'تحصيل دفعة جديدة (كاش / فيزا POS)' : 'Collect Payment (Cash / POS Visa)'}
                </Button>
                <Button size="sm" variant="outline" onClick={() => setDrawerOpen(true)}>
                    <Wallet className="me-1.5 size-4" />
                    {isAr ? 'إدارة وردية الخزنة' : t('finance.payments.open_drawer')}
                </Button>
            </div>

            {/* Daily Cashier Closing Summary (3 Channels Separated) */}
            {dailyClosing && (
                <Card className="border-primary/20 bg-muted/10" data-test="daily-closing-card">
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2 pb-2">
                        <div>
                            <CardTitle className="text-sm font-bold">
                                {isAr ? `ملخص الإغلاق اليومي للتحصيل (${dailyClosing.date})` : `Daily Cashier Closing Summary (${dailyClosing.date})`}
                            </CardTitle>
                            <p className="text-xs text-muted-foreground">
                                {isAr
                                    ? 'فصل تلقائي بين الكاش في الخزنة وفيزا ماكينة POS والدفع الإلكتروني.'
                                    : 'Separate daily totals for Physical Cash in Drawer, School POS Visa, and Online Gateway.'}
                            </p>
                        </div>
                        <Button size="sm" variant="outline" asChild>
                            <a href={`/finance/reports/daily-closing.pdf?date=${dailyClosing.date}`} target="_blank" rel="noreferrer">
                                <FileText className="me-1.5 size-4" />
                                {isAr ? 'طباعة تقرير الإغلاق اليومي PDF' : 'Print Daily Closing PDF'}
                            </a>
                        </Button>
                    </CardHeader>
                    <CardContent className="grid gap-3 sm:grid-cols-4">
                        <div className="rounded-lg border bg-background p-3">
                            <p className="text-[11px] text-muted-foreground">{isAr ? 'النقدي بالخزنة (كاش)' : 'Physical Cash in Drawer'}</p>
                            <p className="mt-0.5 text-lg font-bold" dir="ltr">
                                {dailyClosing.cash.total} {dailyClosing.currency_code}
                            </p>
                            <p className="text-[11px] text-muted-foreground">
                                {dailyClosing.cash.count} {isAr ? 'عملية' : 'tx'}
                            </p>
                        </div>
                        <div className="rounded-lg border bg-background p-3">
                            <p className="text-[11px] text-muted-foreground">{isAr ? 'فيزا ماكينة POS' : 'School POS Visa'}</p>
                            <p className="mt-0.5 text-lg font-bold text-sky-700" dir="ltr">
                                {dailyClosing.pos_visa.total} {dailyClosing.currency_code}
                            </p>
                            <p className="text-[11px] text-muted-foreground">
                                {dailyClosing.pos_visa.count} {isAr ? 'عملية' : 'tx'}
                            </p>
                        </div>
                        <div className="rounded-lg border bg-background p-3">
                            <p className="text-[11px] text-muted-foreground">{isAr ? 'الدفع الإلكتروني' : 'Online Gateway'}</p>
                            <p className="mt-0.5 text-lg font-bold text-emerald-700" dir="ltr">
                                {dailyClosing.online.total} {dailyClosing.currency_code}
                            </p>
                            <p className="text-[11px] text-muted-foreground">
                                {dailyClosing.online.count} {isAr ? 'عملية' : 'tx'}
                            </p>
                        </div>
                        <div className="rounded-lg border border-primary/25 bg-primary/5 p-3">
                            <p className="text-[11px] font-medium text-primary">{isAr ? 'الإجمالي اليومي' : 'Grand Daily Total'}</p>
                            <p className="mt-0.5 text-lg font-extrabold text-primary" dir="ltr">
                                {dailyClosing.grand_total} {dailyClosing.currency_code}
                            </p>
                            <p className="text-[11px] text-muted-foreground">
                                {dailyClosing.total_count} {isAr ? 'إجمالي العمليات' : 'total tx'}
                            </p>
                        </div>
                    </CardContent>
                </Card>
            )}

            {/* Payments Ledger */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('finance.payments.title')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="rounded-md border overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('finance.payments.reference')}</TableHead>
                                    <TableHead>{t('finance.common.student')}</TableHead>
                                    <TableHead>{t('finance.payments.method')}</TableHead>
                                    <TableHead>{t('finance.common.amount')}</TableHead>
                                    <TableHead>{t('finance.common.status')}</TableHead>
                                    <TableHead className="text-end">{t('finance.common.actions')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {payments.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={6} className="py-10 text-center">
                                            <div className="mx-auto flex max-w-md flex-col items-center gap-2">
                                                <Wallet className="h-7 w-7 text-muted-foreground/50" />
                                                <p className="text-sm font-medium text-foreground">
                                                    {isAr ? 'لا توجد دفعات مسجلة بعد' : 'No payments recorded yet'}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {isAr
                                                        ? 'ابدأ بفتح وردية الخزنة ثم اضغط "تحصيل دفعة جديدة" لتسجيل أول دفعة وإصدار إيصال سداد PDF.'
                                                        : 'Open a Cash Drawer shift, then click "Collect Payment" to record your first payment and download a PDF receipt.'}
                                                </p>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    payments.data.map((p) => (
                                        <TableRow key={p.id}>
                                            <TableCell>
                                                <div className="font-mono text-xs">{p.reference}</div>
                                                <AuditAttribution
                                                    actor={p.recorder}
                                                    timestamp={p.confirmed_at ?? p.created_at}
                                                    action="recorded"
                                                    className="mt-0.5"
                                                />
                                            </TableCell>
                                            <TableCell>
                                                {studentDisplayName(p.financial_account?.student, isAr)}
                                            </TableCell>
                                            <TableCell>
                                                <div className="text-xs font-medium">
                                                    {p.payment_channel === 'pos_visa_at_school'
                                                        ? isAr ? 'فيزا ماكينة POS بالمدرسة' : 'POS Visa at School'
                                                        : p.payment_channel === 'cash_at_school'
                                                          ? isAr ? 'نقدي (كاش) بالمدرسة' : 'Cash at School'
                                                          : p.payment_method
                                                            ? isAr ? p.payment_method.name_ar : p.payment_method.name_en
                                                            : '—'}
                                                </div>
                                                {p.pos_reference_number && (
                                                    <div className="font-mono text-[11px] text-muted-foreground" dir="ltr">
                                                        POS: {p.pos_reference_number}
                                                    </div>
                                                )}
                                            </TableCell>
                                            <TableCell dir="ltr">
                                                {p.amount} {p.currency_code}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant={p.status === 'succeeded' ? 'default' : 'secondary'}>
                                                    {p.status}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-end">
                                                <div className="flex flex-wrap items-center justify-end gap-1.5">
                                                    {p.pos_receipt_path && (
                                                        <Button size="sm" variant="outline" asChild>
                                                            <a
                                                                href={`/finance/payments/${p.id}/pos-slip`}
                                                                target="_blank"
                                                                rel="noreferrer"
                                                            >
                                                                <ImageIcon className="me-1 size-3.5" />
                                                                {isAr ? 'صورة إيصال POS' : 'View POS Slip'}
                                                            </a>
                                                        </Button>
                                                    )}
                                                    {p.status === 'pending_verification' && (
                                                        <Button
                                                            size="sm"
                                                            onClick={() =>
                                                                router.post(
                                                                    `/finance/payments/${p.id}/verify`,
                                                                    { approve: true },
                                                                    { preserveScroll: true },
                                                                )
                                                            }
                                                        >
                                                            <Check className="me-1 size-3.5" />
                                                            {t('finance.payments.verify')}
                                                        </Button>
                                                    )}
                                                    {p.status === 'succeeded' && (
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() => {
                                                                allocateForm.setData('amount', p.amount);
                                                                setAllocateTarget(p);
                                                            }}
                                                        >
                                                            <Split className="me-1 size-3.5" />
                                                            {t('finance.payments.allocate')}
                                                        </Button>
                                                    )}
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            router.post(
                                                                `/finance/payments/${p.id}/reconcile`,
                                                                {},
                                                                { preserveScroll: true },
                                                            )
                                                        }
                                                    >
                                                        <RefreshCw className="me-1 size-3.5" />
                                                        {t('finance.payments.reconcile')}
                                                    </Button>
                                                    <Button size="sm" variant="default" asChild>
                                                        <a
                                                            href={`/finance/payments/${p.id}/receipt.pdf`}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                        >
                                                            <FileText className="me-1 size-3.5" />
                                                            {isAr ? 'إيصال سداد PDF' : 'PDF Receipt'}
                                                        </a>
                                                    </Button>
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            {/* Cash Drawer Sessions */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('finance.payments.cash_drawers')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="rounded-md border overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('finance.payments.cashier')}</TableHead>
                                    <TableHead>{t('finance.payments.opening_float')}</TableHead>
                                    <TableHead>{t('finance.payments.expected_cash')}</TableHead>
                                    <TableHead>{t('finance.common.status')}</TableHead>
                                    <TableHead className="text-end">{t('finance.common.actions')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {cashDrawers.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={5} className="py-6 text-center text-muted-foreground">
                                            {t('finance.common.no_records')}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    cashDrawers.map((d) => (
                                        <TableRow key={d.id}>
                                            <TableCell>{d.cashier?.name ?? `#${d.cashier_id}`}</TableCell>
                                            <TableCell>
                                                {d.opening_float} {d.currency_code}
                                            </TableCell>
                                            <TableCell>{d.expected_cash_total ?? d.opening_float}</TableCell>
                                            <TableCell>
                                                <Badge variant={d.status === 'open' ? 'default' : 'secondary'}>
                                                    {d.status}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-end">
                                                {d.status === 'open' && (
                                                    <Button
                                                        size="sm"
                                                        variant="destructive"
                                                        onClick={() => setCloseDrawerTarget(d)}
                                                    >
                                                        <Lock className="me-1 size-3.5" />
                                                        {t('finance.payments.close_drawer')}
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

            {/* Fake Sandbox Gateway Webhook Simulator */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('finance.sandbox.title')}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    <div className="grid gap-3 sm:grid-cols-3">
                        <select
                            className={SELECT_CLASS}
                            value={simTxId}
                            onChange={(e) => setSimTxId(e.target.value)}
                        >
                            <option value="">{t('finance.refunds.payment_transaction')}</option>
                            {payments.data.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {p.reference} ({p.status})
                                </option>
                            ))}
                        </select>
                        <select
                            className={SELECT_CLASS}
                            value={simScenario}
                            onChange={(e) => setSimScenario(e.target.value)}
                        >
                            {lookups.sandbox_scenarios.map((sc) => (
                                <option key={sc} value={sc}>
                                    {t(`finance.sandbox.scenarios.${sc}`)}
                                </option>
                            ))}
                        </select>
                        <Button
                            type="button"
                            disabled={simLoading || !simTxId}
                            onClick={handleSimulateWebhook}
                        >
                            <FlaskConical className="me-1.5 size-4" />
                            {t('finance.sandbox.simulate_webhook')}
                        </Button>
                    </div>
                    {simResult && (
                        <pre className="overflow-x-auto rounded-md border bg-muted/40 p-3 text-xs">
                            {simResult}
                        </pre>
                    )}
                </CardContent>
            </Card>

            {/* Streamlined Cashier "Search & Collect" Modal (Strictly Cash at School or POS Visa + Mandatory Slip) */}
            <FormDialog
                open={manualOpen}
                onOpenChange={setManualOpen}
                title={isAr ? 'تحصيل دفعة بالمدرسة' : 'Collect School Desk Payment'}
                processing={manualForm.processing}
                isDirty={manualForm.isDirty}
                onReset={() => {
                    manualForm.reset();
                    handlePosFileChange(null);
                }}
                onSubmit={(e) => {
                    e.preventDefault();
                    manualForm.post('/finance/payments/desk', {
                        forceFormData: true,
                        preserveScroll: true,
                        onSuccess: () => {
                            manualForm.reset();
                            handlePosFileChange(null);
                            setManualOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-4">
                    {Object.keys(manualForm.errors).length > 0 && (
                        <div className="rounded-md border border-destructive/30 bg-destructive/10 p-2.5 text-xs text-destructive">
                            {Object.values(manualForm.errors).join(' ')}
                        </div>
                    )}

                    {/* 1. Instant Student Search */}
                    <div>
                        <Label className="mb-1 block text-xs">{isAr ? 'اختر الطالب' : 'Search & Select Student'}</Label>
                        <StudentPicker
                            students={lookups.students}
                            value={manualForm.data.student_id}
                            onChange={handleStudentPick}
                            isAr={isAr}
                            required
                        />
                        {selectedStudent && (
                            <div className="mt-2 flex items-center justify-between rounded-lg border bg-primary/5 px-3 py-2 text-xs">
                                <span className="text-muted-foreground">
                                    {isAr ? 'الرصيد المستحق الحالي:' : 'Current Unpaid Balance:'}
                                </span>
                                <span className="font-bold text-primary" dir="ltr">
                                    {selectedStudent.outstanding_balance ?? '0.00'} {defaultCurrency}
                                </span>
                            </div>
                        )}
                    </div>

                    {/* 2. Strictly 2 Desk Payment Options */}
                    <div>
                        <Label className="mb-1.5 block text-xs">{isAr ? 'طريقة التحصيل بالمدرسة' : 'Desk Collection Channel'}</Label>
                        <div className="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                onClick={() => manualForm.setData('channel', 'cash_at_school')}
                                className={`flex flex-col items-center gap-1 rounded-lg border p-3 text-xs font-semibold transition ${
                                    manualForm.data.channel === 'cash_at_school'
                                        ? 'border-primary bg-primary/10 text-primary'
                                        : 'border-border bg-background text-muted-foreground hover:bg-muted/40'
                                }`}
                            >
                                <Banknote className="size-5" />
                                {isAr ? 'كاش في المدرسة' : 'Cash at School'}
                            </button>
                            <button
                                type="button"
                                onClick={() => manualForm.setData('channel', 'pos_visa_at_school')}
                                className={`flex flex-col items-center gap-1 rounded-lg border p-3 text-xs font-semibold transition ${
                                    manualForm.data.channel === 'pos_visa_at_school'
                                        ? 'border-primary bg-primary/10 text-primary'
                                        : 'border-border bg-background text-muted-foreground hover:bg-muted/40'
                                }`}
                            >
                                <CreditCard className="size-5" />
                                {isAr ? 'فيزا ماكينة POS بالمدرسة' : 'POS Visa at School'}
                            </button>
                        </div>
                    </div>

                    {/* Amount */}
                    <div>
                        <Label className="text-xs">
                            {isAr ? `المبلغ المحصّل (${defaultCurrency})` : `Amount Collected (${defaultCurrency})`}
                        </Label>
                        <Input
                            type="number"
                            step="0.01"
                            min="0.01"
                            dir="ltr"
                            value={manualForm.data.amount}
                            onChange={(e) => manualForm.setData('amount', e.target.value)}
                            required
                        />
                    </div>

                    {/* 3. Mandatory POS Slip Photo when POS Visa is selected */}
                    {manualForm.data.channel === 'pos_visa_at_school' && (
                        <div className="space-y-3 rounded-lg border border-sky-200 bg-sky-50/60 p-3">
                            <div>
                                <Label className="flex items-center gap-1.5 text-xs font-semibold text-sky-950">
                                    <Camera className="size-4 text-sky-700" />
                                    {isAr
                                        ? 'صورة إيصال ماكينة POS (إلزامي)'
                                        : 'POS Machine Slip Photo (Required)'}
                                </Label>
                                <Input
                                    type="file"
                                    accept="image/*"
                                    capture="environment"
                                    className="mt-1.5 bg-background"
                                    onChange={(e) => handlePosFileChange(e.target.files?.[0] ?? null)}
                                    required
                                />
                                {posPreviewUrl && (
                                    <img
                                        src={posPreviewUrl}
                                        alt="POS Slip Preview"
                                        className="mt-2 max-h-36 rounded-md border object-contain"
                                    />
                                )}
                            </div>
                            <div>
                                <Label className="text-xs">
                                    {isAr ? 'رقم مرجع / موافقة ماكينة POS (اختياري)' : 'POS Receipt / Approval Reference (Optional)'}
                                </Label>
                                <Input
                                    dir="ltr"
                                    placeholder="e.g., 482910"
                                    value={manualForm.data.pos_reference_number}
                                    onChange={(e) => manualForm.setData('pos_reference_number', e.target.value)}
                                />
                            </div>
                        </div>
                    )}
                </div>
            </FormDialog>

            {/* Open Cash Drawer FormDialog */}
            <FormDialog
                open={drawerOpen}
                onOpenChange={setDrawerOpen}
                title={t('finance.payments.open_drawer')}
                processing={drawerForm.processing}
                isDirty={drawerForm.isDirty}
                onReset={() => drawerForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    drawerForm.post('/finance/cash-drawers/open', {
                        preserveScroll: true,
                        onSuccess: () => {
                            drawerForm.reset();
                            setDrawerOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label>{t('finance.common.branch')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={drawerForm.data.branch_id}
                            onChange={(e) => drawerForm.setData('branch_id', e.target.value)}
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
                        <Label>{t('finance.payments.opening_float')}</Label>
                        <Input
                            type="number"
                            step="0.01"
                            min="0"
                            value={drawerForm.data.opening_float}
                            onChange={(e) => drawerForm.setData('opening_float', e.target.value)}
                        />
                    </div>
                </div>
            </FormDialog>

            {/* Initiate Sandbox Payment FormDialog */}
            <FormDialog
                open={sandboxOpen}
                onOpenChange={setSandboxOpen}
                title={t('finance.sandbox.initiate')}
                processing={simLoading}
                onSubmit={handleSandboxInitiate}
            >
                <div className="space-y-3">
                    <div>
                        <Label>{t('finance.common.branch')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={sandboxForm.data.branch_id}
                            onChange={(e) => sandboxForm.setData('branch_id', e.target.value)}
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
                        <Label>{t('finance.payments.method')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={sandboxForm.data.payment_method_id}
                            onChange={(e) => sandboxForm.setData('payment_method_id', e.target.value)}
                            required
                        >
                            {lookups.payment_methods.map((m) => (
                                <option key={m.id} value={m.id}>
                                    {isAr ? m.name_ar : m.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <Label>{t('finance.common.amount')}</Label>
                            <Input
                                type="number"
                                step="0.01"
                                min="0.01"
                                value={sandboxForm.data.amount}
                                onChange={(e) => sandboxForm.setData('amount', e.target.value)}
                                required
                            />
                        </div>
                        <div>
                            <Label>{t('finance.sandbox.scenario')}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={sandboxForm.data.scenario}
                                onChange={(e) => sandboxForm.setData('scenario', e.target.value)}
                            >
                                {lookups.sandbox_scenarios.map((sc) => (
                                    <option key={sc} value={sc}>
                                        {t(`finance.sandbox.scenarios.${sc}`)}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>
                </div>
            </FormDialog>

            {/* Allocate Payment FormDialog */}
            <FormDialog
                open={allocateTarget !== null}
                onOpenChange={(open) => !open && setAllocateTarget(null)}
                title={t('finance.payments.allocate')}
                processing={allocateForm.processing}
                isDirty={allocateForm.isDirty}
                onReset={() => allocateForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!allocateTarget) {
                        return;
                    }
                    router.post(
                        `/finance/payments/${allocateTarget.id}/allocate`,
                        {
                            allocations: [
                                {
                                    charge_id: Number(allocateForm.data.charge_id),
                                    amount: allocateForm.data.amount,
                                },
                            ],
                        },
                        {
                            preserveScroll: true,
                            onSuccess: () => {
                                allocateForm.reset();
                                setAllocateTarget(null);
                            },
                        },
                    );
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label>{t('finance.billing.charges')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={allocateForm.data.charge_id}
                            onChange={(e) => allocateForm.setData('charge_id', e.target.value)}
                            required
                        >
                            {charges.data.map((ch) => (
                                <option key={ch.id} value={ch.id}>
                                    {ch.charge_number} ({ch.balance_amount} {ch.currency_code})
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label>{t('finance.common.amount')}</Label>
                        <Input
                            type="number"
                            step="0.01"
                            min="0.01"
                            value={allocateForm.data.amount}
                            onChange={(e) => allocateForm.setData('amount', e.target.value)}
                            required
                        />
                    </div>
                </div>
            </FormDialog>

            {/* Close Cash Drawer ConfirmDialog */}
            <ConfirmDialog
                open={closeDrawerTarget !== null}
                onOpenChange={(open) => !open && setCloseDrawerTarget(null)}
                title={t('finance.payments.close_drawer_title')}
                description={t('finance.payments.close_drawer_desc')}
                destructive
                onConfirm={() => {
                    if (!closeDrawerTarget) {
                        return;
                    }
                    router.post(
                        `/finance/cash-drawers/${closeDrawerTarget.id}/close`,
                        {
                            counted_cash_total:
                                closeDrawerTarget.expected_cash_total ?? closeDrawerTarget.opening_float,
                        },
                        {
                            preserveScroll: true,
                            onFinish: () => setCloseDrawerTarget(null),
                        },
                    );
                }}
            />
        </div>
    );
}
