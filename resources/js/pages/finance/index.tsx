import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { CatalogTab } from './components/catalog-tab';
import { DashboardTab } from './components/dashboard-tab';
import { DiscountsRefundsTab } from './components/discounts-refunds-tab';
import { FinanceWorkflowStepper } from './components/finance-workflow-stepper';
import {
    GatewayMonitorTab,
    type PaymentAttemptMonitorRow,
    type PaymentGatewayRow,
} from './components/gateway-monitor-tab';
import { InvoicesTab } from './components/invoices-tab';
import { PaymentsTab } from './components/payments-tab';
import { PayrollTab, type PayrollRunRow, type SalaryProfileRow } from './components/payroll-tab';
import { ReportsTab } from './components/reports-tab';
import { StudentBalancesTab, type StudentBalancesPayload } from './components/student-balances-tab';
import { ThreePillarFinanceSection, type OtherFeeRow } from './components/three-pillar-bar';
import type {
    BillableCategoryRow,
    BillableItemRow,
    CashDrawerSessionRow,
    ChargeDiscountRow,
    ChargeRow,
    FinanceFilters,
    FinanceLookups,
    FinanceMetrics,
    FinanceReportPayload,
    InstallmentPlanRow,
    InvoiceRow,
    Paginated,
    PaymentTransactionRow,
    PriceListRow,
    RefundRow,
} from './types';

type Props = {
    activeTab:
        | 'dashboard'
        | 'catalog'
        | 'student_balances'
        | 'invoices'
        | 'payments'
        | 'payroll'
        | 'gateways'
        | 'discounts_refunds'
        | 'reports';
    filters: FinanceFilters;
    metrics: FinanceMetrics;
    daily_closing?: {
        date: string;
        currency_code: string;
        cash: { total: string; count: number };
        pos_visa: { total: string; count: number };
        online: { total: string; count: number };
        grand_total: string;
        total_count: number;
    };
    lookups: FinanceLookups;
    gateways?: PaymentGatewayRow[];
    category_routes?: Record<number, number>;
    category_route_policies?: Record<number, 'card_only' | 'wallet_only' | 'both'>;
    payment_attempts?: PaymentAttemptMonitorRow[];
    other_fees?: OtherFeeRow[];
    student_balances?: StudentBalancesPayload;
    payroll?: {
        profiles: SalaryProfileRow[];
        runs: PayrollRunRow[];
    };
    catalog: {
        categories: BillableCategoryRow[];
        items: BillableItemRow[];
        price_lists: Paginated<PriceListRow>;
    };
    invoices: Paginated<InvoiceRow>;
    charges: Paginated<ChargeRow>;
    installment_plans: Paginated<InstallmentPlanRow>;
    payments: Paginated<PaymentTransactionRow>;
    cash_drawers: CashDrawerSessionRow[];
    charge_discounts: Paginated<ChargeDiscountRow>;
    refunds: Paginated<RefundRow>;
    report: FinanceReportPayload;
};

