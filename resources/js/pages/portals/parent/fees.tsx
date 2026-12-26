import { Head } from '@inertiajs/react';
import {
    AlertCircle,
    Download,
    FileSpreadsheet,
    Lock,
    Percent,
    ReceiptText,
    ShieldAlert,
    Users,
    Wallet,
} from 'lucide-react';
import { useState } from 'react';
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
import { formatCurrency, formatShortDate, pickLocale, withChildQuery } from './types';

type AccountSummary = {
    has_account: boolean;
    account_number: string | null;
    currency_code: string;
    total_charged: number;
    total_discounted: number;
    total_paid: number;
    total_refunded: number;
    balance: number;
    outstanding_balance: number;
    overdue_balance: number;
    unallocated_credit: number;
    status: string;
};

type InvoiceLineItem = {
    id: number;
    description_en: string;
    description_ar: string;
    quantity: number;
    unit_price: number;
    discount_amount: number;
    line_total: number;
};

type InvoiceItem = {
    id: number;
    invoice_number: string;
    academic_year_en: string;
    academic_year_ar: string;
    issue_date: string;
    due_date: string | null;
    subtotal: number;
    discount_total: number;
    tax_total: number;
    total_amount: number;
    paid_amount: number;
    outstanding_amount: number;
    currency_code: string;
    status: string;
    notes: string | null;
    document_id: number | null;
    download_url: string | null;
    items: InvoiceLineItem[];
};

type InstallmentItem = {
    id: number;
    plan_id: number;
    plan_number: string;
    plan_name_en: string;
    plan_name_ar: string;
    sequence_number: number;
    due_date: string;
    grace_until_date: string | null;
    amount_due: number;
    paid_amount: number;
    remaining_amount: number;
    status: string;
    is_overdue: boolean;
    paid_at: string | null;
};

type ChargeItem = {
    id: number;
    charge_number: string;
    description_en: string;
    description_ar: string;
    original_amount: number;
    discount_amount: number;
    tax_amount: number;
    final_amount: number;
    paid_amount: number;
    remaining_amount: number;
    currency_code: string;
    due_date: string | null;
    status: string;
};

type DiscountItem = {
    id: number;
    charge_number: string;
    charge_description_en: string;
    charge_description_ar: string;
    discount_name_en: string;
    discount_name_ar: string;
    discount_type: string;
    value: number;
    calculated_amount: number;
    status: string;
    reason: string | null;
    approved_at: string | null;
};

type MultiChildSummary = {
    guardian_id: number;
    currency_code: string;
    children_count: number;
    total_charged: number;
    total_discounted: number;
    total_paid: number;
    total_outstanding: number;
    total_overdue: number;
    children_breakdown: Array<{
        student_id: number;
        student_number: string | null;
        full_name_en: string;
        full_name_ar: string;
        account_number: string | null;
        total_charged: number;
        total_discounted: number;
        total_paid: number;
        outstanding_balance: number;
        overdue_balance: number;
        currency_code: string;
    }>;
};

type Props = ParentPortalBaseProps & {
    access_state: FinanceAccessState;
    currency_code: string;
    account_summary: AccountSummary | null;
    invoices: InvoiceItem[];
    installments: InstallmentItem[];
    charges: ChargeItem[];
    discounts: DiscountItem[];
    multi_child_summary: MultiChildSummary | null;
};

