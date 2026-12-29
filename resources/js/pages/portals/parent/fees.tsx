import { Head, router } from '@inertiajs/react';
import {
    AlertCircle,
    CreditCard,
    Download,
    FileSpreadsheet,
    Loader2,
    Lock,
    Percent,
    ReceiptText,
    ShieldAlert,
    Smartphone,
    Users,
    Wallet,
} from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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
    has_installment_plan?: boolean;
    allowed_online_methods?: 'card_only' | 'wallet_only' | 'both';
    gateway_name_en?: string | null;
    gateway_name_ar?: string | null;
    notes: string | null;
    document_id: number | null;
    download_url: string | null;
    items: InvoiceLineItem[];
};

type InstallmentItem = {
    id: number;
    invoice_id?: number | null;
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
    allowed_online_methods?: 'card_only' | 'wallet_only' | 'both';
    gateway_name_en?: string | null;
    gateway_name_ar?: string | null;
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

type OptionalFeeItem = {
    id: number;
    name_en: string;
    name_ar: string;
    amount: number;
    currency_code: string;
    expires_at: string | null;
    is_paid: boolean;
    allowed_online_methods: 'card_only' | 'wallet_only' | 'both';
    gateway_name_en: string | null;
    gateway_name_ar: string | null;
};

type AllChildrenOverview = {
    by_currency: Array<{
        currency_code: string;
        total_fees: string;
        total_discounts: string;
        gross_paid: string;
        refunded: string;
        net_paid: string;
        remaining_balance: string;
        overdue_amount: string;
        upcoming_installments_total: string;
    }>;
    children: Array<{
        student_id: number;
        student_number: string;
        name_en: string;
        name_ar: string;
        currency_code: string;
        total_fees: string;
        total_discounts: string;
        gross_paid: string;
        refunded: string;
        net_paid: string;
        remaining_balance: string;
        overdue_amount: string;
        upcoming_installments_total: string;
    }>;
    academic_years: Array<{
        id: number;
        name_en: string;
        name_ar: string;
        is_current: boolean;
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
    active_optional_fees?: OptionalFeeItem[];
    multi_child_summary: MultiChildSummary | null;
    all_children_overview?: AllChildrenOverview;
    selected_academic_year_id?: number | null;
    all_children_installments?: Array<
        InstallmentItem & { child_name_en?: string; child_name_ar?: string; currency_code?: string }
    >;
    is_all_children?: boolean;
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
    active_optional_fees = [],
    multi_child_summary,
    all_children_overview,
    selected_academic_year_id = null,
    is_all_children = false,
    all_children_installments = [],
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [activeTab, setActiveTab] = useState<'invoices' | 'installments' | 'charges' | 'discounts'>('invoices');
    const [payDialogOpen, setPayDialogOpen] = useState(false);
    const [payStudentId, setPayStudentId] = useState<number | null>(selectedChild?.id ?? null);
    const [payTarget, setPayTarget] = useState<{
        type: 'invoice' | 'installment' | 'optional_fee' | 'balance';
        invoiceId?: number | null;
        installmentId?: number | null;
        optionalFeeId?: number | null;
        label: string;
        amount: number;
        policy: 'card_only' | 'wallet_only' | 'both';
        gatewayName: string;
    } | null>(null);
    const [payMethod, setPayMethod] = useState<'card' | 'wallet'>('card');
    const [paySubmitting, setPaySubmitting] = useState(false);
    const [payNotice, setPayNotice] = useState<string | null>(null);
    const [unblockNote, setUnblockNote] = useState('');
    const [unblockBusy, setUnblockBusy] = useState(false);
    const [docTitle, setDocTitle] = useState('');
    const [docFile, setDocFile] = useState<File | null>(null);
    const [docBusy, setDocBusy] = useState(false);

    const handleRequestUnblock = () => {
        if (!selectedChild) return;
        setUnblockBusy(true);
        router.post(
            '/portal/parent/unblock-request',
            { student_id: selectedChild.id, note: unblockNote },
            {
                preserveScroll: true,
                onFinish: () => setUnblockBusy(false),
                onSuccess: () => setUnblockNote(''),
            },
        );
    };

    const handleUploadMissingDoc = (e: React.FormEvent) => {
        e.preventDefault();
        if (!selectedChild || !docFile || !docTitle.trim()) return;
        setDocBusy(true);
        router.post(
            '/portal/parent/missing-documents',
            { student_id: selectedChild.id, title: docTitle, file: docFile },
            {
                forceFormData: true,
                preserveScroll: true,
                onFinish: () => setDocBusy(false),
                onSuccess: () => {
                    setDocTitle('');
                    setDocFile(null);
                },
            },
        );
    };

    const unpaidChildren = (multi_child_summary?.children_breakdown ?? []).filter((c) => c.outstanding_balance > 0);

    const openLockedPayDialog = (opts: {
        type: 'invoice' | 'installment' | 'optional_fee' | 'balance';
        studentId?: number | null;
        invoiceId?: number | null;
        installmentId?: number | null;
        optionalFeeId?: number | null;
        label: string;
        amount: number;
        policy?: 'card_only' | 'wallet_only' | 'both';
        gatewayNameEn?: string | null;
        gatewayNameAr?: string | null;
    }) => {
        const resolvedId =
            opts.studentId ??
            selectedChild?.id ??
            unpaidChildren[0]?.student_id ??
            children[0]?.id ??
            null;
        const resolvedPolicy = opts.policy ?? 'both';
        const gatewayName = isAr
            ? opts.gatewayNameAr || opts.gatewayNameEn || 'بوابة الدفع المعتمدة'
            : opts.gatewayNameEn || opts.gatewayNameAr || 'School Payment Gateway';

        setPayStudentId(resolvedId);
        setPayTarget({
            type: opts.type,
            invoiceId: opts.invoiceId ?? null,
            installmentId: opts.installmentId ?? null,
            optionalFeeId: opts.optionalFeeId ?? null,
            label: opts.label,
            amount: opts.amount,
            policy: resolvedPolicy,
            gatewayName,
        });
        setPayMethod(resolvedPolicy === 'wallet_only' ? 'wallet' : 'card');
        setPayNotice(null);
        setPayDialogOpen(true);
    };

    const handlePayNowSubmit = async () => {
        const targetId = payStudentId ?? selectedChild?.id ?? null;
        if (!targetId || !payTarget || payTarget.amount <= 0) return;

        const effectiveMethod: 'card' | 'wallet' =
            payTarget.policy === 'card_only'
                ? 'card'
                : payTarget.policy === 'wallet_only'
                  ? 'wallet'
                  : payMethod;

        setPaySubmitting(true);
        setPayNotice(null);
        try {
            const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
            const response = await fetch('/portal/parent/payments/checkout', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    student_id: targetId,
                    ...(payTarget.invoiceId ? { invoice_id: payTarget.invoiceId } : {}),
                    ...(payTarget.installmentId ? { installment_id: payTarget.installmentId } : {}),
                    ...(payTarget.optionalFeeId ? { optional_fee_id: payTarget.optionalFeeId } : {}),
                    method: effectiveMethod,
                }),
            });
            const data = (await response.json()) as {
                configured?: boolean;
                message?: string;
                checkout_url?: string;
                callback_url?: string;
            };
            if (!response.ok) {
                setPayNotice(
                    data.message ??
                        (isAr
                            ? 'بوابة الدفع الإلكتروني غير مهيأة بعد. يرجى التواصل مع إدارة المدرسة.'
                            : 'Online payment gateway is not configured yet.'),
                );
                return;
            }
            if (data.checkout_url) {
                window.location.href = data.checkout_url;
            } else if (data.callback_url) {
                window.location.href = data.callback_url;
            }
        } catch {
            setPayNotice(isAr ? 'تعذر الاتصال ببوابة الدفع. حاول مرة أخرى.' : 'Unable to reach payment gateway. Please try again.');
        } finally {
            setPaySubmitting(false);
        }
    };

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
                actions={
                    all_children_overview && all_children_overview.academic_years.length > 0 ? (
                        <div className="flex items-center gap-2">
                            <label
                                htmlFor="parent-fees-year-select"
                                className="text-xs font-medium text-muted-foreground"
                            >
                                {isAr ? 'السنة الدراسية:' : 'Academic Year:'}
                            </label>
                            <select
                                id="parent-fees-year-select"
                                className="h-9 rounded-md border bg-white px-3 text-sm"
                                value={selected_academic_year_id ?? ''}
                                onChange={(e) => {
                                    const query: Record<string, string | number> = {};
                                    if (is_all_children) {
                                        query.child_id = 'all';
                                    } else if (selected_child_id) {
                                        query.child_id = selected_child_id;
                                    }
                                    if (e.target.value) {
                                        query.academic_year_id = e.target.value;
                                    }
                                    router.get('/portal/parent/fees', query, {
                                        preserveState: true,
                                        preserveScroll: true,
                                    });
                                }}
                                data-test="parent-fees-academic-year-select"
                            >
                                <option value="">{isAr ? 'جميع السنوات الدراسية' : 'All Academic Years'}</option>
                                {all_children_overview.academic_years.map((yr) => (
                                    <option key={yr.id} value={yr.id}>
                                        {isAr ? yr.name_ar : yr.name_en}
                                        {yr.is_current ? (isAr ? ' (الحالية)' : ' (Current)') : ''}
                                    </option>
                                ))}
                            </select>
                        </div>
                    ) : undefined
                }
            />

            <ChildSwitcherBar
                childrenList={children}
                selectedChild={selectedChild}
                allowAll={children.length > 1}
                isAllSelected={is_all_children}
            />

            {!is_all_children && selectedChild?.is_platform_suspended && (
                <div
                    className="space-y-3 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950"
                    role="alert"
                    data-test="parent-child-suspended-banner"
                >
                    <div className="flex items-start gap-3">
                        <Lock className="mt-0.5 size-5 shrink-0 text-amber-700" />
                        <div className="space-y-1">
                            <p className="font-bold">
                                {(() => {
                                    const st = selectedChild.platform_suspension_type || 'financial';
                                    if (st === 'missing_documents') {
                                        return isAr
                                            ? 'حساب الطالب موقوف مؤقتاً لنقص مستندات وأوراق رسمية'
                                            : 'Student Access Paused — Missing Official Documents';
                                    }
                                    if (st === 'disciplinary') {
                                        return isAr
                                            ? 'حساب الطالب موقوف مؤقتاً لأسباب سلوكية / تأديبية'
                                            : 'Student Access Paused — Disciplinary Hold';
                                    }
                                    if (st === 'administrative') {
                                        return isAr
                                            ? 'حساب الطالب موقوف لأسباب إدارية'
                                            : 'Student Access Paused — Administrative Hold';
                                    }
                                    if (st === 'other') {
                                        return isAr
                                            ? 'حساب الطالب موقوف مؤقتاً — يرجى مراجعة إدارة المدرسة'
                                            : 'Student Access Paused — Please Contact Administration';
                                    }
                                    return isAr
                                        ? 'حساب الطالب موقوف مؤقتاً لوجود مصروفات مستحقة'
                                        : 'Student Portal Access Temporarily Suspended Due to Overdue Fees';
                                })()}
                            </p>
                            {selectedChild.platform_suspended_reason && (
                                <p className="text-xs text-amber-900/90">
                                    {isAr ? 'ملاحظة الإدارة:' : 'Note:'} {selectedChild.platform_suspended_reason}
                                </p>
                            )}
                            {selectedChild.platform_suspended_until && (
                                <p className="text-xs font-medium text-sky-900" dir="ltr">
                                    {isAr ? 'تاريخ انتهاء الإيقاف:' : 'Expires:'}{' '}
                                    {formatShortDate(selectedChild.platform_suspended_until, locale)}
                                </p>
                            )}
                        </div>
                    </div>

                    {/* Financial Suspension: Parent "Request Platform Unblock" */}
                    {(selectedChild.platform_suspension_type === 'financial' || !selectedChild.platform_suspension_type) && (
                        <div className="flex flex-col gap-2 border-t border-amber-200 pt-3 sm:flex-row sm:items-center">
                            <Input
                                className="h-8 bg-white text-xs sm:max-w-xs"
                                placeholder={isAr ? 'ملاحظة للإدارة (مثال: تم السداد اليوم)...' : 'Optional note (e.g., Paid today)...'}
                                value={unblockNote}
                                onChange={(e) => setUnblockNote(e.target.value)}
                            />
                            <Button
                                type="button"
                                size="sm"
                                variant="default"
                                disabled={unblockBusy}
                                onClick={handleRequestUnblock}
                                data-test="parent-request-unblock-btn"
                            >
                                {isAr ? 'طلب فك إيقاف المنصة' : 'Request Platform Unblock'}
                            </Button>
                            {selectedChild.unblock_requested_at && (
                                <Badge variant="secondary" className="text-[11px]">
                                    {isAr ? 'تم إرسال طلب فك الإيقاف' : 'Unblock Request Sent'}
                                </Badge>
                            )}
                        </div>
                    )}

                    {/* Missing Documents Suspension: Direct Upload + Originals Notice */}
                    {selectedChild.platform_suspension_type === 'missing_documents' && (
                        <form
                            onSubmit={handleUploadMissingDoc}
                            className="space-y-2 border-t border-amber-200 pt-3"
                            data-test="parent-missing-docs-form"
                        >
                            <p className="text-xs font-medium text-amber-950">
                                {isAr
                                    ? 'يمكنك رفع صورة المستندات الناقصة هنا للمراجعة السريعة، مع ضرورة تسليم أصول الأوراق لإدارة شؤون الطلاب بالمدرسة.'
                                    : 'Upload copies of the missing documents below for review. Please note that original documents must also be delivered to Student Affairs.'}
                            </p>
                            <div className="grid gap-2 sm:grid-cols-3">
                                <Input
                                    className="h-8 bg-white text-xs"
                                    placeholder={isAr ? 'اسم المستند (مثال: شهادة الميلاد)' : 'Document title (e.g., Birth Certificate)'}
                                    value={docTitle}
                                    onChange={(e) => setDocTitle(e.target.value)}
                                    required
                                />
                                <Input
                                    type="file"
                                    accept=".pdf,image/*"
                                    className="h-8 bg-white text-xs"
                                    onChange={(e) => setDocFile(e.target.files?.[0] ?? null)}
                                    required
                                />
                                <Button type="submit" size="sm" disabled={docBusy}>
                                    {isAr ? 'رفع المستند المطلوب' : 'Upload Missing Document'}
                                </Button>
                            </div>
                        </form>
                    )}
                </div>
            )}

            {access_state !== 'available' ? (
                renderAccessState()
            ) : (
                <>
                    {/* High-Clarity Top Tuition Summary Hero Card */}
                    {(() => {
                        const effectiveInstallments = is_all_children ? all_children_installments : installments;
                        const nextDue = effectiveInstallments
                            .filter((i) => i.remaining_amount > 0)
                            .sort((a, b) => a.due_date.localeCompare(b.due_date))[0];
                        const totalDue = is_all_children && multi_child_summary
                            ? multi_child_summary.total_outstanding
                            : (account_summary?.outstanding_balance ?? 0);
                        const totalPaid = is_all_children && multi_child_summary
                            ? multi_child_summary.total_paid
                            : (account_summary?.total_paid ?? 0);

                        return (
                            <Card
                                className="overflow-hidden border-2 border-primary/20 bg-gradient-to-r from-primary/10 via-primary/5 to-white shadow-xs"
                                data-test="parent-fees-hero-summary"
                            >
                                <CardContent className="grid gap-4 p-5 sm:grid-cols-3 md:p-6">
                                    <div>
                                        <p className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                            {is_all_children
                                                ? isAr
                                                    ? 'إجمالي الرصيد المستحق (جميع الأبناء)'
                                                    : 'Total Balance Due (All Children)'
                                                : isAr
                                                  ? 'إجمالي الرصيد المستحق'
                                                  : 'Total Balance Due'}
                                        </p>
                                        <p className="mt-1.5 text-3xl font-extrabold tracking-tight text-foreground" dir="ltr">
                                            {formatCurrency(totalDue, currency_code, locale)}
                                        </p>
                                    </div>
                                    <div>
                                        <p className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                            {isAr ? 'إجمالي المدفوع' : 'Total Paid Amount'}
                                        </p>
                                        <p className="mt-1.5 text-3xl font-extrabold tracking-tight text-emerald-700" dir="ltr">
                                            {formatCurrency(totalPaid, currency_code, locale)}
                                        </p>
                                    </div>
                                    <div className="flex flex-col justify-between gap-2">
                                        <div>
                                            <p className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                                {isAr ? 'تاريخ استحقاق القسط القادم' : 'Next Installment Due Date'}
                                            </p>
                                            <p className="mt-1.5 text-2xl font-bold text-primary" dir="ltr">
                                                {nextDue ? formatShortDate(nextDue.due_date, locale) : isAr ? 'لا توجد أقساط مستحقة' : 'No Upcoming Due'}
                                            </p>
                                            {nextDue && (
                                                <p className="mt-0.5 text-xs text-muted-foreground" dir="ltr">
                                                    {formatCurrency(nextDue.remaining_amount, currency_code, locale)}
                                                </p>
                                            )}
                                        </div>
                                        {totalDue > 0 && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                className="mt-1 w-full sm:w-auto"
                                                onClick={() => {
                                                    const firstUnpaidInvoice = invoices.find((i) => i.outstanding_amount > 0);
                                                    if (!is_all_children && nextDue && nextDue.remaining_amount > 0) {
                                                        openLockedPayDialog({
                                                            type: 'installment',
                                                            installmentId: nextDue.id,
                                                            invoiceId: nextDue.invoice_id ?? null,
                                                            label: `${pickLocale(isAr, nextDue.plan_name_en, nextDue.plan_name_ar) || nextDue.plan_number} #${nextDue.sequence_number}`,
                                                            amount: nextDue.remaining_amount,
                                                            policy: nextDue.allowed_online_methods ?? 'both',
                                                            gatewayNameEn: nextDue.gateway_name_en,
                                                            gatewayNameAr: nextDue.gateway_name_ar,
                                                        });
                                                    } else if (!is_all_children && firstUnpaidInvoice) {
                                                        openLockedPayDialog({
                                                            type: 'invoice',
                                                            invoiceId: firstUnpaidInvoice.id,
                                                            label: firstUnpaidInvoice.invoice_number,
                                                            amount: firstUnpaidInvoice.outstanding_amount,
                                                            policy: firstUnpaidInvoice.allowed_online_methods ?? 'both',
                                                            gatewayNameEn: firstUnpaidInvoice.gateway_name_en,
                                                            gatewayNameAr: firstUnpaidInvoice.gateway_name_ar,
                                                        });
                                                    } else {
                                                        const firstChild = unpaidChildren[0];
                                                        openLockedPayDialog({
                                                            type: 'balance',
                                                            studentId: firstChild?.student_id ?? selectedChild?.id,
                                                            label: isAr ? 'الرصيد المستحق بالكامل' : 'Full Remaining Balance',
                                                            amount: firstChild?.outstanding_balance ?? totalDue,
                                                            policy: 'both',
                                                        });
                                                    }
                                                }}
                                                data-test="parent-pay-now-btn"
                                            >
                                                <CreditCard className="me-2 size-4" />
                                                {isAr ? 'ادفع الآن أونلاين' : 'Pay Now Online'}
                                            </Button>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        );
                    })()}

                    {/* Phase 5 (PF-1): Currency-Grouped All Children Overview & Per-Child Breakdown */}
                    {is_all_children && all_children_overview && all_children_overview.by_currency.length > 0 && (
                        <div className="space-y-4" data-test="parent-all-children-overview">
                            {all_children_overview.by_currency.map((group) => (
                                <Card key={group.currency_code} className="bg-white">
                                    <CardHeader className="pb-2">
                                        <CardTitle className="flex items-center justify-between text-sm font-semibold">
                                            <span>
                                                {isAr
                                                    ? `ملخص جميع الأبناء (${group.currency_code})`
                                                    : `All Children Financial Overview (${group.currency_code})`}
                                            </span>
                                            <Badge variant="outline">{group.currency_code}</Badge>
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent className="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                                        <div className="rounded-lg border p-3">
                                            <p className="text-xs text-muted-foreground">
                                                {isAr ? 'إجمالي الرسوم' : 'Total Fees'}
                                            </p>
                                            <p className="mt-1 font-mono text-base font-bold" dir="ltr">
                                                {formatCurrency(Number(group.total_fees), group.currency_code, locale)}
                                            </p>
                                        </div>
                                        <div className="rounded-lg border p-3">
                                            <p className="text-xs text-muted-foreground">
                                                {isAr ? 'الخصومات والإعفاءات' : 'Discounts'}
                                            </p>
                                            <p className="mt-1 font-mono text-base font-bold text-sky-700" dir="ltr">
                                                {formatCurrency(Number(group.total_discounts), group.currency_code, locale)}
                                            </p>
                                        </div>
                                        <div className="rounded-lg border p-3">
                                            <p className="text-xs text-muted-foreground">
                                                {isAr ? 'صافي المدفوع' : 'Net Paid'}
                                            </p>
                                            <p className="mt-1 font-mono text-base font-bold text-emerald-700" dir="ltr">
                                                {formatCurrency(Number(group.net_paid), group.currency_code, locale)}
                                            </p>
                                            {Number(group.refunded) > 0 && (
                                                <p className="mt-0.5 text-[11px] text-muted-foreground" dir="ltr">
                                                    {isAr ? 'مسترد:' : 'Refunded:'}{' '}
                                                    {formatCurrency(Number(group.refunded), group.currency_code, locale)}
                                                </p>
                                            )}
                                        </div>
                                        <div className="rounded-lg border p-3">
                                            <p className="text-xs text-muted-foreground">
                                                {isAr ? 'المتبقي' : 'Remaining'}
                                            </p>
                                            <p className="mt-1 font-mono text-base font-bold" dir="ltr">
                                                {formatCurrency(Number(group.remaining_balance), group.currency_code, locale)}
                                            </p>
                                        </div>
                                        <div className="rounded-lg border p-3">
                                            <p className="text-xs text-muted-foreground">
                                                {isAr ? 'المتأخرات' : 'Overdue'}
                                            </p>
                                            <p className="mt-1 font-mono text-base font-bold text-rose-700" dir="ltr">
                                                {formatCurrency(Number(group.overdue_amount), group.currency_code, locale)}
                                            </p>
                                        </div>
                                        <div className="rounded-lg border p-3">
                                            <p className="text-xs text-muted-foreground">
                                                {isAr ? 'أقساط قادمة' : 'Upcoming Installments'}
                                            </p>
                                            <p className="mt-1 font-mono text-base font-bold text-amber-700" dir="ltr">
                                                {formatCurrency(
                                                    Number(group.upcoming_installments_total),
                                                    group.currency_code,
                                                    locale,
                                                )}
                                            </p>
                                        </div>
                                    </CardContent>
                                </Card>
                            ))}

                            <Card className="bg-white">
                                <CardHeader className="pb-3">
                                    <CardTitle className="text-base">
                                        {isAr ? 'تفصيل الحسابات حسب كل طالب (حسابات منفصلة)' : 'Per-Child Financial Accounts'}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="p-0">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>{isAr ? 'الطالب' : 'Student'}</TableHead>
                                                <TableHead>{isAr ? 'إجمالي الرسوم' : 'Total Fees'}</TableHead>
                                                <TableHead>{isAr ? 'صافي المدفوع' : 'Net Paid'}</TableHead>
                                                <TableHead>{isAr ? 'المتبقي' : 'Remaining'}</TableHead>
                                                <TableHead>{isAr ? 'المتأخرات' : 'Overdue'}</TableHead>
                                                <TableHead className="text-end">{isAr ? 'التفاصيل' : 'Details'}</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {all_children_overview.children.map((childRow) => (
                                                <TableRow key={childRow.student_id}>
                                                    <TableCell className="font-medium">
                                                        {isAr ? childRow.name_ar || childRow.name_en : childRow.name_en}
                                                        <span className="ms-1.5 text-xs text-muted-foreground">
                                                            ({childRow.currency_code})
                                                        </span>
                                                    </TableCell>
                                                    <TableCell className="font-mono text-xs" dir="ltr">
                                                        {formatCurrency(Number(childRow.total_fees), childRow.currency_code, locale)}
                                                    </TableCell>
                                                    <TableCell className="font-mono text-xs text-emerald-700" dir="ltr">
                                                        {formatCurrency(Number(childRow.net_paid), childRow.currency_code, locale)}
                                                    </TableCell>
                                                    <TableCell className="font-mono text-xs font-semibold" dir="ltr">
                                                        {formatCurrency(Number(childRow.remaining_balance), childRow.currency_code, locale)}
                                                    </TableCell>
                                                    <TableCell className="font-mono text-xs text-rose-700" dir="ltr">
                                                        {formatCurrency(Number(childRow.overdue_amount), childRow.currency_code, locale)}
                                                    </TableCell>
                                                    <TableCell className="text-end">
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                router.get('/portal/parent/fees', {
                                                                    child_id: childRow.student_id,
                                                                    ...(selected_academic_year_id
                                                                        ? { academic_year_id: selected_academic_year_id }
                                                                        : {}),
                                                                })
                                                            }
                                                        >
                                                            {isAr ? 'عرض الحساب' : 'View Account'}
                                                        </Button>
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </CardContent>
                            </Card>
                        </div>
                    )}

                    {/* Unified Installments Table when All Children is active */}
                    {is_all_children && all_children_installments.length > 0 && (
                        <Card className="bg-white">
                            <CardHeader className="pb-3">
                                <CardTitle className="text-base">
                                    {isAr ? 'جدول الأقساط الموحد لجميع الأبناء' : 'Unified Installments Schedule (All Children)'}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="p-0">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>{isAr ? 'الطالب' : 'Child'}</TableHead>
                                            <TableHead>{isAr ? 'الخطة' : 'Plan'}</TableHead>
                                            <TableHead>{isAr ? 'تاريخ الاستحقاق' : 'Due Date'}</TableHead>
                                            <TableHead>{isAr ? 'المبلغ المتبقي' : 'Remaining'}</TableHead>
                                            <TableHead>{isAr ? 'الحالة' : 'Status'}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {all_children_installments.map((inst) => (
                                            <TableRow key={`all-${inst.id}`}>
                                                <TableCell className="font-medium">
                                                    {isAr ? inst.child_name_ar || inst.child_name_en : inst.child_name_en}
                                                </TableCell>
                                                <TableCell>{isAr ? inst.plan_name_ar : inst.plan_name_en}</TableCell>
                                                <TableCell dir="ltr">{formatShortDate(inst.due_date, locale)}</TableCell>
                                                <TableCell className="font-semibold" dir="ltr">
                                                    {formatCurrency(
                                                        inst.remaining_amount,
                                                        inst.currency_code || currency_code,
                                                        locale,
                                                    )}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge variant={inst.is_overdue ? 'destructive' : 'outline'}>
                                                        {inst.status}
                                                    </Badge>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </CardContent>
                        </Card>
                    )}

                    {/* Pillar 3: Active Optional Other Fees Card (Auto-hides expired offers) */}
                    {!is_all_children && active_optional_fees.length > 0 && (
                        <Card className="border-primary/20 bg-white" data-test="parent-other-fees-card">
                            <CardHeader className="pb-3">
                                <CardTitle className="text-base">
                                    {isAr ? 'مصروفات ومدفوعات أخرى اختيارية' : 'Other Optional Fees & Offerings'}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2.5">
                                {active_optional_fees.map((fee) => (
                                    <div
                                        key={fee.id}
                                        className="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-3.5"
                                    >
                                        <div className="space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="font-semibold">{isAr ? fee.name_ar : fee.name_en}</p>
                                                <Badge variant="secondary">{isAr ? 'اختياري' : 'Optional'}</Badge>
                                                {fee.is_paid && (
                                                    <Badge className="bg-emerald-600 text-white">{isAr ? 'تم السداد' : 'Paid'}</Badge>
                                                )}
                                            </div>
                                            {fee.expires_at && (
                                                <p className="text-xs text-muted-foreground" dir="ltr">
                                                    {isAr ? 'متاح حتى:' : 'Available until:'} {formatShortDate(fee.expires_at, locale)}
                                                </p>
                                            )}
                                        </div>
                                        <div className="flex items-center gap-3">
                                            <span className="font-bold" dir="ltr">
                                                {formatCurrency(fee.amount, fee.currency_code, locale)}
                                            </span>
                                            {!fee.is_paid && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    onClick={() =>
                                                        openLockedPayDialog({
                                                            type: 'optional_fee',
                                                            optionalFeeId: fee.id,
                                                            label: isAr ? fee.name_ar : fee.name_en,
                                                            amount: fee.amount,
                                                            policy: fee.allowed_online_methods,
                                                            gatewayNameEn: fee.gateway_name_en,
                                                            gatewayNameAr: fee.gateway_name_ar,
                                                        })
                                                    }
                                                    data-test={`pay-optional-fee-${fee.id}`}
                                                >
                                                    <CreditCard className="me-1.5 size-4" />
                                                    {isAr ? 'ادفع الآن' : 'Pay & Register'}
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    )}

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
                                                    {inv.outstanding_amount > 0 && (
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            onClick={() =>
                                                                openLockedPayDialog({
                                                                    type: 'invoice',
                                                                    invoiceId: inv.id,
                                                                    label: inv.invoice_number,
                                                                    amount: inv.outstanding_amount,
                                                                    policy: inv.allowed_online_methods ?? 'both',
                                                                    gatewayNameEn: inv.gateway_name_en,
                                                                    gatewayNameAr: inv.gateway_name_ar,
                                                                })
                                                            }
                                                            data-test={`pay-invoice-btn-${inv.id}`}
                                                        >
                                                            <CreditCard className="me-1.5 size-4" />
                                                            {isAr ? 'دفع الفاتورة بالكامل' : 'Pay Full Invoice'}
                                                        </Button>
                                                    )}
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
                                                    <TableHead className="text-end">{isAr ? 'الدفع' : 'Action'}</TableHead>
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
                                                        <TableCell className="text-end">
                                                            {inst.remaining_amount > 0 ? (
                                                                <Button
                                                                    type="button"
                                                                    size="sm"
                                                                    variant="outline"
                                                                    onClick={() =>
                                                                        openLockedPayDialog({
                                                                            type: 'installment',
                                                                            installmentId: inst.id,
                                                                            invoiceId: inst.invoice_id ?? null,
                                                                            label: `${pickLocale(isAr, inst.plan_name_en, inst.plan_name_ar) || inst.plan_number} #${inst.sequence_number}`,
                                                                            amount: inst.remaining_amount,
                                                                            policy: inst.allowed_online_methods ?? 'both',
                                                                            gatewayNameEn: inst.gateway_name_en,
                                                                            gatewayNameAr: inst.gateway_name_ar,
                                                                        })
                                                                    }
                                                                    data-test={`pay-installment-btn-${inst.id}`}
                                                                >
                                                                    <CreditCard className="me-1.5 size-3.5" />
                                                                    {isAr ? 'دفع القسط' : 'Pay Installment'}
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

            <Dialog open={payDialogOpen} onOpenChange={setPayDialogOpen}>
                <DialogContent className="sm:max-w-md" data-test="parent-locked-checkout-modal">
                    <DialogHeader>
                        <DialogTitle>{isAr ? 'تأكيد الدفع الإلكتروني' : 'Confirm Online Payment'}</DialogTitle>
                        <DialogDescription>
                            {isAr
                                ? 'المبلغ محدد تلقائياً حسب الفاتورة أو القسط المجدول ولا يمكن تعديله يدوياً.'
                                : 'The payable amount is fixed by the school schedule and cannot be edited manually.'}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="space-y-4 py-2">
                        {is_all_children && unpaidChildren.length > 0 && (
                            <div className="space-y-1.5">
                                <Label htmlFor="parent-pay-child">{isAr ? 'الطالب' : 'Student'}</Label>
                                <select
                                    id="parent-pay-child"
                                    className="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs"
                                    value={payStudentId ?? ''}
                                    onChange={(e) => {
                                        const nextId = Number(e.target.value);
                                        setPayStudentId(nextId);
                                        const found = unpaidChildren.find((c) => c.student_id === nextId);
                                        if (found && payTarget) {
                                            setPayTarget({ ...payTarget, amount: found.outstanding_balance });
                                        }
                                    }}
                                >
                                    {unpaidChildren.map((c) => (
                                        <option key={c.student_id} value={c.student_id}>
                                            {isAr ? c.full_name_ar || c.full_name_en : c.full_name_en} —{' '}
                                            {formatCurrency(c.outstanding_balance, c.currency_code, locale)}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        )}

                        {/* Locked Read-Only Scheduled Amount Card (NO custom amount input!) */}
                        {payTarget && (
                            <div
                                className="rounded-xl border-2 border-primary/20 bg-primary/5 p-4 text-center"
                                data-test="locked-payable-amount"
                            >
                                <p className="text-xs font-medium text-muted-foreground">{payTarget.label}</p>
                                <p className="mt-1 text-2xl font-extrabold tracking-tight text-primary" dir="ltr">
                                    {formatCurrency(payTarget.amount, currency_code, locale)}
                                </p>
                                <p className="mt-1 text-[11px] text-muted-foreground">
                                    {isAr ? 'مبلغ محدد من المدرسة (غير قابل للتعديل)' : 'Fixed school-scheduled amount (locked)'}
                                </p>
                            </div>
                        )}

                        {/* Dynamic Admin-Controlled Payment Method Policy */}
                        {payTarget?.policy === 'card_only' ? (
                            <div
                                className="flex items-center gap-2.5 rounded-xl border border-primary/25 bg-muted/30 p-3 text-xs font-medium"
                                data-test="policy-badge-card-only"
                            >
                                <CreditCard className="size-4 shrink-0 text-primary" />
                                <span>
                                    {isAr
                                        ? `طريقة الدفع المعتمدة: بطاقة بنكية عبر ${payTarget.gatewayName}`
                                        : `Approved Payment Method: Bank Card via ${payTarget.gatewayName}`}
                                </span>
                            </div>
                        ) : payTarget?.policy === 'wallet_only' ? (
                            <div
                                className="flex items-center gap-2.5 rounded-xl border border-primary/25 bg-muted/30 p-3 text-xs font-medium"
                                data-test="policy-badge-wallet-only"
                            >
                                <Smartphone className="size-4 shrink-0 text-primary" />
                                <span>
                                    {isAr
                                        ? `طريقة الدفع المعتمدة: محفظة إلكترونية عبر ${payTarget.gatewayName}`
                                        : `Approved Payment Method: Mobile Wallet via ${payTarget.gatewayName}`}
                                </span>
                            </div>
                        ) : (
                            <div className="space-y-1.5" data-test="policy-selector-both">
                                <Label>{isAr ? 'اختر وسيلة الدفع' : 'Choose Payment Method'}</Label>
                                <div className="grid grid-cols-2 gap-2">
                                    <Button
                                        type="button"
                                        variant={payMethod === 'card' ? 'default' : 'outline'}
                                        onClick={() => setPayMethod('card')}
                                        className="justify-start"
                                    >
                                        <CreditCard className="me-2 size-4" />
                                        {isAr ? 'بطاقة بنكية' : 'Bank Card'}
                                    </Button>
                                    <Button
                                        type="button"
                                        variant={payMethod === 'wallet' ? 'default' : 'outline'}
                                        onClick={() => setPayMethod('wallet')}
                                        className="justify-start"
                                    >
                                        <Smartphone className="me-2 size-4" />
                                        {isAr ? 'محفظة إلكترونية' : 'Mobile Wallet'}
                                    </Button>
                                </div>
                            </div>
                        )}

                        {payNotice && (
                            <div
                                className="flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900"
                                role="alert"
                            >
                                <AlertCircle className="mt-0.5 size-4 shrink-0 text-amber-600" />
                                <span>{payNotice}</span>
                            </div>
                        )}
                    </div>

                    <DialogFooter className="gap-2">
                        <Button type="button" variant="outline" onClick={() => setPayDialogOpen(false)} disabled={paySubmitting}>
                            {isAr ? 'إلغاء' : 'Cancel'}
                        </Button>
                        <Button type="button" onClick={handlePayNowSubmit} disabled={paySubmitting || !payTarget}>
                            {paySubmitting && <Loader2 className="me-2 size-4 animate-spin" />}
                            {isAr ? 'المتابعة لبوابة الدفع' : 'Continue to Payment Gateway'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}
