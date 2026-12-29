import { Head, router, useForm } from '@inertiajs/react';
import { Calendar, CheckCircle2, Loader2, Search, Sparkles, UserCheck } from 'lucide-react';
import { useMemo, useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type StudentRow = {
    student_id: number;
    account_number: string;
    student_number: string;
    name_en: string;
    name_ar: string;
    balance: string;
    currency_code: string;
};

type OpenInvoice = {
    id: number;
    invoice_number: string;
    total_amount: string;
    paid_amount: string;
    outstanding_amount: string;
    currency_code: string;
    due_date: string | null;
};

type ExistingPlan = {
    id: number;
    invoice_id: number | null;
    plan_number: string;
    status: string;
    total_planned_amount: string;
    installments: {
        id: number;
        sequence_number: number;
        due_date: string;
        amount_due: string;
        paid_amount: string;
        remaining_amount: string;
        status: string;
    }[];
};

type Props = {
    currencyCode: string;
    selectedAccount: {
        id: number;
        student_id: number;
        account_number: string;
        student_number: string;
        student_name_en: string;
        student_name_ar: string;
        branch_name_en: string;
        branch_name_ar: string;
        balance: string;
        currency_code: string;
    } | null;
    openInvoices: OpenInvoice[];
    existingPlans: ExistingPlan[];
    recentStudents: StudentRow[];
};

type StageDraft = { amount: string; due_date: string };

function addMonths(dateStr: string, months: number): string {
    const d = new Date(dateStr + 'T00:00:00');
    if (Number.isNaN(d.getTime())) return dateStr;
    d.setMonth(d.getMonth() + months);
    return d.toISOString().slice(0, 10);
}

export default function InstallmentWizardPage({
    selectedAccount,
    openInvoices,
    existingPlans,
    recentStudents,
}: Props) {
    const { isRtl } = useLocale();
    const t = (en: string, ar: string) => (isRtl ? ar : en);

    useBreadcrumbs([
        { title: t('Finance', 'المالية'), href: '/finance' },
        { title: t('Installment Plan Wizard', 'معالج خطط الأقساط'), href: '/finance/workflows/installments' },
    ]);

    const [searchTerm, setSearchTerm] = useState('');
    const [searchResults, setSearchResults] = useState<StudentRow[]>(recentStudents);
    const [searching, setSearching] = useState(false);

    const [selectedInvoiceId, setSelectedInvoiceId] = useState<number | null>(openInvoices[0]?.id ?? null);
    const [count, setCount] = useState<number>(3);
    const [firstDate, setFirstDate] = useState<string>(() => new Date().toISOString().slice(0, 10));
    const [intervalMonths, setIntervalMonths] = useState<number>(1);
    const [stages, setStages] = useState<StageDraft[]>([]);

    const selectedInvoice = useMemo(
        () => openInvoices.find((inv) => inv.id === selectedInvoiceId) ?? null,
        [openInvoices, selectedInvoiceId],
    );

    const activePlanForInvoice = useMemo(
        () => existingPlans.find((p) => p.invoice_id === selectedInvoiceId && p.status === 'active') ?? null,
        [existingPlans, selectedInvoiceId],
    );

    const targetCents = useMemo(
        () => (selectedInvoice ? Math.round(Number(selectedInvoice.outstanding_amount) * 100) : 0),
        [selectedInvoice],
    );

    const stagesSumCents = useMemo(
        () => stages.reduce((acc, s) => acc + Math.round((Number(s.amount) || 0) * 100), 0),
        [stages],
    );

    const deltaCents = targetCents - stagesSumCents;
    const isExactMatch = stages.length > 0 && deltaCents === 0 && stages.every((s) => Number(s.amount) > 0 && s.due_date !== '');

    const form = useForm<{ invoice_id: number | null; stages: StageDraft[] }>({
        invoice_id: selectedInvoiceId,
        stages: [],
    });

    async function handleSearch() {
        setSearching(true);
        try {
            const res = await fetch(`/finance/workflows/students/search?q=${encodeURIComponent(searchTerm)}`);
            if (res.ok) {
                const json = await res.json();
                setSearchResults(json.students ?? []);
            }
        } finally {
            setSearching(false);
        }
    }

    function generatePreview() {
        if (!selectedInvoice || count < 1) return;
        const baseCents = Math.floor(targetCents / count);
        const remainder = targetCents - baseCents * count;
        const generated: StageDraft[] = [];
        for (let i = 0; i < count; i++) {
            const cents = i === count - 1 ? baseCents + remainder : baseCents;
            generated.push({
                amount: (cents / 100).toFixed(2),
                due_date: addMonths(firstDate, i * Math.max(1, intervalMonths)),
            });
        }
        setStages(generated);
    }

    function handleCreate() {
        if (!selectedInvoice || !isExactMatch) return;
        form.transform(() => ({
            invoice_id: selectedInvoice.id,
            stages,
        }));
        form.post('/finance/workflows/installments', {
            preserveScroll: true,
            onSuccess: () => setStages([]),
        });
    }

    return (
        <div className="space-y-6 p-6">
            <Head title={t('Installment Plan Wizard', 'معالج خطط الأقساط')} />
            <PageHeader
                title={t('Installment Plan Wizard', 'معالج إنشاء خطة أقساط')}
                description={t(
                    'Select a student, choose an open invoice, preview the schedule, and create a validated installment plan.',
                    'اختر الطالب ثم الفاتورة المفتوحة، وعاين جدول الأقساط، ثم أنشئ خطة أقساط مطابقة للرصيد المتبقي بدقة.',
                )}
            />

            {/* Step 1: Select Student */}
            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        <Search className="h-4 w-4" />
                        {t('1. Select Student', '١. اختيار الطالب')}
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                    <div className="flex gap-2">
                        <Input
                            value={searchTerm}
                            onChange={(e) => setSearchTerm(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && handleSearch()}
                            placeholder={t('Search by student name or ID...', 'ابحث باسم الطالب أو الرقم التعريفي...')}
                        />
                        <Button type="button" variant="outline" onClick={handleSearch} disabled={searching}>
                            {searching ? <Loader2 className="h-4 w-4 animate-spin" /> : t('Search', 'بحث')}
                        </Button>
                    </div>
                    <div className="grid gap-2 md:grid-cols-3">
                        {searchResults.slice(0, 9).map((st) => (
                            <button
                                key={st.student_id}
                                type="button"
                                onClick={() => router.get('/finance/workflows/installments', { student_id: st.student_id })}
                                className={`rounded-lg border p-3 text-start transition hover:bg-muted/50 ${
                                    selectedAccount?.student_id === st.student_id ? 'border-primary bg-primary/5' : ''
                                }`}
                            >
                                <div className="font-medium">{isRtl ? st.name_ar || st.name_en : st.name_en || st.name_ar}</div>
                                <div className="text-xs text-muted-foreground">
                                    {st.student_number} · {st.balance} {st.currency_code}
                                </div>
                            </button>
                        ))}
                    </div>
                </CardContent>
            </Card>

            {selectedAccount && (
                <>
                    {/* Step 2 & 3: Account Summary + Invoice Picker */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <UserCheck className="h-4 w-4" />
                                {t('2. Account & Open Invoice', '٢. الحساب المالي والفاتورة المفتوحة')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="flex flex-wrap items-center justify-between gap-4 rounded-lg bg-muted/40 p-4">
                                <div>
                                    <div className="text-lg font-semibold">
                                        {isRtl ? selectedAccount.student_name_ar : selectedAccount.student_name_en}
                                    </div>
                                    <div className="text-sm text-muted-foreground">
                                        {selectedAccount.student_number} · {selectedAccount.account_number}
                                    </div>
                                </div>
                                <Badge variant="outline" className="text-sm">
                                    {t('Account Balance:', 'رصيد الحساب:')} {selectedAccount.balance} {selectedAccount.currency_code}
                                </Badge>
                            </div>

                            {openInvoices.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    {t('No open invoices with remaining balance for this student.', 'لا توجد فواتير مفتوحة ذات رصيد متبقٍ لهذا الطالب.')}
                                </p>
                            ) : (
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>{t('Invoice', 'الفاتورة')}</TableHead>
                                            <TableHead>{t('Original', 'الإجمالي')}</TableHead>
                                            <TableHead>{t('Already Paid', 'المدفوع')}</TableHead>
                                            <TableHead>{t('Remaining', 'المتبقي')}</TableHead>
                                            <TableHead />
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {openInvoices.map((inv) => (
                                            <TableRow key={inv.id} className={selectedInvoiceId === inv.id ? 'bg-primary/5' : ''}>
                                                <TableCell className="font-medium">{inv.invoice_number}</TableCell>
                                                <TableCell>
                                                    {inv.total_amount} {inv.currency_code}
                                                </TableCell>
                                                <TableCell>
                                                    {inv.paid_amount} {inv.currency_code}
                                                </TableCell>
                                                <TableCell className="font-semibold">
                                                    {inv.outstanding_amount} {inv.currency_code}
                                                </TableCell>
                                                <TableCell className="text-end">
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant={selectedInvoiceId === inv.id ? 'default' : 'outline'}
                                                        onClick={() => {
                                                            setSelectedInvoiceId(inv.id);
                                                            setStages([]);
                                                        }}
                                                    >
                                                        {selectedInvoiceId === inv.id ? t('Selected', 'مختارة') : t('Select', 'اختيار')}
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            )}
                        </CardContent>
                    </Card>

                    {/* Locked history if invoice already has an active plan */}
                    {activePlanForInvoice && (
                        <Card className="border-amber-200 bg-amber-50/40">
                            <CardHeader>
                                <CardTitle className="text-sm">
                                    {t(
                                        `Existing Active Plan (${activePlanForInvoice.plan_number}) — will be superseded; paid installments remain preserved as history`,
                                        `خطة نشطة حالية (${activePlanForInvoice.plan_number}) — سيتم استبدالها مع حفظ الأقساط المدفوعة كسجل تاريخي`,
                                    )}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <div className="grid gap-2 md:grid-cols-3">
                                    {activePlanForInvoice.installments.map((inst) => (
                                        <div key={inst.id} className="rounded border bg-white p-2 text-xs">
                                            #{inst.sequence_number} · {inst.due_date} · {t('Paid:', 'مدفوع:')} {inst.paid_amount} / {inst.amount_due}{' '}
                                            <Badge variant="secondary">{inst.status}</Badge>
                                        </div>
                                    ))}
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {/* Step 4 & 5: Configure & Preview Schedule */}
                    {selectedInvoice && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Calendar className="h-4 w-4" />
                                    {t('3. Configure & Preview Installments', '٣. إعداد ومعاينة جدول الأقساط')}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid gap-4 md:grid-cols-4">
                                    <div>
                                        <Label>{t('Number of Installments', 'عدد الأقساط')}</Label>
                                        <Input type="number" min={1} max={24} value={count} onChange={(e) => setCount(Math.max(1, Number(e.target.value)))} />
                                    </div>
                                    <div>
                                        <Label>{t('First Due Date', 'تاريخ أول قسط')}</Label>
                                        <Input type="date" value={firstDate} onChange={(e) => setFirstDate(e.target.value)} />
                                    </div>
                                    <div>
                                        <Label>{t('Interval (Months)', 'الفاصل (بالأشهر)')}</Label>
                                        <Input type="number" min={1} max={12} value={intervalMonths} onChange={(e) => setIntervalMonths(Math.max(1, Number(e.target.value)))} />
                                    </div>
                                    <div className="flex items-end">
                                        <Button type="button" variant="secondary" className="w-full" onClick={generatePreview}>
                                            <Sparkles className="me-2 h-4 w-4" />
                                            {t('Preview Plan', 'معاينة الخطة')}
                                        </Button>
                                    </div>
                                </div>

                                {stages.length > 0 && (
                                    <div className="space-y-3">
                                        <Table>
                                            <TableHeader>
                                                <TableRow>
                                                    <TableHead>#</TableHead>
                                                    <TableHead>{t('Due Date', 'تاريخ الاستحقاق')}</TableHead>
                                                    <TableHead>{t('Amount', 'المبلغ')} ({selectedInvoice.currency_code})</TableHead>
                                                </TableRow>
                                            </TableHeader>
                                            <TableBody>
                                                {stages.map((st, idx) => (
                                                    <TableRow key={idx}>
                                                        <TableCell>{idx + 1}</TableCell>
                                                        <TableCell>
                                                            <Input
                                                                type="date"
                                                                value={st.due_date}
                                                                onChange={(e) => {
                                                                    const copy = [...stages];
                                                                    copy[idx] = { ...copy[idx], due_date: e.target.value };
                                                                    setStages(copy);
                                                                }}
                                                            />
                                                        </TableCell>
                                                        <TableCell>
                                                            <Input
                                                                type="number"
                                                                step="0.01"
                                                                value={st.amount}
                                                                onChange={(e) => {
                                                                    const copy = [...stages];
                                                                    copy[idx] = { ...copy[idx], amount: e.target.value };
                                                                    setStages(copy);
                                                                }}
                                                            />
                                                        </TableCell>
                                                    </TableRow>
                                                ))}
                                            </TableBody>
                                        </Table>

                                        <div className="flex flex-wrap items-center justify-between gap-4 rounded-lg border p-3">
                                            <div className="text-sm">
                                                {t('Planned Total:', 'مجموع الأقساط:')}{' '}
                                                <strong>{(stagesSumCents / 100).toFixed(2)}</strong> / {selectedInvoice.outstanding_amount}{' '}
                                                {selectedInvoice.currency_code}
                                                {deltaCents !== 0 && (
                                                    <span className="ms-2 font-medium text-destructive">
                                                        ({t('Difference:', 'الفرق:')} {(deltaCents / 100).toFixed(2)})
                                                    </span>
                                                )}
                                            </div>
                                            <Button type="button" onClick={handleCreate} disabled={!isExactMatch || form.processing}>
                                                {form.processing ? (
                                                    <Loader2 className="me-2 h-4 w-4 animate-spin" />
                                                ) : (
                                                    <CheckCircle2 className="me-2 h-4 w-4" />
                                                )}
                                                {t('Create Plan', 'إنشاء الخطة')}
                                            </Button>
                                        </div>
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    )}
                </>
            )}
        </div>
    );
}
