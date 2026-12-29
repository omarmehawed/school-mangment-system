import { Head, router } from '@inertiajs/react';
import { CreditCard, Download, FileText, Lock, ShieldAlert, Users } from 'lucide-react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { ChildSwitcherBar } from './components/child-switcher-bar';
import type { FinanceAccessState, ParentPortalBaseProps } from './types';
import { formatCurrency, formatDateTime, pickLocale, withChildQuery } from './types';

type PaymentSummary = {
    total_paid: number;
    gross_paid?: string;
    total_refunded?: string;
    net_paid?: string;
    allocated_amount?: string;
    unallocated_amount?: string;
    payments_count: number;
    receipts_count: number;
    last_payment_at: string | null;
};

type PaymentAttemptRow = {
    id: number;
    attempt_reference: string;
    gateway_code: string;
    status: string;
    amount: string;
    currency_code: string;
    failure_reason: string | null;
    created_at: string | null;
};

type ManualRefundRow = {
    id: number;
    refund_number: string;
    amount: string;
    currency_code: string;
    refund_method: string;
    refund_date: string | null;
    reason: string;
    status: string;
};

type PaymentItem = {
    id: number;
    reference: string;
    student_id: number | null;
    student_name_en: string;
    student_name_ar: string;
    amount: number;
    allocated_amount: number;
    refunded_amount: number;
    currency_code: string;
    status: string;
    gateway_code: string;
    payment_method_en: string;
    payment_method_ar: string;
    confirmed_at: string | null;
    created_at: string | null;
    receipt_document_id: number | null;
    receipt_number: string | null;
    receipt_download_url: string | null;
};

type ReceiptItem = {
    id: number;
    document_number: string;
    document_type: string;
    student_id: number | null;
    student_name_en: string;
    student_name_ar: string;
    amount: number | null;
    currency_code: string;
    issued_at: string;
    download_url: string;
};

type Props = ParentPortalBaseProps & {
    access_state: FinanceAccessState;
    currency_code: string;
    scope: 'child' | 'all';
    summary: PaymentSummary | null;
    payments: PaymentItem[];
    receipts: ReceiptItem[];
    payment_attempts?: PaymentAttemptRow[];
    manual_refunds?: ManualRefundRow[];
};

