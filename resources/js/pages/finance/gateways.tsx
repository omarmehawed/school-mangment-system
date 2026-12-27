import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/shared/page-header';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import {
    GatewayMonitorTab,
    type PaymentAttemptMonitorRow,
    type PaymentGatewayRow,
} from './components/gateway-monitor-tab';
import type { BillableCategoryRow } from './types';

type Props = {
    gateways: PaymentGatewayRow[];
    categories: BillableCategoryRow[];
    categoryRoutes: Record<number, number>;
    categoryRoutePolicies: Record<number, 'card_only' | 'wallet_only' | 'both'>;
    attempts: PaymentAttemptMonitorRow[];
};

export default function FinanceGatewaysPage({
    gateways,
    categories,
    categoryRoutes,
    categoryRoutePolicies,
    attempts,
}: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'الشؤون المالية' : 'Finance', href: '/finance' },
        { title: isAr ? 'بوابات الدفع والمحاولات' : 'Payment Gateways & Monitor', href: '/finance/gateways' },
    ]);

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={isAr ? 'بوابات الدفع والمحاولات' : 'Payment Gateways & Monitor'} />
            <PageHeader
                title={isAr ? 'بوابات الدفع والمحاولات' : 'Payment Gateways & Monitor'}
                description={
                    isAr
                        ? 'تُحمَّل بوابات الدفع الأونلاين ديناميكياً من ملف البيئة (.env) بالإضافة لقنوات التحصيل المدرسية.'
                        : 'Online payment gateways are dynamically loaded from .env alongside offline school desk collection channels.'
                }
            />
            <GatewayMonitorTab
                gateways={gateways}
                categories={categories}
                categoryRoutes={categoryRoutes}
                categoryRoutePolicies={categoryRoutePolicies}
                attempts={attempts}
            />
        </div>
    );
}
