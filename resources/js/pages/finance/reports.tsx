import { Head, router } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    currencyCode: string;
    date: string;
    dailyClosing: {
        date: string;
        currency_code: string;
        cash: { total: string; count: number };
        pos_visa: { total: string; count: number };
        online: { total: string; count: number };
        grand_total: string;
        total_count: number;
        expenses_today: string;
        net_day: string;
        pdf_url: string;
    };
};

export default function FinanceReportsPage({ currencyCode, date, dailyClosing }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'الشؤون المالية' : 'Finance', href: '/finance' },
        { title: isAr ? 'التقارير وقفلة اليومية' : 'Reports & Daily Closing', href: '/finance/reports' },
    ]);

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={isAr ? 'التقارير وقفلة اليومية' : 'Reports & Daily Closing'} />

            <PageHeader
                title={isAr ? 'التقارير وقفلة اليومية' : 'Reports & Daily Closing'}
                description={
                    isAr
                        ? 'تقرير قفلة الخزينة اليومي مقسماً حسب قنوات الدفع الثلاث (كاش، فيزا POS، أونلاين) مقابل مصروفات اليوم.'
                        : 'Daily cashier closing report by all 3 payment channels (Cash, POS Visa, Online) vs today operating expenses.'
                }
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Input
                            type="date"
                            dir="ltr"
                            className="h-9 w-40"
                            value={date}
                            onChange={(e) => router.get('/finance/reports', { date: e.target.value }, { preserveState: true, replace: true })}
                        />
                        <Button asChild size="sm">
                            <a href={dailyClosing.pdf_url} target="_blank" rel="noreferrer">
                                <FileText className="me-1.5 size-4" />
                                {isAr ? 'تصدير قفلة اليوم PDF' : 'Export Daily Closing PDF'}
                            </a>
                        </Button>
                    </div>
                }
            />

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Card className="bg-white">
                    <CardHeader className="pb-2"><CardTitle className="text-xs text-muted-foreground">{isAr ? 'كاش في الخزنة' : 'Cash in Drawer'}</CardTitle></CardHeader>
                    <CardContent>
                        <p className="text-2xl font-bold text-emerald-700" dir="ltr">{dailyClosing.cash.total} {currencyCode}</p>
                        <p className="mt-1 text-xs text-muted-foreground">{dailyClosing.cash.count} {isAr ? 'عملية' : 'txn(s)'}</p>
                    </CardContent>
                </Card>
                <Card className="bg-white">
                    <CardHeader className="pb-2"><CardTitle className="text-xs text-muted-foreground">{isAr ? 'فيزا ماكينة POS' : 'POS Visa at School'}</CardTitle></CardHeader>
                    <CardContent>
                        <p className="text-2xl font-bold text-sky-700" dir="ltr">{dailyClosing.pos_visa.total} {currencyCode}</p>
                        <p className="mt-1 text-xs text-muted-foreground">{dailyClosing.pos_visa.count} {isAr ? 'عملية' : 'txn(s)'}</p>
                    </CardContent>
                </Card>
                <Card className="bg-white">
                    <CardHeader className="pb-2"><CardTitle className="text-xs text-muted-foreground">{isAr ? 'الدفع الإلكتروني (أونلاين)' : 'Online Gateway'}</CardTitle></CardHeader>
                    <CardContent>
                        <p className="text-2xl font-bold text-violet-700" dir="ltr">{dailyClosing.online.total} {currencyCode}</p>
                        <p className="mt-1 text-xs text-muted-foreground">{dailyClosing.online.count} {isAr ? 'عملية' : 'txn(s)'}</p>
                    </CardContent>
                </Card>
                <Card className="border-primary/25 bg-primary/5">
                    <CardHeader className="pb-2"><CardTitle className="text-xs font-semibold text-primary">{isAr ? 'صافي اليوم (التحصيل − المصروفات)' : 'Net Day (Collections − Expenses)'}</CardTitle></CardHeader>
                    <CardContent>
                        <p className="text-2xl font-extrabold text-primary" dir="ltr">{dailyClosing.net_day} {currencyCode}</p>
                        <p className="mt-1 text-xs text-muted-foreground" dir="ltr">
                            {isAr ? 'التحصيل:' : 'In:'} {dailyClosing.grand_total} · {isAr ? 'مصروفات:' : 'Out:'} {dailyClosing.expenses_today}
                        </p>
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}
