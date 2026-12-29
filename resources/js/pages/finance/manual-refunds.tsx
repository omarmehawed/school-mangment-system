import { Head, router, useForm } from '@inertiajs/react';
import { AlertCircle, Check, Loader2, Printer, Search, X } from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type VerifiedTx = {
    id: number;
    reference: string;
    status: string;
    currency_code: string;
    amount: string;
    refunded_or_pending: string;
    remaining_refundable: string;
    confirmed_at: string | null;
    student_number: string;
    student_name_en: string;
    student_name_ar: string;
};

type RefundRow = {
    id: number;
    refund_number: string;
    transaction_reference: string;
    student_name_en: string;
    student_name_ar: string;
    amount: string;
    currency_code: string;
    refund_method: string;
    reason_code: string | null;
    reason: string;
    refund_date: string | null;
    external_reference: string | null;
    status: string;
    receipt_pdf_url: string;
};

type Props = {
    canApprove: boolean;
    allowedMethods: string[];
    allowedReasonCodes: string[];
    refunds: { data: RefundRow[]; current_page: number; last_page: number; total: number };
};

/**
 * FU-4: Manual Refund Interface Only.
 * There is intentionally NO gateway refund option; clicking OK records the school's manual refund
 * transaction only, while the school independently returns funds via InstaPay, wallet, bank transfer, or cash.
 */
