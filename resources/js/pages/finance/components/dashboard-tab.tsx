import {
    AlertCircle,
    Banknote,
    CheckCircle2,
    Clock,
    Percent,
    RotateCcw,
    ShieldAlert,
    Wallet,
} from 'lucide-react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useLocale } from '@/lib/i18n';
import type { FinanceMetrics } from '../types';

type Props = {
    metrics: FinanceMetrics;
};

export function DashboardTab({ metrics }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    return (
        <div className="space-y-6">
            {/* Primary Cash vs Receivables Distinction */}
            <div className="grid gap-4 md:grid-cols-2">
                <Card className="border-emerald-500/30 bg-emerald-500/5">
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <div>
                            <CardTitle className="text-sm font-medium">
                                {t('finance.metrics.collected_cash')}
                            </CardTitle>
                            <CardDescription className="text-xs">
                                {t('finance.metrics.collected_cash_desc')}
                            </CardDescription>
                        </div>
                        <Banknote className="size-5 text-emerald-600" />
                    </CardHeader>
                    <CardContent>
                        <div className="text-3xl font-bold tracking-tight text-emerald-700 dark:text-emerald-400">
                            {metrics.collected_cash}
                        </div>
                    </CardContent>
                </Card>

                <Card className="border-amber-500/30 bg-amber-500/5">
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <div>
                            <CardTitle className="text-sm font-medium">
                                {t('finance.metrics.outstanding_receivables')}
                            </CardTitle>
                            <CardDescription className="text-xs">
                                {t('finance.metrics.outstanding_receivables_desc')}
                            </CardDescription>
                        </div>
                        <Clock className="size-5 text-amber-600" />
                    </CardHeader>
                    <CardContent>
                        <div className="text-3xl font-bold tracking-tight text-amber-700 dark:text-amber-400">
                            {metrics.outstanding_receivables}
                        </div>
                    </CardContent>
                </Card>

                <Card className="border-rose-500/30 bg-rose-500/5">
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <div>
                            <CardTitle className="text-sm font-medium">
                                {isAr ? 'مصروفات المرتبات الشهرية' : 'Monthly Payroll Expense'}
                            </CardTitle>
                            <CardDescription className="text-xs">
                                {isAr ? 'آخر كشف مرتبات مصروف للمعلمين والموظفين' : 'Latest disbursed staff & teacher payroll'}
                            </CardDescription>
                        </div>
                        <Wallet className="size-5 text-rose-600" />
                    </CardHeader>
                    <CardContent>
                        <div className="text-3xl font-bold tracking-tight text-rose-700" dir="ltr">
                            {metrics.monthly_payroll_expense ?? '0.00'}
                        </div>
                    </CardContent>
                </Card>

                <Card className="border-primary/30 bg-primary/5">
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <div>
                            <CardTitle className="text-sm font-medium">
                                {isAr ? 'صافي التدفق النقدي (التحصيل - المرتبات)' : 'Net Cash Flow (Collections vs Payroll)'}
                            </CardTitle>
                            <CardDescription className="text-xs">
                                {isAr ? 'الفرق بين إجمالي المتحصلات ومصروفات المرتبات' : 'Collected tuition minus disbursed monthly payroll'}
                            </CardDescription>
                        </div>
                        <CheckCircle2 className="size-5 text-primary" />
                    </CardHeader>
                    <CardContent>
                        <div className="text-3xl font-bold tracking-tight text-primary" dir="ltr">
                            {metrics.net_cash_flow ?? metrics.collected_cash}
                        </div>
                    </CardContent>
                </Card>
            </div>

            {/* Secondary Operational Metrics */}
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle className="text-sm font-medium">
                            {t('finance.metrics.overdue_receivables')}
                        </CardTitle>
                        <AlertCircle className="size-4 text-destructive" />
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">{metrics.overdue_receivables}</div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle className="text-sm font-medium">
                            {t('finance.metrics.total_discounts')}
                        </CardTitle>
                        <Percent className="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">{metrics.total_discounts}</div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle className="text-sm font-medium">
                            {t('finance.metrics.total_refunds')}
                        </CardTitle>
                        <RotateCcw className="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">{metrics.total_refunds}</div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle className="text-sm font-medium">
                            {t('finance.metrics.pending_verifications')}
                        </CardTitle>
                        <CheckCircle2 className="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">{metrics.pending_verifications_count}</div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle className="text-sm font-medium">
                            {t('finance.metrics.open_cash_drawers')}
                        </CardTitle>
                        <Wallet className="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">{metrics.open_cash_drawers_count}</div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle className="text-sm font-medium">
                            {t('finance.metrics.under_review_payments')}
                        </CardTitle>
                        <ShieldAlert className="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">{metrics.under_review_payments_count}</div>
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}