export default function ParentFeesPage({
    children,
    selectedChild,
    selected_child_id,
    access_state,
    currency_code,
    account_summary,
    invoices,
    installments,
    charges,
    discounts,
    multi_child_summary,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [activeTab, setActiveTab] = useState<'invoices' | 'installments' | 'charges' | 'discounts'>('invoices');

    useBreadcrumbs([
        { title: t('portal.parent.title'), href: withChildQuery('/portal/parent', selected_child_id) },
        { title: t('portal.parent.fees_title'), href: withChildQuery('/portal/parent/fees', selected_child_id) },
    ]);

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

    const tabs = [
        { key: 'invoices', label: t('portal.parent.tab_invoices'), count: invoices.length },
        { key: 'installments', label: t('portal.parent.tab_installments'), count: installments.length },
        { key: 'charges', label: t('portal.parent.tab_charges'), count: charges.length },
        { key: 'discounts', label: t('portal.parent.tab_discounts'), count: discounts.length },
    ] as const;

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.fees_title')} />

            <PageHeader
                title={t('portal.parent.fees_title')}
                description={t('portal.parent.fees_subtitle')}
            />

            <ChildSwitcherBar childrenList={children} selectedChild={selectedChild} />

            {access_state !== 'available' ? (
                renderAccessState()
            ) : (
                <>
                    {/* Multi-child Payer Summary Strip */}
                    {multi_child_summary && multi_child_summary.children_count > 1 && (
                        <Card className="border-primary/20 bg-muted/20">
                            <CardHeader className="pb-2">
                                <CardTitle className="flex items-center gap-2 text-sm font-semibold">
                                    <Users className="size-4 text-primary" />
                                    {t('portal.parent.multi_child_payer_summary')} (
                                    {multi_child_summary.children_count})
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <p className="text-xs text-muted-foreground">{t('portal.parent.total_charged')}</p>
                                    <p className="font-semibold">
                                        {formatCurrency(
                                            multi_child_summary.total_charged,
                                            multi_child_summary.currency_code,
                                            locale,
                                        )}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-xs text-muted-foreground">{t('portal.parent.total_paid')}</p>
                                    <p className="font-semibold text-emerald-700">
                                        {formatCurrency(
                                            multi_child_summary.total_paid,
                                            multi_child_summary.currency_code,
                                            locale,
                                        )}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-xs text-muted-foreground">
                                        {t('portal.parent.total_outstanding')}
                                    </p>
                                    <p className="font-semibold">
                                        {formatCurrency(
                                            multi_child_summary.total_outstanding,
                                            multi_child_summary.currency_code,
                                            locale,
                                        )}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-xs text-muted-foreground">{t('portal.parent.total_overdue')}</p>
                                    <p
                                        className={`font-semibold ${
                                            multi_child_summary.total_overdue > 0 ? 'text-rose-700' : ''
                                        }`}
                                    >
                                        {formatCurrency(
                                            multi_child_summary.total_overdue,
                                            multi_child_summary.currency_code,
                                            locale,
                                        )}
                                    </p>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {/* Selected Child Financial KPIs */}
                    {account_summary && (
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                            <Card>
                                <CardContent className="p-4">
                                    <p className="text-xs text-muted-foreground">{t('portal.parent.total_charged')}</p>
                                    <p className="mt-1 text-lg font-bold">
                                        {formatCurrency(account_summary.total_charged, currency_code, locale)}
                                    </p>
                                </CardContent>
                            </Card>
                            <Card>
                                <CardContent className="p-4">
                                    <p className="text-xs text-muted-foreground">
                                        {t('portal.parent.total_discounted')}
                                    </p>
                                    <p className="mt-1 text-lg font-bold text-sky-700">
                                        {formatCurrency(account_summary.total_discounted, currency_code, locale)}
                                    </p>
                                </CardContent>
                            </Card>
                            <Card>
                                <CardContent className="p-4">
                                    <p className="text-xs text-muted-foreground">{t('portal.parent.total_paid')}</p>
                                    <p className="mt-1 text-lg font-bold text-emerald-700">
                                        {formatCurrency(account_summary.total_paid, currency_code, locale)}
                                    </p>
                                </CardContent>
                            </Card>
                            <Card>
                                <CardContent className="p-4">
                                    <p className="text-xs text-muted-foreground">
                                        {t('portal.parent.total_outstanding')}
                                    </p>
                                    <p className="mt-1 text-lg font-bold">
                                        {formatCurrency(account_summary.outstanding_balance, currency_code, locale)}
                                    </p>
                                </CardContent>
                            </Card>
                            <Card className={account_summary.overdue_balance > 0 ? 'border-rose-200' : undefined}>
                                <CardContent className="p-4">
                                    <p className="text-xs text-muted-foreground">{t('portal.parent.total_overdue')}</p>
                                    <p
                                        className={`mt-1 text-lg font-bold ${
                                            account_summary.overdue_balance > 0 ? 'text-rose-700' : ''
                                        }`}
                                    >
                                        {formatCurrency(account_summary.overdue_balance, currency_code, locale)}
                                    </p>
                                </CardContent>
                            </Card>
                        </div>
                    )}

                    {/* Tabs */}
                    <div className="flex flex-wrap gap-2">
                        {tabs.map((tab) => (
                            <Button
                                key={tab.key}
                                type="button"
                                size="sm"
                                variant={activeTab === tab.key ? 'default' : 'outline'}
                                onClick={() => setActiveTab(tab.key)}
                            >
                                {tab.label}
                                <Badge variant="secondary" className="ms-1.5 px-1.5 text-[11px]">
                                    {tab.count}
                                </Badge>
                            </Button>
                        ))}
                    </div>

                    {/* Invoices Tab */}
                    {activeTab === 'invoices' && (
                        <div className="space-y-4">
                            {invoices.length === 0 ? (
                                <EmptyState
                                    icon={ReceiptText}
                                    title={t('portal.parent.no_invoices')}
                                />
                            ) : (
                                invoices.map((inv) => (
                                    <Card key={inv.id}>
                                        <CardHeader className="pb-3">
                                            <div className="flex flex-wrap items-center justify-between gap-3">
                                                <div>
                                                    <CardTitle className="flex items-center gap-2 text-base">
                                                        <span className="font-mono">{inv.invoice_number}</span>
                                                        <Badge variant="outline">{inv.status}</Badge>
                                                    </CardTitle>
                                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                                        {pickLocale(isAr, inv.academic_year_en, inv.academic_year_ar)} •{' '}
                                                        {t('portal.parent.issue_date')}:{' '}
                                                        {formatShortDate(inv.issue_date, locale)}
                                                        {inv.due_date
                                                            ? ` • ${t('portal.parent.due_date')}: ${formatShortDate(inv.due_date, locale)}`
                                                            : ''}
                                                    </p>
                                                </div>
                                                <div className="flex items-center gap-3">
                                                    <div className="text-end">
                                                        <p className="text-xs text-muted-foreground">
                                                            {t('portal.parent.total_amount')}
                                                        </p>
                                                        <p className="font-bold">
                                                            {formatCurrency(inv.total_amount, inv.currency_code, locale)}
                                                        </p>
                                                    </div>
                                                    {inv.download_url && (
                                                        <Button variant="outline" size="sm" asChild>
                                                            <a href={inv.download_url}>
                                                                <Download className="me-1.5 size-4" />
                                                                {t('portal.parent.download_pdf')}
                                                            </a>
                                                        </Button>
                                                    )}
                                                </div>
                                            </div>
                                        </CardHeader>
                                        {inv.items.length > 0 && (
                                            <CardContent className="pt-0">
                                                <div className="overflow-x-auto rounded-lg border">
                                                    <Table>
                                                        <TableHeader>
                                                            <TableRow>
                                                                <TableHead>{t('portal.parent.description_col')}</TableHead>
                                                                <TableHead>{t('portal.parent.qty_col')}</TableHead>
                                                                <TableHead className="text-end">
                                                                    {t('portal.parent.amount_col')}
                                                                </TableHead>
                                                            </TableRow>
                                                        </TableHeader>
                                                        <TableBody>
                                                            {inv.items.map((line) => (
                                                                <TableRow key={line.id}>
                                                                    <TableCell>
                                                                        {pickLocale(
                                                                            isAr,
                                                                            line.description_en,
                                                                            line.description_ar,
                                                                        )}
                                                                    </TableCell>
                                                                    <TableCell>{line.quantity}</TableCell>
                                                                    <TableCell className="text-end font-mono">
                                                                        {formatCurrency(
                                                                            line.line_total,
                                                                            inv.currency_code,
                                                                            locale,
                                                                        )}
                                                                    </TableCell>
                                                                </TableRow>
                                                            ))}
                                                        </TableBody>
                                                    </Table>
                                                </div>
                                            </CardContent>
                                        )}
                                    </Card>
                                ))
                            )}
                        </div>
                    )}

                    {/* Installments Tab */}
                    {activeTab === 'installments' && (
                        <Card>
                            <CardContent className="p-4">
                                {installments.length === 0 ? (
                                    <EmptyState icon={Wallet} title={t('portal.parent.no_installments')} />
                                ) : (
                                    <div className="overflow-x-auto rounded-lg border">
                                        <Table>
                                            <TableHeader>
                                                <TableRow>
                                                    <TableHead>{t('portal.parent.plan_col')}</TableHead>
                                                    <TableHead>{t('portal.parent.due_date')}</TableHead>
                                                    <TableHead className="text-end">
                                                        {t('portal.parent.amount_col')}
                                                    </TableHead>
                                                    <TableHead className="text-end">
                                                        {t('portal.parent.paid_col')}
                                                    </TableHead>
                                                    <TableHead className="text-end">
                                                        {t('portal.parent.remaining_col')}
                                                    </TableHead>
                                                    <TableHead>{t('portal.parent.status_col')}</TableHead>
                                                </TableRow>
                                            </TableHeader>
                                            <TableBody>
                                                {installments.map((inst) => (
                                                    <TableRow key={inst.id}>
                                                        <TableCell className="font-medium">
                                                            {pickLocale(isAr, inst.plan_name_en, inst.plan_name_ar) ||
                                                                inst.plan_number}{' '}
                                                            #{inst.sequence_number}
                                                        </TableCell>
                                                        <TableCell className="text-xs">
                                                            {formatShortDate(inst.due_date, locale)}
                                                        </TableCell>
                                                        <TableCell className="text-end font-mono">
                                                            {formatCurrency(inst.amount_due, currency_code, locale)}
                                                        </TableCell>
                                                        <TableCell className="text-end font-mono text-emerald-700">
                                                            {formatCurrency(inst.paid_amount, currency_code, locale)}
                                                        </TableCell>
                                                        <TableCell className="text-end font-mono">
                                                            {formatCurrency(
                                                                inst.remaining_amount,
                                                                currency_code,
                                                                locale,
                                                            )}
                                                        </TableCell>
                                                        <TableCell>
                                                            <div className="flex items-center gap-1.5">
                                                                <Badge
                                                                    variant={
                                                                        inst.is_overdue ? 'destructive' : 'secondary'
                                                                    }
                                                                >
                                                                    {inst.status}
                                                                </Badge>
                                                                {inst.is_overdue && (
                                                                    <Badge variant="destructive" className="gap-1">
                                                                        <AlertCircle className="size-3" />
                                                                        {t('portal.parent.overdue_label')}
                                                                    </Badge>
                                                                )}
                                                            </div>
                                                        </TableCell>
                                                    </TableRow>
                                                ))}
                                            </TableBody>
                                        </Table>
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    )}

                    {/* Charges Tab */}
                    {activeTab === 'charges' && (
                        <Card>
                            <CardContent className="p-4">
                                {charges.length === 0 ? (
                                    <EmptyState icon={FileSpreadsheet} title={t('portal.parent.no_charges')} />
                                ) : (
                                    <div className="overflow-x-auto rounded-lg border">
                                        <Table>
                                            <TableHeader>
                                                <TableRow>
                                                    <TableHead>{t('portal.parent.description_col')}</TableHead>
                                                    <TableHead>{t('portal.parent.due_date')}</TableHead>
                                                    <TableHead className="text-end">
                                                        {t('portal.parent.amount_col')}
                                                    </TableHead>
                                                    <TableHead className="text-end">
                                                        {t('portal.parent.remaining_col')}
                                                    </TableHead>
                                                    <TableHead>{t('portal.parent.status_col')}</TableHead>
                                                </TableRow>
                                            </TableHeader>
                                            <TableBody>
                                                {charges.map((ch) => (
                                                    <TableRow key={ch.id}>
                                                        <TableCell>
                                                            <p className="font-medium">
                                                                {pickLocale(isAr, ch.description_en, ch.description_ar)}
                                                            </p>
                                                            <p className="font-mono text-xs text-muted-foreground">
                                                                {ch.charge_number}
                                                            </p>
                                                        </TableCell>
                                                        <TableCell className="text-xs">
                                                            {formatShortDate(ch.due_date, locale)}
                                                        </TableCell>
                                                        <TableCell className="text-end font-mono">
                                                            {formatCurrency(ch.final_amount, ch.currency_code, locale)}
                                                        </TableCell>
                                                        <TableCell className="text-end font-mono">
                                                            {formatCurrency(
                                                                ch.remaining_amount,
                                                                ch.currency_code,
                                                                locale,
                                                            )}
                                                        </TableCell>
                                                        <TableCell>
                                                            <Badge variant="outline">{ch.status}</Badge>
                                                        </TableCell>
                                                    </TableRow>
                                                ))}
                                            </TableBody>
                                        </Table>
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    )}

                    {/* Discounts Tab */}
                    {activeTab === 'discounts' && (
                        <Card>
                            <CardContent className="p-4">
                                {discounts.length === 0 ? (
                                    <EmptyState icon={Percent} title={t('portal.parent.no_discounts')} />
                                ) : (
                                    <div className="space-y-3">
                                        {discounts.map((disc) => (
                                            <div
                                                key={disc.id}
                                                className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3.5"
                                            >
                                                <div className="space-y-0.5">
                                                    <p className="font-semibold">
                                                        {pickLocale(isAr, disc.discount_name_en, disc.discount_name_ar)}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {pickLocale(
                                                            isAr,
                                                            disc.charge_description_en,
                                                            disc.charge_description_ar,
                                                        )}{' '}
                                                        ({disc.charge_number})
                                                    </p>
                                                    {disc.reason && (
                                                        <p className="text-xs text-muted-foreground">{disc.reason}</p>
                                                    )}
                                                </div>
                                                <Badge variant="secondary" className="font-mono text-sm">
                                                    -{formatCurrency(disc.calculated_amount, currency_code, locale)}
                                                </Badge>
                                            </div>
                                        ))}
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