export default function ManualRefundsPage({ canApprove, allowedMethods, allowedReasonCodes, refunds }: Props) {
    const { isRtl } = useLocale();
    const t = (en: string, ar: string) => (isRtl ? ar : en);

    useBreadcrumbs([
        { title: t('Finance', 'المالية'), href: '/finance' },
        { title: t('Manual Refunds', 'الاستردادات اليدوية'), href: '/finance/workflows/refunds' },
    ]);

    const [lookupRef, setLookupRef] = useState('');
    const [lookupLoading, setLookupLoading] = useState(false);
    const [lookupError, setLookupError] = useState<string | null>(null);
    const [verifiedTx, setVerifiedTx] = useState<VerifiedTx | null>(null);

    const form = useForm({
        transaction_reference: '',
        amount: '',
        refund_method: allowedMethods[0] ?? 'instapay',
        reason_code: allowedReasonCodes[0] ?? 'duplicate_payment',
        reason: '',
        refund_date: new Date().toISOString().slice(0, 10),
        external_reference: '',
        idempotency_key: `rfd-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
        evidence_file: null as File | null,
    });

    const methodLabels: Record<string, [string, string]> = {
        instapay: ['InstaPay', 'إنستا باي'],
        electronic_wallet: ['Electronic Wallet', 'محفظة إلكترونية'],
        bank_transfer: ['Bank Transfer', 'تحويل بنكي'],
        cash: ['Cash', 'نقدي'],
        cheque: ['Cheque', 'شيك'],
    };

    const reasonLabels: Record<string, [string, string]> = {
        duplicate_payment: ['Duplicate Payment', 'دفع مكرر'],
        paid_by_mistake: ['Paid by Mistake', 'دفع بالخطأ'],
        overpayment: ['Overpayment', 'مبلغ زائد'],
        approved_other: ['Approved Other Reason', 'سبب آخر معتمد'],
    };

    async function handleLookup() {
        if (!lookupRef.trim()) return;
        setLookupLoading(true);
        setLookupError(null);
        setVerifiedTx(null);
        try {
            const res = await fetch(`/finance/workflows/refunds/lookup?reference=${encodeURIComponent(lookupRef.trim())}`);
            const json = await res.json();
            if (!res.ok) {
                setLookupError(json.message || t('Transaction not found.', 'المعاملة غير موجودة.'));
                return;
            }
            setVerifiedTx(json.transaction);
            form.setData({
                ...form.data,
                transaction_reference: json.transaction.reference,
                amount: json.transaction.remaining_refundable,
            });
        } catch {
            setLookupError(t('Unable to retrieve transaction details.', 'تعذر استرجاع بيانات المعاملة.'));
        } finally {
            setLookupLoading(false);
        }
    }

    function handleConfirmRefund(e: React.FormEvent) {
        e.preventDefault();
        if (!verifiedTx) return;
        form.post('/finance/workflows/refunds', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setVerifiedTx(null);
                setLookupRef('');
                form.reset('amount', 'reason', 'external_reference', 'evidence_file');
                form.setData('idempotency_key', `rfd-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`);
            },
        });
    }

    return (
        <div className="space-y-6 p-6">
            <Head title={t('Manual Refunds', 'تسجيل الاستردادات اليدوية')} />
            <PageHeader
                title={t('Manual Refund Recording', 'تسجيل الاستردادات اليدوية')}
                description={t(
                    'Look up the original payment by transaction reference, verify the deducted amount, and click OK to record the manual refund.',
                    'ابحث برقم مرجع الدفعة الأصلية، وتحقق من المبلغ المخصوم، ثم اضغط موافق (OK) لتسجيل الاسترداد اليدوي.',
                )}
            />

            {/* Step 1: Lookup Original Payment Transaction Reference */}
            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        <Search className="h-4 w-4" />
                        {t('1. Retrieve Original Payment Transaction', '١. استرجاع بيانات المعاملة الأصلية')}
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    <div className="flex gap-2">
                        <Input
                            value={lookupRef}
                            onChange={(e) => setLookupRef(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && handleLookup()}
                            placeholder={t('Enter payment transaction reference (e.g. PAY-2026-00001)...', 'أدخل رقم مرجع المعاملة (مثال: PAY-2026-00001)...')}
                        />
                        <Button type="button" onClick={handleLookup} disabled={lookupLoading}>
                            {lookupLoading ? <Loader2 className="h-4 w-4 animate-spin" /> : t('Retrieve', 'استرجاع')}
                        </Button>
                    </div>
                    {lookupError && <p className="text-sm text-destructive">{lookupError}</p>}

                    {verifiedTx && (
                        <div className="rounded-lg border bg-muted/30 p-4">
                            <div className="grid gap-3 md:grid-cols-4">
                                <div>
                                    <div className="text-xs text-muted-foreground">{t('Student', 'الطالب')}</div>
                                    <div className="font-semibold">
                                        {isRtl ? verifiedTx.student_name_ar : verifiedTx.student_name_en} ({verifiedTx.student_number})
                                    </div>
                                </div>
                                <div>
                                    <div className="text-xs text-muted-foreground">{t('Original Deducted Amount', 'المبلغ المخصوم الأصلي')}</div>
                                    <div className="font-semibold">
                                        {verifiedTx.amount} {verifiedTx.currency_code}
                                    </div>
                                </div>
                                <div>
                                    <div className="text-xs text-muted-foreground">{t('Already Refunded / Pending', 'المسترد / قيد الاعتماد')}</div>
                                    <div>
                                        {verifiedTx.refunded_or_pending} {verifiedTx.currency_code}
                                    </div>
                                </div>
                                <div>
                                    <div className="text-xs text-muted-foreground">{t('Remaining Refundable', 'المتبقي القابل للاسترداد')}</div>
                                    <div className="font-bold text-primary">
                                        {verifiedTx.remaining_refundable} {verifiedTx.currency_code}
                                    </div>
                                </div>
                            </div>
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Step 2: Manual Refund Confirmation Form */}
            {verifiedTx && (
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            {t('2. Review & Confirm Manual Refund Record', '٢. مراجعة وتأكيد تسجيل الاسترداد اليدوي')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="mb-4 flex items-start gap-2 rounded-lg border border-blue-200 bg-blue-50/60 p-3 text-xs text-blue-900">
                            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
                            <span>
                                {t(
                                    'Clicking OK records the school refund transaction in the ledger only. It does NOT transfer money or execute any payment through a gateway; return funds externally via InstaPay, electronic wallet, bank transfer, or cash.',
                                    'الضغط على موافق (OK) يسجّل قيد الاسترداد في النظام المالي للمدرسة فقط، ولا يقوم بأي تحويل مالي عبر بوابات الدفع؛ يتم رد المبلغ لولي الأمر خارجياً عبر إنستا باي أو المحفظة الإلكترونية أو التحويل البنكي أو نقداً.',
                                )}
                            </span>
                        </div>

                        <form onSubmit={handleConfirmRefund} className="space-y-4">
                            <div className="grid gap-4 md:grid-cols-3">
                                <div>
                                    <Label>{t('Refund Amount', 'مبلغ الاسترداد')} ({verifiedTx.currency_code})</Label>
                                    <Input
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        max={verifiedTx.remaining_refundable}
                                        value={form.data.amount}
                                        onChange={(e) => form.setData('amount', e.target.value)}
                                        required
                                    />
                                </div>

                                <div>
                                    <Label>{t('External Refund Method', 'طريقة رد المبلغ الخارجية')}</Label>
                                    <select
                                        className="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                                        value={form.data.refund_method}
                                        onChange={(e) => form.setData('refund_method', e.target.value)}
                                    >
                                        {allowedMethods.map((m) => (
                                            <option key={m} value={m}>
                                                {methodLabels[m] ? (isRtl ? methodLabels[m][1] : methodLabels[m][0]) : m}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <Label>{t('Refund Date', 'تاريخ الاسترداد')}</Label>
                                    <Input
                                        type="date"
                                        value={form.data.refund_date}
                                        onChange={(e) => form.setData('refund_date', e.target.value)}
                                        required
                                    />
                                </div>

                                <div>
                                    <Label>{t('Reason Category', 'تصنيف السبب')}</Label>
                                    <select
                                        className="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                                        value={form.data.reason_code}
                                        onChange={(e) => form.setData('reason_code', e.target.value)}
                                    >
                                        {allowedReasonCodes.map((code) => (
                                            <option key={code} value={code}>
                                                {reasonLabels[code] ? (isRtl ? reasonLabels[code][1] : reasonLabels[code][0]) : code}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <Label>{t('External Transfer / Receipt Reference', 'مرجع التحويل / الإيصال الخارجي')}</Label>
                                    <Input
                                        value={form.data.external_reference}
                                        onChange={(e) => form.setData('external_reference', e.target.value)}
                                        placeholder={t('e.g. InstaPay / Bank ref', 'مثال: مرجع إنستا باي أو التحويل')}
                                    />
                                </div>

                                <div>
                                    <Label>{t('Supporting Attachment (Optional)', 'مرفق داعم (اختياري)')}</Label>
                                    <Input
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png,.webp"
                                        onChange={(e) => form.setData('evidence_file', e.target.files?.[0] ?? null)}
                                    />
                                </div>
                            </div>

                            <div>
                                <Label>{t('Detailed Reason & Confirmation Notes', 'تفاصيل سبب الاسترداد وملاحظات التأكيد')}</Label>
                                <Input
                                    value={form.data.reason}
                                    onChange={(e) => form.setData('reason', e.target.value)}
                                    placeholder={t('Document why the refund is being recorded...', 'وثّق سبب تسجيل هذا الاسترداد...')}
                                    required
                                />
                            </div>

                            <div className="flex justify-end">
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing && <Loader2 className="me-2 h-4 w-4 animate-spin" />}
                                    {t('OK — Confirm Manual Refund Record', 'موافق (OK) — تأكيد تسجيل الاسترداد اليدوي')}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            {/* Step 3: Recorded Manual Refunds & Approval Inbox */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('Recorded Manual Refunds', 'سجل الاستردادات اليدوية')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('Refund #', 'رقم الاسترداد')}</TableHead>
                                <TableHead>{t('Original Ref', 'المرجع الأصلي')}</TableHead>
                                <TableHead>{t('Student', 'الطالب')}</TableHead>
                                <TableHead>{t('Amount', 'المبلغ')}</TableHead>
                                <TableHead>{t('Method', 'الطريقة')}</TableHead>
                                <TableHead>{t('Status', 'الحالة')}</TableHead>
                                <TableHead />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {refunds.data.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={7} className="py-8 text-center text-muted-foreground">
                                        {t('No manual refunds recorded yet.', 'لم يتم تسجيل أي استردادات يدوية بعد.')}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                refunds.data.map((r) => (
                                    <TableRow key={r.id}>
                                        <TableCell className="font-mono text-xs">{r.refund_number}</TableCell>
                                        <TableCell className="font-mono text-xs">{r.transaction_reference}</TableCell>
                                        <TableCell>{isRtl ? r.student_name_ar : r.student_name_en}</TableCell>
                                        <TableCell className="font-semibold">
                                            {r.amount} {r.currency_code}
                                        </TableCell>
                                        <TableCell>{methodLabels[r.refund_method] ? (isRtl ? methodLabels[r.refund_method][1] : methodLabels[r.refund_method][0]) : r.refund_method}</TableCell>
                                        <TableCell>
                                            <Badge variant={r.status === 'completed' ? 'default' : 'secondary'}>{r.status}</Badge>
                                        </TableCell>
                                        <TableCell className="flex justify-end gap-1">
                                            {canApprove && r.status === 'requested' && (
                                                <>
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        onClick={() => router.post(`/finance/workflows/refunds/${r.id}/approve`)}
                                                    >
                                                        <Check className="me-1 h-3.5 w-3.5" />
                                                        {t('Approve', 'اعتماد')}
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="destructive"
                                                        onClick={() => router.post(`/finance/workflows/refunds/${r.id}/reject`)}
                                                    >
                                                        <X className="me-1 h-3.5 w-3.5" />
                                                        {t('Reject', 'رفض')}
                                                    </Button>
                                                </>
                                            )}
                                            <a href={r.receipt_pdf_url} target="_blank" rel="noreferrer">
                                                <Button type="button" size="sm" variant="outline">
                                                    <Printer className="h-3.5 w-3.5" />
                                                </Button>
                                            </a>
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>
        </div>
    );
}