const SELECT_CLASS =
    'flex h-9 rounded-md border border-input bg-background px-2.5 py-1 text-xs shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export default function FinanceHubPage({
    activeTab,
    filters,
    metrics,
    daily_closing,
    lookups,
    catalog,
    invoices,
    charges,
    installment_plans,
    payments,
    cash_drawers,
    charge_discounts,
    refunds,
    report,
    gateways = [],
    category_routes = {},
    category_route_policies = {},
    payment_attempts = [],
    other_fees = [],
    student_balances = {
        summary: { total_billed: '0.00', total_collected: '0.00', total_unpaid: '0.00', total_credit: '0.00' },
        rows: [],
    },
    payroll = { profiles: [], runs: [] },
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('finance.title'), href: '/finance' }]);

    const [searchTerm, setSearchTerm] = useState(filters.search ?? '');

    const navigateWithFilters = (patch: Partial<FinanceFilters>) => {
        const merged: Record<string, string> = {};
        const next = { ...filters, tab: activeTab, ...patch };
        for (const [k, v] of Object.entries(next)) {
            if (v !== null && v !== undefined && String(v).trim() !== '') {
                merged[k] = String(v);
            }
        }
        router.get('/finance', merged, { preserveState: true, replace: true });
    };

    useEffect(() => {
        const timer = setTimeout(() => {
            if (searchTerm !== (filters.search ?? '')) {
                navigateWithFilters({ search: searchTerm, page: 1 });
            }
        }, 350);
        return () => clearTimeout(timer);
    }, [searchTerm]);

    const tabs = [
        { id: 'dashboard', label: t('finance.tabs.dashboard') },
        { id: 'catalog', label: t('finance.tabs.catalog') },
        { id: 'student_balances', label: isAr ? 'أرصدة وحسابات الطلاب' : 'Student Balances' },
        { id: 'invoices', label: t('finance.tabs.invoices') },
        { id: 'payments', label: t('finance.tabs.payments') },
        { id: 'payroll', label: isAr ? 'المرتبات والرواتب' : 'Payroll' },
        { id: 'gateways', label: isAr ? 'بوابات الدفع والمحاولات' : 'Gateway & Attempts Monitor' },
        { id: 'discounts_refunds', label: t('finance.tabs.discounts_refunds') },
        { id: 'reports', label: t('finance.tabs.reports') },
    ] as const;

    return (
        <div className="space-y-6">
            <Head title={t('finance.title')} />

            <PageHeader
                title={t('finance.title')}
                description={t('finance.subtitle')}
            />

            {/* Guided 3-Step Daily Finance Workflow */}
            <FinanceWorkflowStepper
                activeTab={activeTab}
                onSelectTab={(tab) => navigateWithFilters({ tab, page: 1 })}
                priceListsCount={catalog.price_lists.total}
                invoicesCount={invoices.total}
                hasOpenCashDrawer={cash_drawers.some((d) => d.status === 'open')}
            />

            {/* Tab Navigation — horizontally scrollable on mobile */}
            <div className="flex max-w-full flex-nowrap items-center gap-1.5 overflow-x-auto border-b pb-3 whitespace-nowrap">
                {tabs.map((tab) => (
                    <Button
                        key={tab.id}
                        size="sm"
                        className="shrink-0"
                        variant={activeTab === tab.id ? 'default' : 'ghost'}
                        onClick={() => navigateWithFilters({ tab: tab.id, page: 1 })}
                    >
                        {tab.label}
                    </Button>
                ))}
            </div>

            {/* Global Filters */}
            <div className="flex flex-wrap items-center gap-3">
                <div className="relative min-w-[220px] flex-1 max-w-sm">
                    <Search className="pointer-events-none absolute start-2.5 top-2.5 size-4 text-muted-foreground" />
                    <Input
                        className="ps-8 h-9 text-xs"
                        placeholder={t('finance.common.search_placeholder')}
                        value={searchTerm}
                        onChange={(e) => setSearchTerm(e.target.value)}
                    />
                </div>

                <select
                    className={SELECT_CLASS}
                    value={filters.branch_id ?? ''}
                    onChange={(e) => navigateWithFilters({ branch_id: e.target.value || null, page: 1 })}
                    aria-label={t('finance.common.branch')}
                >
                    <option value="">{t('finance.common.all_branches')}</option>
                    {lookups.branches.map((b) => (
                        <option key={b.id} value={b.id}>
                            {isAr ? b.name_ar : b.name_en}
                        </option>
                    ))}
                </select>

                <select
                    className={SELECT_CLASS}
                    value={filters.academic_year_id ?? ''}
                    onChange={(e) =>
                        navigateWithFilters({ academic_year_id: e.target.value || null, page: 1 })
                    }
                    aria-label={t('finance.common.academic_year')}
                >
                    <option value="">{t('finance.common.all_academic_years')}</option>
                    {lookups.academic_years.map((y) => (
                        <option key={y.id} value={y.id}>
                            {isAr ? y.name_ar : y.name_en}
                        </option>
                    ))}
                </select>
            </div>

            {/* Active Tab Content */}
            {activeTab === 'dashboard' && <DashboardTab metrics={metrics} />}

            {activeTab === 'catalog' && (
                <div className="space-y-6">
                    <ThreePillarFinanceSection
                        lookups={lookups}
                        gateways={gateways}
                        otherFees={other_fees}
                        currencyCode={lookups.default_currency || 'EGP'}
                    />
                    <CatalogTab
                        categories={catalog.categories}
                        items={catalog.items}
                        priceLists={catalog.price_lists}
                        lookups={lookups}
                    />
                </div>
            )}

            {activeTab === 'student_balances' && (
                <StudentBalancesTab
                    data={student_balances}
                    grades={lookups.grade_levels ?? []}
                    currencyCode={lookups.default_currency || 'EGP'}
                />
            )}

            {activeTab === 'invoices' && (
                <InvoicesTab
                    charges={charges}
                    invoices={invoices}
                    installmentPlans={installment_plans}
                    lookups={lookups}
                />
            )}

            {activeTab === 'payments' && (
                <PaymentsTab
                    payments={payments}
                    cashDrawers={cash_drawers}
                    charges={charges}
                    lookups={lookups}
                    dailyClosing={daily_closing}
                />
            )}

            {activeTab === 'payroll' && (
                <PayrollTab
                    profiles={payroll.profiles}
                    runs={payroll.runs}
                    branches={lookups.branches ?? []}
                    currencyCode={lookups.default_currency || 'EGP'}
                />
            )}

            {activeTab === 'gateways' && (
                <GatewayMonitorTab
                    gateways={gateways}
                    categories={catalog.categories}
                    categoryRoutes={category_routes}
                    categoryRoutePolicies={category_route_policies}
                    attempts={payment_attempts}
                />
            )}

            {activeTab === 'discounts_refunds' && (
                <DiscountsRefundsTab
                    chargeDiscounts={charge_discounts}
                    refunds={refunds}
                    payments={payments}
                />
            )}

            {activeTab === 'reports' && (
                <ReportsTab
                    report={report}
                    reportTypes={lookups.report_types}
                    filters={filters}
                    onNavigate={navigateWithFilters}
                />
            )}
        </div>
    );
}
