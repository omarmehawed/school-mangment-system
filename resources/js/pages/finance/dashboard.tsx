import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    Banknote,
    CreditCard,
    FileText,
    Receipt,
    TrendingDown,
    TrendingUp,
    Users,
    Wallet,
} from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    currencyCode: string;
    today: {
        date: string;
        tuition: string;
        other_fees: string;
        total: string;
        cash: string;
        pos_visa: string;
        online: string;
        cash_drawer_open: boolean;
        cash_drawer_session_number: string | null;
    };
    revenue: {
        tuition_collected: string;
        other_fees_collected: string;
        other_mandatory_collected: string;
        other_optional_collected: string;
        total_inflows: string;
        remaining_student_balances: string;
    };
    outflows: {
        expenses_today: string;
        expenses_month: string;
        expenses_year: string;
        expenses_total: string;
        unpaid_monthly_bills: number;
        payroll_month: string;
        payroll_total: string;
        total_outflows: string;
    };
    net_balance: string;
};

export default function FinanceDashboardPage({ currencyCode, today, revenue, outflows, net_balance }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';
    const netNum = Number.parseFloat(net_balance) || 0;

    useBreadcrumbs([{ title: isAr ? 'لوحة التحكم المالية' : 'Finance Dashboard', href: '/finance' }]);

    const fmt = (val: string) => `${Number(val).toLocaleString(isAr ? 'ar-EG' : 'en-US', { minimumFractionDigits: 2 })} ${currencyCode}`;

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={isAr ? 'لوحة التحكم المالية' : 'Finance Dashboard'} />

            <PageHeader
                title={isAr ? 'لوحة التحكم المالية' : 'Finance Accounting Dashboard'}
                description={
                    isAr
                        ? 'ملخص محاسبي لحظي للتحصيلات اليومية، إيرادات الطلاب، المصروفات التشغيلية، المرتبات، والصافي الفعلي.'
                        : 'Real-time accounting overview of daily collections, student revenue, operating expenses, payroll, and net balance.'
                }
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild size="sm">
                            <Link href="/finance/students">
                                <Wallet className="me-1.5 size-4" />
                                {isAr ? 'مالية الطلاب والتحصيل' : 'Student Finance & Collect'}
                            </Link>
                        </Button>
                        <Button asChild size="sm" variant="outline">
                            <Link href="/finance/expenses">
                                <Receipt className="me-1.5 size-4" />
                                {isAr ? 'المصروفات التشغيلية' : 'Operating Expenses'}
                            </Link>
                        </Button>
                        <Button asChild size="sm" variant="outline">
                            <Link href="/finance/reports">
                                <FileText className="me-1.5 size-4" />
                                {isAr ? 'قفلة اليومية' : 'Daily Closing'}
                            </Link>
                        </Button>
                    </div>
                }
            />

            {/* ROW 1 — Today's Collections */}
            <section className="space-y-3" data-test="finance-row-today">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h2 className="text-sm font-bold uppercase tracking-wider text-muted-foreground">
                        {isAr ? `1. تحصيلات اليوم (${today.date})` : `1. Today's Collections (${today.date})`}
                    </h2>
                    <Badge variant={today.cash_drawer_open ? 'default' : 'secondary'} className="gap-1.5">
                        <span className={`size-2 rounded-full ${today.cash_drawer_open ? 'bg-emerald-300' : 'bg-amber-500'}`} />
                        {today.cash_drawer_open
                            ? isAr
                                ? `الخزنة مفتوحة (${today.cash_drawer_session_number ?? ''})`
                                : `Cash Drawer Open (${today.cash_drawer_session_number ?? ''})`
                            : isAr
                              ? 'الخزنة مغلقة'
                              : 'Cash Drawer Closed'}
                    </Badge>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <Card className="bg-white">
                        <CardContent className="p-4">
                            <p className="text-xs font-medium text-muted-foreground">{isAr ? 'تحصيلات المصاريف الدراسية اليوم' : 'Tuition Collected Today'}</p>
                            <p className="mt-2 text-2xl font-bold text-emerald-700" dir="ltr">{fmt(today.tuition)}</p>
                        </CardContent>
                    </Card>
                    <Card className="bg-white">
                        <CardContent className="p-4">
                            <p className="text-xs font-medium text-muted-foreground">{isAr ? 'تحصيلات المصروفات الأخرى اليوم' : 'Other Fees Collected Today'}</p>
                            <p className="mt-2 text-2xl font-bold text-sky-700" dir="ltr">{fmt(today.other_fees)}</p>
                        </CardContent>
                    </Card>
                    <Card className="border-emerald-200 bg-emerald-50/40">
                        <CardContent className="p-4">
                            <p className="text-xs font-semibold text-emerald-900">{isAr ? 'إجمالي تحصيلات اليوم' : 'Total Collected Today'}</p>
                            <p className="mt-1.5 text-2xl font-extrabold text-emerald-800" dir="ltr">{fmt(today.total)}</p>
                            <div className="mt-2 flex flex-wrap gap-1.5 text-[11px]">
                                <Badge variant="outline" className="bg-white" dir="ltr">{isAr ? 'كاش:' : 'Cash:'} {today.cash}</Badge>
                                <Badge variant="outline" className="bg-white" dir="ltr">POS: {today.pos_visa}</Badge>
                                <Badge variant="outline" className="bg-white" dir="ltr">{isAr ? 'أونلاين:' : 'Online:'} {today.online}</Badge>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </section>

            {/* ROW 2 — Cumulative Collections / Revenue */}
            <section className="space-y-3" data-test="finance-row-revenue">
                <h2 className="text-sm font-bold uppercase tracking-wider text-muted-foreground">
                    {isAr ? '2. إجمالي الإيرادات حتى الآن' : '2. Cumulative Collections & Revenue'}
                </h2>
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <Card className="bg-white">
                        <CardContent className="p-4">
                            <div className="flex items-center justify-between">
                                <p className="text-xs font-medium text-muted-foreground">{isAr ? 'إجمالي المصاريف الدراسية المحصّلة' : 'Total Tuition Collected'}</p>
                                <TrendingUp className="size-4 text-emerald-600" />
                            </div>
                            <p className="mt-2 text-2xl font-bold" dir="ltr">{fmt(revenue.tuition_collected)}</p>
                        </CardContent>
                    </Card>
                    <Card className="bg-white">
                        <CardContent className="p-4">
                            <p className="text-xs font-medium text-muted-foreground">{isAr ? 'إجمالي المصروفات الأخرى المحصّلة' : 'Total Other Fees Collected'}</p>
                            <p className="mt-2 text-2xl font-bold" dir="ltr">{fmt(revenue.other_fees_collected)}</p>
                            <p className="mt-1 text-xs text-muted-foreground" dir="ltr">
                                {isAr ? 'أساسي:' : 'Mandatory:'} {revenue.other_mandatory_collected} · {isAr ? 'اختياري:' : 'Optional:'} {revenue.other_optional_collected}
                            </p>
                        </CardContent>
                    </Card>
                    <Card className="border-amber-200 bg-amber-50/40">
                        <CardContent className="p-4">
                            <p className="text-xs font-semibold text-amber-900">{isAr ? 'المتبقي عند الطلاب (مستحقات غير محصّلة)' : 'Remaining Unpaid Student Balances'}</p>
                            <p className="mt-2 text-2xl font-bold text-amber-800" dir="ltr">{fmt(revenue.remaining_student_balances)}</p>
                            <Link href="/finance/students" className="mt-1.5 inline-flex items-center gap-1 text-xs font-medium text-amber-900 hover:underline">
                                {isAr ? 'عرض حسابات الطلاب' : 'View Student Balances'}
                                {isAr ? <ArrowLeft className="size-3" /> : <ArrowRight className="size-3" />}
                            </Link>
                        </CardContent>
                    </Card>
                </div>
            </section>

            {/* ROW 3 — School Outflows / Costs */}
            <section className="space-y-3" data-test="finance-row-outflows">
                <h2 className="text-sm font-bold uppercase tracking-wider text-muted-foreground">
                    {isAr ? '3. إجمالي المصروفات والتكاليف التشغيلية' : '3. School Outflows & Operating Costs'}
                </h2>
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <Card className="bg-white">
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="flex items-center gap-2 text-sm font-semibold">
                                <TrendingDown className="size-4 text-rose-600" />
                                {isAr ? 'المصروفات التشغيلية للمدرسة' : 'School Operating Expenses'}
                            </CardTitle>
                            {outflows.unpaid_monthly_bills > 0 && (
                                <Link href="/finance/expenses">
                                    <Badge variant="destructive" className="gap-1 text-xs" data-test="unpaid-monthly-bills-alert">
                                        <AlertTriangle className="size-3" />
                                        {isAr
                                            ? `${outflows.unpaid_monthly_bills} مصاريف شهرية لم تُدفع`
                                            : `${outflows.unpaid_monthly_bills} unpaid monthly bill(s)`}
                                    </Badge>
                                </Link>
                            )}
                        </CardHeader>
                        <CardContent className="grid grid-cols-3 gap-2 pt-2">
                            <div className="rounded-lg border p-2.5">
                                <p className="text-[11px] text-muted-foreground">{isAr ? 'اليوم' : 'Today'}</p>
                                <p className="mt-1 text-sm font-bold text-rose-700" dir="ltr">{outflows.expenses_today}</p>
                            </div>
                            <div className="rounded-lg border p-2.5">
                                <p className="text-[11px] text-muted-foreground">{isAr ? 'هذا الشهر' : 'This Month'}</p>
                                <p className="mt-1 text-sm font-bold text-rose-700" dir="ltr">{outflows.expenses_month}</p>
                            </div>
                            <div className="rounded-lg border p-2.5">
                                <p className="text-[11px] text-muted-foreground">{isAr ? 'هذا العام' : 'This Year'}</p>
                                <p className="mt-1 text-sm font-bold text-rose-700" dir="ltr">{outflows.expenses_year}</p>
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="bg-white">
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="flex items-center gap-2 text-sm font-semibold">
                                <Banknote className="size-4 text-primary" />
                                {isAr ? 'المرتبات والرواتب المصروفة' : 'Payroll & Salaries Paid'}
                            </CardTitle>
                            <Button asChild size="sm" variant="ghost" className="h-7 text-xs">
                                <Link href="/finance/payroll">{isAr ? 'إدارة المرتبات' : 'Manage Payroll'}</Link>
                            </Button>
                        </CardHeader>
                        <CardContent className="grid grid-cols-2 gap-3 pt-2">
                            <div className="rounded-lg border p-3">
                                <p className="text-xs text-muted-foreground">{isAr ? 'الشهر الحالي' : 'Current Month'}</p>
                                <p className="mt-1 text-lg font-bold" dir="ltr">{fmt(outflows.payroll_month)}</p>
                            </div>
                            <div className="rounded-lg border p-3">
                                <p className="text-xs text-muted-foreground">{isAr ? 'الإجمالي التراكمي' : 'Cumulative Total'}</p>
                                <p className="mt-1 text-lg font-bold" dir="ltr">{fmt(outflows.payroll_total)}</p>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </section>

            {/* ROW 4 — True Accounting Net Balance */}
            <Card
                className={`border-2 shadow-xs ${netNum >= 0 ? 'border-emerald-300 bg-gradient-to-r from-emerald-50/70 via-white to-white' : 'border-rose-300 bg-gradient-to-r from-rose-50/70 via-white to-white'}`}
                data-test="finance-row-net-balance"
            >
                <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div className="space-y-1">
                        <p className="text-xs font-bold uppercase tracking-wider text-muted-foreground">
                            {isAr ? '4. الصافي المحاسبي الفعلي (الإيرادات − المرتبات والمصروفات)' : '4. True Accounting Net Balance (Inflows − Payroll & Expenses)'}
                        </p>
                        <p className={`text-3xl font-extrabold tracking-tight ${netNum >= 0 ? 'text-emerald-700' : 'text-rose-700'}`} dir="ltr">
                            {fmt(net_balance)}
                        </p>
                        <p className="text-xs text-muted-foreground" dir="ltr">
                            {isAr ? 'الإيرادات:' : 'Inflows:'} {fmt(revenue.total_inflows)} − {isAr ? 'المصروفات والمرتبات:' : 'Outflows:'} {fmt(outflows.total_outflows)}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild size="sm" variant="outline" className="bg-white">
                            <Link href="/finance/gateways">
                                <CreditCard className="me-1.5 size-4" />
                                {isAr ? 'بوابات الدفع' : 'Gateways'}
                            </Link>
                        </Button>
                        <Button asChild size="sm" variant="outline" className="bg-white">
                            <Link href="/finance/payroll">
                                <Users className="me-1.5 size-4" />
                                {isAr ? 'المرتبات' : 'Payroll'}
                            </Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
