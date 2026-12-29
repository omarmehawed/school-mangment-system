import { Head, router, useForm } from '@inertiajs/react';
import { CheckCircle2, Loader2, ShieldCheck } from 'lucide-react';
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

type AttemptRow = {
    id: number;
    attempt_reference: string;
    transaction_reference: string;
    gateway_code: string;
    provider_reference: string | null;
    amount: string;
    currency_code: string;
    status: string;
    failure_reason: string | null;
    student_name_en: string;
    student_name_ar: string;
    created_at: string | null;
};

type PendingApproval = {
    id: number;
    payment_attempt_id: number | null;
    method: string;
    result: string;
    provider_reference: string | null;
    notes: string | null;
    handled_by: number;
    created_at: string;
};

type Props = {
    filters: { status: string; branch_id: number | null };
    canReconcile: boolean;
    attempts: { data: AttemptRow[]; current_page: number; last_page: number; total: number };
    pendingApprovals: PendingApproval[];
};

export default function ReconciliationDeskPage({ filters, canReconcile, attempts, pendingApprovals }: Props) {
    const { isRtl } = useLocale();
    const t = (en: string, ar: string) => (isRtl ? ar : en);

    useBreadcrumbs([
        { title: t('Finance', 'المالية'), href: '/finance' },
        { title: t('Payment Reconciliation Desk', 'مكتب تسوية المدفوعات'), href: '/finance/workflows/reconciliation' },
    ]);

    const [selectedAttempt, setSelectedAttempt] = useState<AttemptRow | null>(null);

    const form = useForm({
        method: 'manual_evidence',
        result: 'confirmed_paid',
        provider_reference: '',
        notes: '',
        evidence_file: null as File | null,
    });

    function handleSubmit(e: React.FormEvent) {
        e.preventDefault();
        if (!selectedAttempt) return;
        form.post(`/finance/workflows/reconciliation/${selectedAttempt.id}`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setSelectedAttempt(null);
                form.reset('provider_reference', 'notes', 'evidence_file');
            },
        });
    }

    const tabs = [
        { key: 'needs_review', label: t('Needs Review', 'تحتاج مراجعة') },
        { key: 'unknown', label: t('Unknown', 'غير مؤكدة') },
        { key: 'under_review', label: t('Under Review', 'قيد المراجعة') },
        { key: 'failed', label: t('Failed', 'فاشلة') },
        { key: 'all', label: t('All', 'الكل') },
    ];

    return (
        <div className="space-y-6 p-6">
            <Head title={t('Payment Reconciliation Desk', 'مكتب تسوية المدفوعات')} />
            <PageHeader
                title={t('Payment Reconciliation Desk', 'مكتب تسوية المدفوعات الإلكترونية')}
                description={t(
                    'Investigate dropped redirects and unconfirmed attempts with supporting provider evidence before confirming into the ledger.',
                    'راجع محاولات الدفع غير المؤكدة مع إرفاق إثبات المعاملة قبل اعتمادها في الدفتر المالي.',
                )}
            />

            <div className="flex flex-wrap gap-2">
                {tabs.map((tab) => (
                    <Button
                        key={tab.key}
                        type="button"
                        variant={filters.status === tab.key ? 'default' : 'outline'}
                        onClick={() => router.get('/finance/workflows/reconciliation', { status: tab.key })}
                    >
                        {tab.label}
                    </Button>
                ))}
            </div>

            {pendingApprovals.length > 0 && canReconcile && (
                <Card className="border-amber-300 bg-amber-50/40">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <ShieldCheck className="h-4 w-4" />
                            {t('Pending Second-Approver Confirmations', 'تسويات بانتظار المعتمد الثاني')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {pendingApprovals.map((p) => (
                            <div key={p.id} className="flex flex-wrap items-center justify-between gap-2 rounded border bg-white p-3 text-sm">
                                <div>
                                    <strong>#{p.id}</strong> · {p.method} · {p.provider_reference ?? '—'} · {p.notes ?? ''}
                                </div>
                                <Button
                                    type="button"
                                    size="sm"
                                    onClick={() => router.post(`/finance/workflows/reconciliation/${p.id}/approve`)}
                                >
                                    <CheckCircle2 className="me-1 h-3.5 w-3.5" />
                                    {t('Approve & Apply to Ledger', 'اعتماد وتطبيق في الدفتر')}
                                </Button>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}

            <Card>
                <CardContent className="pt-6">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('Attempt', 'المحاولة')}</TableHead>
                                <TableHead>{t('Transaction', 'المعاملة')}</TableHead>
                                <TableHead>{t('Student', 'الطالب')}</TableHead>
                                <TableHead>{t('Gateway', 'البوابة')}</TableHead>
                                <TableHead>{t('Amount', 'المبلغ')}</TableHead>
                                <TableHead>{t('Status', 'الحالة')}</TableHead>
                                <TableHead />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {attempts.data.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={7} className="py-8 text-center text-muted-foreground">
                                        {t('No payment attempts match this filter.', 'لا توجد محاولات دفع مطابقة.')}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                attempts.data.map((att) => (
                                    <TableRow key={att.id}>
                                        <TableCell className="font-mono text-xs">{att.attempt_reference}</TableCell>
                                        <TableCell className="font-mono text-xs">{att.transaction_reference}</TableCell>
                                        <TableCell>{isRtl ? att.student_name_ar : att.student_name_en}</TableCell>
                                        <TableCell>{att.gateway_code}</TableCell>
                                        <TableCell>
                                            {att.amount} {att.currency_code}
                                        </TableCell>
                                        <TableCell>
                                            <Badge variant="secondary">{att.status}</Badge>
                                        </TableCell>
                                        <TableCell className="text-end">
                                            {canReconcile && (
                                                <Button type="button" size="sm" variant="outline" onClick={() => setSelectedAttempt(att)}>
                                                    {t('Investigate', 'فحص وتسوية')}
                                                </Button>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            {selectedAttempt && (
                <Card className="border-primary/40">
                    <CardHeader>
                        <CardTitle className="text-base">
                            {t('Reconcile Attempt', 'تسوية المحاولة')} {selectedAttempt.attempt_reference} ({selectedAttempt.amount}{' '}
                            {selectedAttempt.currency_code})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleSubmit} className="space-y-4">
                            <div className="grid gap-4 md:grid-cols-3">
                                <div>
                                    <Label>{t('Verification Method', 'طريقة التحقق')}</Label>
                                    <select
                                        className="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                                        value={form.data.method}
                                        onChange={(e) => form.setData('method', e.target.value)}
                                    >
                                        <option value="gateway_api">{t('Gateway Status API', 'واجهة استعلام البوابة')}</option>
                                        <option value="settlement_file">{t('Settlement Report', 'تقرير التسوية')}</option>
                                        <option value="manual_evidence">{t('Manual Evidence / Screenshot', 'إثبات يدوي / لقطة شاشة')}</option>
                                    </select>
                                </div>
                                <div>
                                    <Label>{t('Verification Outcome', 'نتيجة التحقق')}</Label>
                                    <select
                                        className="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                                        value={form.data.result}
                                        onChange={(e) => form.setData('result', e.target.value)}
                                    >
                                        <option value="confirmed_paid">{t('Confirmed Paid', 'تم التأكيد كمدفوع')}</option>
                                        <option value="confirmed_failed">{t('Confirmed Failed', 'تم التأكيد كفاشل')}</option>
                                        <option value="inconclusive">{t('Inconclusive (Keep Under Review)', 'غير حاسم (إبقاء قيد المراجعة)')}</option>
                                    </select>
                                </div>
                                <div>
                                    <Label>{t('Provider Reference', 'مرجع بوابة الدفع')}</Label>
                                    <Input
                                        value={form.data.provider_reference}
                                        onChange={(e) => form.setData('provider_reference', e.target.value)}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-4 md:grid-cols-2">
                                <div>
                                    <Label>{t('Evidence Attachment', 'مرفق الإثبات')}</Label>
                                    <Input
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png,.webp"
                                        onChange={(e) => form.setData('evidence_file', e.target.files?.[0] ?? null)}
                                    />
                                </div>
                                <div>
                                    <Label>{t('Investigation Notes', 'ملاحظات الفحص')}</Label>
                                    <Input value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} />
                                </div>
                            </div>

                            <div className="flex justify-end gap-2">
                                <Button type="button" variant="ghost" onClick={() => setSelectedAttempt(null)}>
                                    {t('Cancel', 'إلغاء')}
                                </Button>
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing && <Loader2 className="me-2 h-4 w-4 animate-spin" />}
                                    {t('Record Reconciliation', 'تسجيل التسوية')}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}
        </div>
    );
}