export default function ParentPaymentsPage({
    children,
    selectedChild,
    selected_child_id,
    access_state,
    currency_code,
    scope,
    summary,
    payments,
    receipts,
    payment_attempts = [],
    manual_refunds = [],
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('portal.parent.title'), href: withChildQuery('/portal/parent', selected_child_id) },
        {
            title: t('portal.parent.payments_title'),
            href: withChildQuery('/portal/parent/payments', selected_child_id),
        },
    ]);

    const handleScopeChange = (nextScope: 'child' | 'all') => {
        const query: Record<string, string | number> = { scope: nextScope };
        if (selected_child_id) {
            query.child_id = selected_child_id;
        }
        router.get('/portal/parent/payments', query, { preserveState: true, preserveScroll: true });
    };

    const renderAccessState = () => {
        if (access_state === 'module_disabled') {
            return (
                <EmptyState
                    icon={ShieldAlert}
                    title={t('portal.parent.finance_disabled_title')}
                    description={t('portal.parent.finance_disabled_desc')}
                />
            );
        }
        if (access_state === 'restricted') {
            return (
                <EmptyState
                    icon={Lock}
                    title={t('portal.parent.finance_restricted_title')}
                    description={t('portal.parent.finance_restricted_desc')}
                />
            );
        }
        return (
            <EmptyState
                icon={Users}
                title={t('portal.parent.no_linked_children_title')}
                description={t('portal.parent.no_linked_children_desc')}
            />
        );
    };

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.payments_title')} />

            <PageHeader
                title={t('portal.parent.payments_title')}
                description={t('portal.parent.payments_subtitle')}
                actions={
                    access_state === 'available' && children.length > 1 ? (
                        <div className="flex items-center gap-1.5">
                            <Button
                                type="button"
                                size="sm"
                                variant={scope === 'child' ? 'default' : 'outline'}
                                onClick={() => handleScopeChange('child')}
                            >
                                {t('portal.parent.scope_selected_child')}
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant={scope === 'all' ? 'default' : 'outline'}
                                onClick={() => handleScopeChange('all')}
                            >
                                {t('portal.parent.scope_all_children')}
                            </Button>
                        </div>
                    ) : undefined
                }
            />

            <ChildSwitcherBar
                childrenList={children}
                selectedChild={selectedChild}
                extraParams={{ scope }}
            />

            {access_state !== 'available' ? (
                renderAccessState()
            ) : (
                <>
                    {/* KPI Summary */}
                    {summary && (
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <Card>
                                <CardContent className="p-4">
                                    <p className="text-xs text-muted-foreground">{t('portal.parent.total_paid')}</p>
                                    <p className="mt-1 text-xl font-bold text-emerald-700" dir="ltr">
                                        {formatCurrency(summary.total_paid, currency_code, locale)}
                                    </p>
                                    {Number(summary.total_refunded ?? 0) > 0 && (
                                        <p className="mt-1 text-[11px] text-muted-foreground" dir="ltr">
                                            {isAr ? 'إجمالي:' : 'Gross:'}{' '}
                                            {formatCurrency(Number(summary.gross_paid ?? summary.total_paid), currency_code, locale)}{' '}
                                            • {isAr ? 'مسترد:' : 'Refunded:'}{' '}
                                            {formatCurrency(Number(summary.total_refunded), currency_code, locale)}
                                        </p>
                                    )}
                                </CardContent>
                            </Card>
                            <Card>
                                <CardContent className="p-4">
                                    <p className="text-xs text-muted-foreground">
                                        {t('portal.parent.payments_count_label')}
                                    </p>
                                    <p className="mt-1 text-xl font-bold">{summary.payments_count}</p>
                                </CardContent>
                            </Card>
                            <Card>
                                <CardContent className="p-4">
                                    <p className="text-xs text-muted-foreground">
                                        {t('portal.parent.receipts_count_label')}
                                    </p>
                                    <p className="mt-1 text-xl font-bold">{summary.receipts_count}</p>
                                </CardContent>
                            </Card>
                            <Card>
                                <CardContent className="p-4">
                                    <p className="text-xs text-muted-foreground">
                                        {t('portal.parent.last_payment_label')}
                                    </p>
                                    <p className="mt-1 text-sm font-semibold">
                                        {summary.last_payment_at
                                            ? formatDateTime(summary.last_payment_at, locale)
                                            : '—'}
                                    </p>
                                </CardContent>
                            </Card>
                        </div>
                    )}

                    {/* Payments History Table */}
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <CreditCard className="size-4 text-primary" />
                                {t('portal.parent.payments_history_section')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {payments.length === 0 ? (
                                <p className="py-8 text-center text-sm text-muted-foreground">
                                    {t('portal.parent.no_payments')}
                                </p>
                            ) : (
                                <div className="overflow-x-auto rounded-lg border">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>{t('portal.parent.reference_col')}</TableHead>
                                                {scope === 'all' && (
                                                    <TableHead>{t('portal.parent.student_label')}</TableHead>
                                                )}
                                                <TableHead>{t('portal.parent.payment_method_col')}</TableHead>
                                                <TableHead className="text-end">
                                                    {t('portal.parent.amount_col')}
                                                </TableHead>
                                                <TableHead>{t('portal.parent.date_time_col')}</TableHead>
                                                <TableHead>{t('portal.parent.status_col')}</TableHead>
                                                <TableHead className="text-end">
                                                    {t('portal.parent.receipt_col')}
                                                </TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {payments.map((tx) => (
                                                <TableRow key={tx.id}>
                                                    <TableCell className="font-mono text-xs">{tx.reference}</TableCell>
                                                    {scope === 'all' && (
                                                        <TableCell>
                                                            {pickLocale(isAr, tx.student_name_en, tx.student_name_ar)}
                                                        </TableCell>
                                                    )}
                                                    <TableCell>
                                                        {pickLocale(isAr, tx.payment_method_en, tx.payment_method_ar)}
                                                    </TableCell>
                                                    <TableCell className="text-end font-mono font-semibold">
                                                        {formatCurrency(tx.amount, tx.currency_code, locale)}
                                                    </TableCell>
                                                    <TableCell className="text-xs">
                                                        {formatDateTime(tx.confirmed_at ?? tx.created_at, locale)}
                                                    </TableCell>
                                                    <TableCell>
                                                        <Badge variant="secondary">{tx.status}</Badge>
                                                    </TableCell>
                                                    <TableCell className="text-end">
                                                        {tx.receipt_download_url ? (
                                                            <Button variant="ghost" size="sm" asChild>
                                                                <a href={tx.receipt_download_url}>
                                                                    <Download className="me-1 size-3.5" />
                                                                    {t('portal.parent.download_pdf')}
                                                                </a>
                                                            </Button>
                                                        ) : (
                                                            <span className="text-xs text-muted-foreground">—</span>
                                                        )}
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    {/* Manual Refunds (F-10) */}
                    {manual_refunds.length > 0 && (
                        <Card>
                            <CardHeader className="pb-3">
                                <CardTitle className="text-base">
                                    {isAr ? 'المبالغ المستردة المسجلة' : 'Recorded Refunds'}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <div className="overflow-x-auto rounded-lg border">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>{isAr ? 'رقم الاسترداد' : 'Refund #'}</TableHead>
                                                <TableHead>{isAr ? 'الطريقة' : 'Method'}</TableHead>
                                                <TableHead>{isAr ? 'التاريخ' : 'Date'}</TableHead>
                                                <TableHead>{isAr ? 'السبب' : 'Reason'}</TableHead>
                                                <TableHead className="text-end">{isAr ? 'المبلغ' : 'Amount'}</TableHead>
                                                <TableHead>{isAr ? 'الحالة' : 'Status'}</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {manual_refunds.map((rf) => (
                                                <TableRow key={rf.id}>
                                                    <TableCell className="font-mono text-xs">{rf.refund_number}</TableCell>
                                                    <TableCell className="text-xs capitalize">{rf.refund_method.replace('_', ' ')}</TableCell>
                                                    <TableCell className="text-xs" dir="ltr">{rf.refund_date ?? '—'}</TableCell>
                                                    <TableCell className="text-xs">{rf.reason}</TableCell>
                                                    <TableCell className="text-end font-mono font-semibold text-rose-700" dir="ltr">
                                                        {formatCurrency(Number(rf.amount), rf.currency_code, locale)}
                                                    </TableCell>
                                                    <TableCell>
                                                        <Badge variant="outline">{rf.status}</Badge>
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {/* Online Payment Attempts (F-11) */}
                    {payment_attempts.length > 0 && (
                        <Card>
                            <CardHeader className="pb-3">
                                <CardTitle className="text-base">
                                    {isAr ? 'محاولات الدفع الإلكتروني' : 'Online Payment Attempts'}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <div className="overflow-x-auto rounded-lg border">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>{isAr ? 'المرجع' : 'Reference'}</TableHead>
                                                <TableHead>{isAr ? 'البوابة' : 'Gateway'}</TableHead>
                                                <TableHead className="text-end">{isAr ? 'المبلغ' : 'Amount'}</TableHead>
                                                <TableHead>{isAr ? 'الحالة' : 'Status'}</TableHead>
                                                <TableHead>{isAr ? 'ملاحظة' : 'Note'}</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {payment_attempts.map((att) => (
                                                <TableRow key={att.id}>
                                                    <TableCell className="font-mono text-xs">{att.attempt_reference}</TableCell>
                                                    <TableCell className="text-xs">{att.gateway_code}</TableCell>
                                                    <TableCell className="text-end font-mono text-xs" dir="ltr">
                                                        {formatCurrency(Number(att.amount), att.currency_code, locale)}
                                                    </TableCell>
                                                    <TableCell>
                                                        <Badge variant="secondary">{att.status}</Badge>
                                                    </TableCell>
                                                    <TableCell className="text-xs text-muted-foreground">
                                                        {att.failure_reason ?? '—'}
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {/* Receipts & Financial Documents */}
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <FileText className="size-4 text-primary" />
                                {t('portal.parent.receipts_section')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {receipts.length === 0 ? (
                                <p className="py-8 text-center text-sm text-muted-foreground">
                                    {t('portal.parent.no_receipts')}
                                </p>
                            ) : (
                                <div className="space-y-2.5">
                                    {receipts.map((doc) => (
                                        <div
                                            key={doc.id}
                                            className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3.5"
                                        >
                                            <div className="min-w-0">
                                                <div className="flex items-center gap-2">
                                                    <span className="font-mono text-sm font-semibold">
                                                        {doc.document_number}
                                                    </span>
                                                    <Badge variant="outline">{doc.document_type}</Badge>
                                                </div>
                                                <p className="mt-0.5 text-xs text-muted-foreground">
                                                    {pickLocale(isAr, doc.student_name_en, doc.student_name_ar)} •{' '}
                                                    {formatDateTime(doc.issued_at, locale)}
                                                    {doc.amount !== null
                                                        ? ` • ${formatCurrency(doc.amount, doc.currency_code, locale)}`
                                                        : ''}
                                                </p>
                                            </div>
                                            <Button variant="outline" size="sm" asChild>
                                                <a href={doc.download_url}>
                                                    <Download className="me-1.5 size-4" />
                                                    {t('portal.parent.download_pdf')}
                                                </a>
                                            </Button>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </>
            )}
        </div>
    );
}
