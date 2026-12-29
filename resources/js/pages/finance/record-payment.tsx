import { Head, router, useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, CreditCard, Loader2, Printer, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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

type OpenCharge = {
    id: number;
    charge_number: string;
    description_en: string;
    description_ar: string;
    remaining_amount: string;
    currency_code: string;
    invoice_id: number | null;
    invoice_number: string | null;
};

type OpenInstallment = {
    id: number;
    charge_id: number | null;
    invoice_id: number | null;
    plan_number: string;
    sequence_number: number;
    due_date: string;
    remaining_amount: string;
};

type BranchBreakdownRow = {
    branch_id: number;
    branch_name_en: string;
    branch_name_ar: string;
    is_previous_branch: boolean;
    currency_code: string;
    outstanding: string;
    charge_count: number;
};

type Props = {
    selectedAccount: {
        id: number;
        student_id: number;
        branch_id: number;
        account_number: string;
        student_number: string;
        student_name_en: string;
        student_name_ar: string;
        balance: string;
        currency_code: string;
    } | null;
    branchBreakdown: BranchBreakdownRow[];
    openCharges: OpenCharge[];
    openInstallments: OpenInstallment[];
    paymentMethods: { id: number; code: string; name_en: string; name_ar: string }[];
    recentStudents: StudentRow[];
};

export default function RecordPaymentPage({
    selectedAccount,
    branchBreakdown,
    openCharges,
    openInstallments,
    paymentMethods,
    recentStudents,
}: Props) {
    const { isRtl } = useLocale();
    const t = (en: string, ar: string) => (isRtl ? ar : en);
    const pageProps = usePage().props as {
        flash?: { last_receipt?: { reference: string; amount: string; currency_code: string; receipt_pdf_url: string } };
    };
    const lastReceipt = pageProps.flash?.last_receipt ?? null;

    useBreadcrumbs([
        { title: t('Finance', 'المالية'), href: '/finance' },
        { title: t('Record Payment', 'تسجيل دفعة'), href: '/finance/workflows/record-payment' },
    ]);

    const [searchTerm, setSearchTerm] = useState('');
    const [searchResults, setSearchResults] = useState<StudentRow[]>(recentStudents);
    const [searching, setSearching] = useState(false);

    const form = useForm<{
        student_id: number;
        charge_id: number | '';
        invoice_id: number | '';
        installment_id: number | '';
        payment_method_id: number;
        amount: string;
        external_bank_reference: string;
        idempotency_key: string;
        notes: string;
    }>({
        student_id: selectedAccount?.student_id ?? 0,
        charge_id: openCharges[0]?.id ?? '',
        invoice_id: openCharges[0]?.invoice_id ?? '',
        installment_id: '',
        payment_method_id: paymentMethods[0]?.id ?? 0,
        amount: openCharges[0]?.remaining_amount ?? '',
        external_bank_reference: '',
        idempotency_key: `pay-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
        notes: '',
    });

    const selectedCharge = useMemo(
        () => openCharges.find((c) => c.id === Number(form.data.charge_id)) ?? null,
        [openCharges, form.data.charge_id],
    );

    const excessCredit = useMemo(() => {
        if (!selectedCharge) return 0;
        const diff = Number(form.data.amount || 0) - Number(selectedCharge.remaining_amount);
        return diff > 0.005 ? diff : 0;
    }, [form.data.amount, selectedCharge]);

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

    function handleSubmit(e: React.FormEvent) {
        e.preventDefault();
        if (!selectedAccount) return;
        form.post('/finance/workflows/record-payment', {
            preserveScroll: true,
            onSuccess: () => {
                form.setData('idempotency_key', `pay-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`);
            },
        });
    }

    return (
        <div className="space-y-6 p-6">
            <Head title={t('Record Payment', 'تسجيل دفعة')} />
            <PageHeader
                title={t('Record Payment', 'تسجيل دفعة مالية')}
                description={t(
                    'Select the student, choose the target charge or installment, record the payment, and issue a linked receipt.',
                    'اختر الطالب والرسوم أو القسط المستهدف، وسجّل الدفعة لإصدار إيصال مرتبط بالمعاملة.',
                )}
            />

            {lastReceipt && (
                <Card className="border-emerald-300 bg-emerald-50/50">
                    <CardContent className="flex flex-wrap items-center justify-between gap-4 py-4">
                        <div className="flex items-center gap-3">
                            <CheckCircle2 className="h-5 w-5 text-emerald-600" />
                            <div>
                                <div className="font-semibold">
                                    {t('Payment Confirmed:', 'تم تأكيد الدفعة:')} {lastReceipt.reference}
                                </div>
                                <div className="text-sm text-muted-foreground">
                                    {lastReceipt.amount} {lastReceipt.currency_code}
                                </div>
                            </div>
                        </div>
                        <a href={lastReceipt.receipt_pdf_url} target="_blank" rel="noreferrer">
                            <Button type="button" variant="outline">
                                <Printer className="me-2 h-4 w-4" />
                                {t('Print / Download Receipt PDF', 'طباعة / تحميل الإيصال PDF')}
                            </Button>
                        </a>
                    </CardContent>
                </Card>
            )}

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
                                onClick={() => router.get('/finance/workflows/record-payment', { student_id: st.student_id })}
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
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <CreditCard className="h-4 w-4" />
                            {t('2. Payment Details & Target Obligation', '٢. تفاصيل الدفعة والاستحقاق المستهدف')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {branchBreakdown.some((b) => b.is_previous_branch) && (
                            <div className="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm">
                                <div className="font-medium">{t('Previous Branch Balances', 'أرصدة فروع سابقة')}</div>
                                <div className="mt-1 flex flex-wrap gap-2">
                                    {branchBreakdown
                                        .filter((b) => b.is_previous_branch)
                                        .map((b) => (
                                            <Badge key={`${b.branch_id}-${b.currency_code}`} variant="outline">
                                                {isRtl ? b.branch_name_ar : b.branch_name_en}: {b.outstanding} {b.currency_code}
                                            </Badge>
                                        ))}
                                </div>
                            </div>
                        )}

                        <form onSubmit={handleSubmit} className="space-y-4">
                            <div className="grid gap-4 md:grid-cols-2">
                                <div>
                                    <Label>{t('Outstanding Charge / Invoice', 'الرسوم / الفاتورة المستحقة')}</Label>
                                    <select
                                        className="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                                        value={form.data.charge_id}
                                        onChange={(e) => {
                                            const cid = e.target.value ? Number(e.target.value) : '';
                                            const found = openCharges.find((c) => c.id === cid);
                                            form.setData({
                                                ...form.data,
                                                charge_id: cid,
                                                invoice_id: found?.invoice_id ?? '',
                                                amount: found?.remaining_amount ?? form.data.amount,
                                            });
                                        }}
                                    >
                                        <option value="">{t('Unallocated / Account Credit', 'رصيد غير مخصص')}</option>
                                        {openCharges.map((c) => (
                                            <option key={c.id} value={c.id}>
                                                {c.charge_number} — {isRtl ? c.description_ar : c.description_en} ({c.remaining_amount} {c.currency_code})
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <Label>{t('Specific Installment (Optional)', 'قسط محدد (اختياري)')}</Label>
                                    <select
                                        className="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                                        value={form.data.installment_id}
                                        onChange={(e) => {
                                            const iid = e.target.value ? Number(e.target.value) : '';
                                            const inst = openInstallments.find((i) => i.id === iid);
                                            form.setData({
                                                ...form.data,
                                                installment_id: iid,
                                                charge_id: inst?.charge_id ?? form.data.charge_id,
                                                invoice_id: inst?.invoice_id ?? form.data.invoice_id,
                                                amount: inst?.remaining_amount ?? form.data.amount,
                                            });
                                        }}
                                    >
                                        <option value="">{t('None', 'بدون')}</option>
                                        {openInstallments.map((inst) => (
                                            <option key={inst.id} value={inst.id}>
                                                {inst.plan_number} #{inst.sequence_number} ({inst.due_date}) — {inst.remaining_amount}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <Label>{t('Payment Amount', 'المبلغ المدفوع')} ({selectedAccount.currency_code})</Label>
                                    <Input
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        required
                                        value={form.data.amount}
                                        onChange={(e) => form.setData('amount', e.target.value)}
                                    />
                                    {excessCredit > 0 && (
                                        <p className="mt-1 text-xs text-amber-700">
                                            {t(
                                                `Overpayment of ${excessCredit.toFixed(2)} ${selectedAccount.currency_code} will be kept as unallocated credit.`,
                                                `سيتم حفظ مبلغ الزيادة ${excessCredit.toFixed(2)} ${selectedAccount.currency_code} كرصيد دائن غير مخصص.`,
                                            )}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <Label>{t('Payment Method', 'طريقة الدفع')}</Label>
                                    <select
                                        className="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                                        value={form.data.payment_method_id}
                                        onChange={(e) => form.setData('payment_method_id', Number(e.target.value))}
                                    >
                                        {paymentMethods.map((m) => (
                                            <option key={m.id} value={m.id}>
                                                {isRtl ? m.name_ar : m.name_en}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <Label>{t('Transfer / Bank Reference (Optional)', 'مرجع التحويل البنكي (اختياري)')}</Label>
                                    <Input
                                        value={form.data.external_bank_reference}
                                        onChange={(e) => form.setData('external_bank_reference', e.target.value)}
                                        placeholder={t('e.g. TRF-2026-001', 'مثال: TRF-2026-001')}
                                    />
                                </div>

                                <div>
                                    <Label>{t('Notes', 'ملاحظات')}</Label>
                                    <Input value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} />
                                </div>
                            </div>

                            <div className="flex justify-end">
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing && <Loader2 className="me-2 h-4 w-4 animate-spin" />}
                                    {t('Confirm Payment & Generate Receipt', 'تأكيد الدفعة وإصدار الإيصال')}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}
        </div>
    );
}
