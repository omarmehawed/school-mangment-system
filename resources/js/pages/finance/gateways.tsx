import { Head, Link, router } from '@inertiajs/react';
import {
    Activity,
    Banknote,
    CheckCircle2,
    CreditCard,
    Globe,
    ShieldCheck,
} from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type LocalMethod = {
    id: number;
    code: string;
    name_en: string;
    name_ar: string;
    is_active: boolean;
};

type OnlineGateway = {
    id: number;
    code: string;
    name_en: string;
    name_ar: string;
    driver: string;
    is_active: boolean;
    is_default: boolean;
    allowed_methods: 'card_only' | 'wallet_only' | 'card_and_wallet';
    has_live_credentials: boolean;
};

type DefaultRouteItem = {
    billable_category_id: number;
    payment_gateway_id: number | null;
    allowed_online_methods: 'card_only' | 'wallet_only' | 'both';
};

type Props = {
    localMethods: LocalMethod[];
    onlineGateways: OnlineGateway[];
    defaultRouting: {
        tuition: DefaultRouteItem;
        other_fees: DefaultRouteItem;
    };
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export default function FinanceGatewaysPage({
    localMethods,
    onlineGateways,
    defaultRouting,
}: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'الشؤون المالية' : 'Finance', href: '/finance' },
        { title: isAr ? 'بوابات الدفع' : 'Payment Gateways', href: '/finance/gateways' },
    ]);

    const [tuitionGw, setTuitionGw] = useState(defaultRouting.tuition.payment_gateway_id ? String(defaultRouting.tuition.payment_gateway_id) : '');
    const [tuitionMethod, setTuitionMethod] = useState(defaultRouting.tuition.allowed_online_methods);
    const [otherGw, setOtherGw] = useState(defaultRouting.other_fees.payment_gateway_id ? String(defaultRouting.other_fees.payment_gateway_id) : '');
    const [otherMethod, setOtherMethod] = useState(defaultRouting.other_fees.allowed_online_methods);
    const [savingKey, setSavingKey] = useState<string | null>(null);

    const toggleGatewayFlag = (gw: OnlineGateway, patch: Partial<Pick<OnlineGateway, 'is_active' | 'is_default'>>) => {
        setSavingKey(`gw-${gw.id}`);
        router.patch(
            `/finance/gateways/${gw.id}`,
            {
                is_active: patch.is_active ?? gw.is_active,
                is_default: patch.is_default ?? gw.is_default,
                allowed_methods: gw.allowed_methods,
            },
            { preserveScroll: true, onFinish: () => setSavingKey(null) },
        );
    };

    const saveRouting = (pillar: 'tuition' | 'other_fees') => {
        setSavingKey(`route-${pillar}`);
        router.post(
            '/finance/gateways/default-routing',
            {
                pillar,
                payment_gateway_id: pillar === 'tuition' ? (tuitionGw ? Number(tuitionGw) : null) : (otherGw ? Number(otherGw) : null),
                allowed_online_methods: pillar === 'tuition' ? tuitionMethod : otherMethod,
            },
            { preserveScroll: true, onFinish: () => setSavingKey(null) },
        );
    };

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={isAr ? 'بوابات وطرق الدفع' : 'Payment Gateways'} />

            <PageHeader
                title={isAr ? 'بوابات وطرق الدفع' : 'Payment Gateways & Methods'}
                description={
                    isAr
                        ? 'إدارة قنوات التحصيل المحلية وبوابات الدفع الإلكتروني المعرّفة من ملف البيئة (.env) وتوجيه الدفع الافتراضي.'
                        : 'Manage local school collection channels, dynamic .env online payment gateways, and default online routing.'
                }
                actions={
                    <Button asChild data-test="open-attempts-monitor-btn">
                        <Link href="/finance/gateways/attempts">
                            <Activity className="me-1.5 size-4" />
                            {isAr ? 'مراقب محاولات الدفع' : 'Payment Attempts Monitor'}
                        </Link>
                    </Button>
                }
            />

            {/* Section 1: Local School Payment Methods (Clean informational cards — NO gateway setup/default/online method badges) */}
            <div className="space-y-3">
                <h2 className="text-sm font-semibold text-slate-800">
                    {isAr ? 'طرق الدفع المحلية بالمدرسة' : 'Local School Payment Methods'}
                </h2>
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    {localMethods.map((m) => (
                        <Card key={m.id} className="bg-white">
                            <CardContent className="flex items-center justify-between p-4">
                                <div className="flex items-center gap-3">
                                    <div className="flex size-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                                        {m.code === 'school_pos_visa' ? <CreditCard className="size-5" /> : <Banknote className="size-5" />}
                                    </div>
                                    <div>
                                        <p className="font-semibold text-slate-900">{isAr ? m.name_ar : m.name_en}</p>
                                        <p className="text-xs text-muted-foreground">
                                            {m.code === 'school_pos_visa'
                                                ? (isAr ? 'يتطلب رفع صورة إيصال ماكينة POS عند التحصيل' : 'Requires POS slip photo upload at desk')
                                                : (isAr ? 'يُحصّل عبر وردية الخزنة المفتوحة بالمدرسة' : 'Collected via open school cash drawer session')}
                                        </p>
                                    </div>
                                </div>
                                <Badge className="bg-emerald-100 text-emerald-800">
                                    <CheckCircle2 className="me-1 size-3.5" />
                                    {isAr ? 'متاح بالمدرسة' : 'Active'}
                                </Badge>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>

            {/* Section 2: Online Payment Gateways (ONLY from .env) */}
            <div className="space-y-3">
                <h2 className="text-sm font-semibold text-slate-800">
                    {isAr ? 'بوابات الدفع الإلكتروني — من .env' : 'Online Payment Gateways — from .env'}
                </h2>
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {onlineGateways.length === 0 ? (
                        <Card className="bg-white md:col-span-2 lg:col-span-3">
                            <CardContent className="p-6 text-center text-sm text-muted-foreground">
                                {isAr
                                    ? 'لم يتم تعريف بوابات دفع إلكتروني في ملف .env بعد (PAYMENT_GATEWAYS).'
                                    : 'No online payment gateways configured in .env (PAYMENT_GATEWAYS).'}
                            </CardContent>
                        </Card>
                    ) : (
                        onlineGateways.map((gw) => (
                            <Card key={gw.id} className="bg-white">
                                <CardHeader className="pb-2">
                                    <div className="flex items-start justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <Globe className="size-4 text-primary" />
                                            <CardTitle className="text-base">{isAr ? gw.name_ar : gw.name_en}</CardTitle>
                                        </div>
                                        {gw.is_default && <Badge>{isAr ? 'افتراضي' : 'Default'}</Badge>}
                                    </div>
                                    <CardDescription className="font-mono text-xs">
                                        {gw.code} · {gw.driver}
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="space-y-3">
                                    <div className="flex items-center gap-2 text-xs">
                                        <ShieldCheck className={`size-4 ${gw.has_live_credentials ? 'text-emerald-600' : 'text-amber-500'}`} />
                                        <span>
                                            {gw.has_live_credentials
                                                ? (isAr ? 'جاهز للاتصال (المفاتيح مفعّلة)' : 'Ready (Credentials Configured)')
                                                : (isAr ? 'بانتظار إدخال مفاتيح API في .env' : 'Awaiting API Credentials in .env')}
                                        </span>
                                    </div>
                                    <div className="flex flex-wrap gap-2 pt-1">
                                        <Button
                                            size="sm"
                                            variant={gw.is_active ? 'outline' : 'default'}
                                            disabled={savingKey === `gw-${gw.id}`}
                                            onClick={() => toggleGatewayFlag(gw, { is_active: !gw.is_active })}
                                        >
                                            {gw.is_active ? (isAr ? 'تعطيل' : 'Disable') : (isAr ? 'تفعيل' : 'Enable')}
                                        </Button>
                                        {!gw.is_default && gw.is_active && (
                                            <Button
                                                size="sm"
                                                variant="secondary"
                                                disabled={savingKey === `gw-${gw.id}`}
                                                onClick={() => toggleGatewayFlag(gw, { is_default: true })}
                                            >
                                                {isAr ? 'تعيين كافتراضي' : 'Set Default'}
                                            </Button>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>
            </div>

            {/* Section 3: Clean 2-Row Default Online Routing Card */}
            <Card className="bg-white">
                <CardHeader>
                    <CardTitle className="text-base">{isAr ? 'توجيه الدفع الإلكتروني الافتراضي' : 'Default Online Payment Routing'}</CardTitle>
                    <CardDescription>
                        {isAr ? (
                            <>
                                يمكن تخصيص بوابة وطريقة الدفع لكل مصروف آخر بشكل مستقل من{' '}
                                <Link href="/finance/other-fees" className="font-medium text-primary underline">
                                    صفحة المصروفات الأخرى
                                </Link>
                                .
                            </>
                        ) : (
                            <>
                                Each individual Other Fee can override its gateway & method from the{' '}
                                <Link href="/finance/other-fees" className="font-medium text-primary underline">
                                    Other Fees page
                                </Link>
                                .
                            </>
                        )}
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-4">
                    {/* Row 1: Tuition Fees Default */}
                    <div className="grid grid-cols-1 items-center gap-3 rounded-lg border p-3 md:grid-cols-4">
                        <div className="font-medium text-sm">{isAr ? 'المصاريف الدراسية' : 'Tuition Fees Default'}</div>
                        <select className={SELECT_CLASS} value={tuitionGw} onChange={(e) => setTuitionGw(e.target.value)}>
                            <option value="">{isAr ? 'البوابة الافتراضية' : 'Default Active Gateway'}</option>
                            {onlineGateways.map((g) => (
                                <option key={g.id} value={String(g.id)}>{isAr ? g.name_ar : g.name_en}</option>
                            ))}
                        </select>
                        <select
                            className={SELECT_CLASS}
                            value={tuitionMethod}
                            onChange={(e) => setTuitionMethod(e.target.value as 'card_only' | 'wallet_only' | 'both')}
                        >
                            <option value="both">{isAr ? 'كلاهما (يختار ولي الأمر)' : 'Both (Parent Chooses)'}</option>
                            <option value="card_only">{isAr ? 'بطاقة بنكية فقط' : 'Bank Card Only'}</option>
                            <option value="wallet_only">{isAr ? 'محفظة إلكترونية فقط' : 'Mobile Wallet Only'}</option>
                        </select>
                        <Button
                            size="sm"
                            disabled={savingKey === 'route-tuition'}
                            onClick={() => saveRouting('tuition')}
                        >
                            {isAr ? 'حفظ' : 'Save'}
                        </Button>
                    </div>

                    {/* Row 2: Other Fees Default Fallback */}
                    <div className="grid grid-cols-1 items-center gap-3 rounded-lg border p-3 md:grid-cols-4">
                        <div className="font-medium text-sm">{isAr ? 'المصروفات الأخرى — الإعداد الافتراضي' : 'Other Fees Default Fallback'}</div>
                        <select className={SELECT_CLASS} value={otherGw} onChange={(e) => setOtherGw(e.target.value)}>
                            <option value="">{isAr ? 'البوابة الافتراضية' : 'Default Active Gateway'}</option>
                            {onlineGateways.map((g) => (
                                <option key={g.id} value={String(g.id)}>{isAr ? g.name_ar : g.name_en}</option>
                            ))}
                        </select>
                        <select
                            className={SELECT_CLASS}
                            value={otherMethod}
                            onChange={(e) => setOtherMethod(e.target.value as 'card_only' | 'wallet_only' | 'both')}
                        >
                            <option value="both">{isAr ? 'كلاهما (يختار ولي الأمر)' : 'Both (Parent Chooses)'}</option>
                            <option value="card_only">{isAr ? 'بطاقة بنكية فقط' : 'Bank Card Only'}</option>
                            <option value="wallet_only">{isAr ? 'محفظة إلكترونية فقط' : 'Mobile Wallet Only'}</option>
                        </select>
                        <Button
                            size="sm"
                            disabled={savingKey === 'route-other_fees'}
                            onClick={() => saveRouting('other_fees')}
                        >
                            {isAr ? 'حفظ' : 'Save'}
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
