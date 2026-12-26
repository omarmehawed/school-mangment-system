import { CheckCircle2, CreditCard, FileSpreadsheet, ReceiptText, Tag } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { useLocale } from '@/lib/i18n';

type FinanceTabId =
    | 'dashboard'
    | 'catalog'
    | 'student_balances'
    | 'invoices'
    | 'payments'
    | 'payroll'
    | 'gateways'
    | 'discounts_refunds'
    | 'reports';

type Props = {
    activeTab: FinanceTabId;
    onSelectTab: (tab: FinanceTabId) => void;
    priceListsCount: number;
    invoicesCount: number;
    hasOpenCashDrawer: boolean;
};

/**
 * 3-step guided workflow bar helping non-accountant school admins move cleanly through:
 * 1. Fee Setup -> 2. Assign Fees & Installment Plans -> 3. Collect Payment & PDF Receipt
 */
export function FinanceWorkflowStepper({
    activeTab,
    onSelectTab,
    priceListsCount,
    invoicesCount,
    hasOpenCashDrawer,
}: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    const steps = [
        {
            number: 1,
            tab: 'catalog' as const,
            icon: Tag,
            title: isAr ? '1. إعداد المصروفات الدراسية' : '1. Fee Setup & Price Lists',
            desc: isAr
                ? 'تعريف فئات المصروفات وقوائم الأسعار للعام الدراسي.'
                : 'Set up tuition categories and academic-year price lists.',
            badge:
                priceListsCount > 0
                    ? isAr
                        ? `${priceListsCount} قائمة أسعار`
                        : `${priceListsCount} price list(s)`
                    : isAr
                      ? 'ابدأ من هنا'
                      : 'Start here',
            done: priceListsCount > 0,
        },
        {
            number: 2,
            tab: 'invoices' as const,
            icon: FileSpreadsheet,
            title: isAr ? '2. إسناد المصروفات وخطط التقسيط' : '2. Assign Fees & Installments',
            desc: isAr
                ? 'إصدار الفواتير وإعداد خطط التقسيط للطلاب.'
                : 'Assign fees, generate invoices, and configure installment plans.',
            badge:
                invoicesCount > 0
                    ? isAr
                        ? `${invoicesCount} فاتورة`
                        : `${invoicesCount} invoice(s)`
                    : isAr
                      ? 'الخطوة التالية'
                      : 'Next step',
            done: invoicesCount > 0,
        },
        {
            number: 3,
            tab: 'payments' as const,
            icon: CreditCard,
            title: isAr ? '3. تحصيل دفعة وإيصال سداد PDF' : '3. Collect Payment & PDF Receipt',
            desc: isAr
                ? 'تحصيل نقدي أو بنكي مع توزيع تلقائي وإيصال سداد فوري.'
                : 'Record cash/bank payments with installment allocation & 1-click PDF receipt.',
            badge: hasOpenCashDrawer
                ? isAr
                    ? 'وردية الخزنة مفتوحة'
                    : 'Cash Drawer Open'
                : isAr
                  ? 'افتح وردية الخزنة'
                  : 'Open Cash Drawer',
            done: hasOpenCashDrawer,
        },
    ];

    return (
        <div
            className="grid gap-3 md:grid-cols-3"
            data-test="finance-workflow-stepper"
        >
            {steps.map((step) => {
                const Icon = step.icon;
                const isActive = activeTab === step.tab;

                return (
                    <button
                        key={step.tab}
                        type="button"
                        onClick={() => onSelectTab(step.tab)}
                        className={`flex flex-col items-start gap-2 rounded-xl border p-4 text-start transition-all ${
                            isActive
                                ? 'border-primary bg-primary/5 shadow-xs ring-1 ring-primary/20'
                                : 'border-border/80 bg-white hover:border-primary/40 hover:bg-muted/30'
                        }`}
                    >
                        <div className="flex w-full items-center justify-between gap-2">
                            <span
                                className={`inline-flex h-8 w-8 items-center justify-center rounded-lg ${
                                    isActive
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-muted text-muted-foreground'
                                }`}
                            >
                                <Icon className="h-4 w-4" />
                            </span>
                            <Badge
                                variant={step.done ? 'secondary' : 'outline'}
                                className="gap-1 text-[11px] font-medium"
                            >
                                {step.done ? (
                                    <CheckCircle2 className="h-3 w-3 text-emerald-600" />
                                ) : (
                                    <ReceiptText className="h-3 w-3 text-muted-foreground" />
                                )}
                                {step.badge}
                            </Badge>
                        </div>
                        <div className="space-y-0.5">
                            <p className="text-sm font-semibold text-foreground">{step.title}</p>
                            <p className="text-xs text-muted-foreground">{step.desc}</p>
                        </div>
                    </button>
                );
            })}
        </div>
    );
}
