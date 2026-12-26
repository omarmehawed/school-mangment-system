import { router, useForm } from '@inertiajs/react';
import { Activity, CheckCircle2, CreditCard, KeyRound, RefreshCw, Route, ShieldCheck, XCircle } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useLocale } from '@/lib/i18n';
import type { BillableCategoryRow } from '../types';

export type PaymentGatewayRow = {
    id: number;
    code: string;
    name_en: string;
    name_ar: string;
    provider_type: 'online' | 'offline';
    is_active: boolean;
    is_default: boolean;
    allowed_methods: 'card_only' | 'wallet_only' | 'card_and_wallet';
    has_live_credentials: boolean;
    masked_credentials: {
        api_key: string;
        secret_key: string;
        hmac_secret: string;
        merchant_code: string;
    };
};

export type PaymentAttemptMonitorRow = {
    id: number;
    attempt_reference: string;
    gateway_code: string;
    payment_channel: string | null;
    status: string;
    failure_reason: string | null;
    provider_reference: string | null;
    initiated_at: string | null;
    completed_at: string | null;
    initiator: { id: number; name: string; email: string | null } | null;
    transaction: {
        id: number;
        reference: string;
        amount: string;
        currency_code: string;
        student?: {
            id: number;
            student_number?: string | null;
            first_name?: string | null;
            father_full_name?: string | null;
            first_name_en?: string | null;
            last_name_en?: string | null;
        } | null;
    } | null;
    events: Array<{
        id: number;
        event_type: string;
        signature_verified: boolean;
        payload: Record<string, unknown> | null;
        processed_at: string | null;
    }>;
};

type Props = {
    gateways: PaymentGatewayRow[];
    categories: BillableCategoryRow[];
    categoryRoutes: Record<number, number>;
    categoryRoutePolicies?: Record<number, 'card_only' | 'wallet_only' | 'both'>;
    attempts: PaymentAttemptMonitorRow[];
};

export function GatewayMonitorTab({ gateways, categories, categoryRoutes, categoryRoutePolicies = {}, attempts }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    const [editingGateway, setEditingGateway] = useState<PaymentGatewayRow | null>(null);
    const [timelineTarget, setTimelineTarget] = useState<PaymentAttemptMonitorRow | null>(null);
    const [statusFilter, setStatusFilter] = useState<string>('all');
    const [channelFilter, setChannelFilter] = useState<string>('all');

    const gwForm = useForm({
        is_active: false,
        is_default: false,
        allowed_methods: 'card_and_wallet',
        credentials: {
            api_key: '',
            secret_key: '',
            hmac_secret: '',
            merchant_code: '',
        },
    });

    const openEditGateway = (gw: PaymentGatewayRow) => {
        setEditingGateway(gw);
        gwForm.setData({
            is_active: gw.is_active,
            is_default: gw.is_default,
            allowed_methods: gw.allowed_methods,
            credentials: {
                api_key: gw.masked_credentials.api_key,
                secret_key: gw.masked_credentials.secret_key,
                hmac_secret: gw.masked_credentials.hmac_secret,
                merchant_code: gw.masked_credentials.merchant_code,
            },
        });
    };

    const submitGateway = (e: React.FormEvent) => {
        e.preventDefault();
        if (!editingGateway) return;
        gwForm.patch(`/finance/gateways/${editingGateway.id}`, {
            preserveScroll: true,
            onSuccess: () => setEditingGateway(null),
        });
    };

    const saveRoute = (categoryId: number, gatewayId: string, policy?: 'card_only' | 'wallet_only' | 'both') => {
        const effectivePolicy = policy ?? categoryRoutePolicies[categoryId] ?? 'both';
        router.post(
            '/finance/gateways/category-routes',
            {
                billable_category_id: categoryId,
                payment_gateway_id: gatewayId === 'default' ? null : Number(gatewayId),
                allowed_online_methods: effectivePolicy,
            },
            { preserveScroll: true },
        );
    };

    const onlineGateways = gateways.filter((g) => g.provider_type === 'online');

    const filteredAttempts = attempts.filter((a) => {
        if (statusFilter !== 'all' && a.status !== statusFilter) return false;
        if (channelFilter !== 'all' && a.payment_channel !== channelFilter) return false;
        return true;
    });

    const channelLabel = (ch: string | null) => {
        switch (ch) {
            case 'parent_portal_card':
                return isAr ? 'بوابة ولي الأمر — بطاقة بنكية' : 'Parent Portal — Card';
            case 'parent_portal_wallet':
                return isAr ? 'بوابة ولي الأمر — محفظة إلكترونية' : 'Parent Portal — Wallet';
            case 'cash_at_school':
                return isAr ? 'نقدي في المدرسة' : 'Cash at School';
            case 'pos_visa_at_school':
                return isAr ? 'ماكينة فيزا POS بالمدرسة' : 'POS Visa at School';
            default:
                return ch || '—';
        }
    };

    return (
        <div className="space-y-6">
            {/* 1. Payment Gateways Configuration (Encrypted at Rest, Masked in UI) */}
            <Card className="bg-white">
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        <KeyRound className="h-4 w-4 text-primary" />
                        {isAr ? 'إعداد بوابات الدفع الإلكتروني والمحلي' : 'Payment Gateways Configuration (Encrypted)'}
                    </CardTitle>
                    <CardDescription>
                        {isAr
                            ? 'يتم تشفير المفاتيح السرية تلقائياً ولا تُعرض أبداً كنص صريح. ترك الحقل فارغاً أو مقنّعاً يحافظ على المفتاح الحالي.'
                            : 'API & HMAC secrets are encrypted at rest and always masked (`••••`). Leaving a secret field blank or masked preserves the saved key.'}
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
                    {gateways.map((gw) => (
                        <div key={gw.id} className="flex flex-col justify-between gap-3 rounded-xl border p-4">
                            <div className="space-y-1.5">
                                <div className="flex items-center justify-between gap-2">
                                    <span className="font-semibold">{isAr ? gw.name_ar : gw.name_en}</span>
                                    <div className="flex items-center gap-1">
                                        {gw.is_default && (
                                            <Badge variant="default" className="text-[10px]">
                                                {isAr ? 'افتراضي' : 'Default'}
                                            </Badge>
                                        )}
                                        <Badge variant={gw.is_active ? 'secondary' : 'outline'} className="text-[10px]">
                                            {gw.is_active ? (isAr ? 'مفعّل' : 'Active') : (isAr ? 'معطّل' : 'Inactive')}
                                        </Badge>
                                    </div>
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    {gw.provider_type === 'online'
                                        ? gw.has_live_credentials
                                            ? isAr
                                                ? 'المفاتيح مهيأة ومشفرة'
                                                : 'Encrypted live credentials saved'
                                            : isAr
                                              ? 'لم يتم إدخال مفاتيح API بعد'
                                              : 'API credentials not configured yet'
                                        : isAr
                                          ? 'قناة تحصيل مدرسية محلية'
                                          : 'Offline school collection channel'}
                                </p>
                                <div className="flex flex-wrap gap-1 pt-1">
                                    <Badge variant="outline" className="text-[10px]">
                                        {gw.allowed_methods}
                                    </Badge>
                                    {gw.masked_credentials.api_key && (
                                        <Badge variant="outline" className="font-mono text-[10px]" dir="ltr">
                                            API: {gw.masked_credentials.api_key}
                                        </Badge>
                                    )}
                                </div>
                            </div>
                            <Button size="sm" variant="outline" onClick={() => openEditGateway(gw)}>
                                <CreditCard className="me-1.5 h-3.5 w-3.5" />
                                {isAr ? 'إعداد البوابة' : 'Configure Gateway'}
                            </Button>
                        </div>
                    ))}
                </CardContent>
            </Card>

            {/* 2. Category-to-Gateway Routing Rules */}
            <Card className="bg-white">
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        <Route className="h-4 w-4 text-primary" />
                        {isAr ? 'توجيه فئات المصروفات إلى بوابات الدفع' : 'Category-to-Gateway Routing Rules'}
                    </CardTitle>
                    <CardDescription>
                        {isAr
                            ? 'يمكن توجيه كل فئة (مصروفات دراسية، رحلات، زي مدرسي، أوراق رسمية) إلى بوابة دفع محددة مع البوابة الافتراضية كخيار احتياطي.'
                            : 'Route each Billable Category (Tuition, Trips, Uniforms, Official Papers) to a specific gateway, falling back to the default gateway for mixed or unmapped invoices.'}
                    </CardDescription>
                </CardHeader>
                <CardContent className="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{isAr ? 'فئة المصروفات' : 'Billable Category'}</TableHead>
                                <TableHead>{isAr ? 'بوابة الدفع المخصصة' : 'Assigned Online Gateway'}</TableHead>
                                <TableHead>{isAr ? 'طريقة الدفع الأونلاين المعتمدة' : 'Allowed Online Payment Method'}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {categories.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={3} className="py-6 text-center text-sm text-muted-foreground">
                                        {isAr ? 'أضف فئات المصروفات أولاً من تبويب إعداد المصروفات.' : 'Create billable categories in Step 1 (Fee Setup) first.'}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                categories.map((cat) => {
                                    const currentGatewayVal = categoryRoutes[cat.id] ? String(categoryRoutes[cat.id]) : 'default';
                                    const currentPolicy = categoryRoutePolicies[cat.id] ?? 'both';
                                    return (
                                    <TableRow key={cat.id}>
                                        <TableCell className="font-medium">{isAr ? cat.name_ar : cat.name_en}</TableCell>
                                        <TableCell className="max-w-xs">
                                            <Select
                                                value={currentGatewayVal}
                                                onValueChange={(v) => saveRoute(cat.id, v, currentPolicy)}
                                            >
                                                <SelectTrigger><SelectValue /></SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="default">
                                                        {isAr ? 'البوابة الافتراضية للمدرسة' : 'Default Active Gateway'}
                                                    </SelectItem>
                                                    {onlineGateways.map((gw) => (
                                                        <SelectItem key={gw.id} value={String(gw.id)}>
                                                            {isAr ? gw.name_ar : gw.name_en}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </TableCell>
                                        <TableCell className="max-w-xs">
                                            <Select
                                                value={currentPolicy}
                                                onValueChange={(v) =>
                                                    saveRoute(cat.id, currentGatewayVal, v as 'card_only' | 'wallet_only' | 'both')
                                                }
                                            >
                                                <SelectTrigger data-test={`category-policy-${cat.id}`}>
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="both">
                                                        {isAr ? 'كلاهما — يختار ولي الأمر' : 'Both — Parent Chooses'}
                                                    </SelectItem>
                                                    <SelectItem value="card_only">
                                                        {isAr ? 'بطاقة بنكية فقط' : 'Bank Card Only'}
                                                    </SelectItem>
                                                    <SelectItem value="wallet_only">
                                                        {isAr ? 'محفظة إلكترونية فقط' : 'Mobile Wallet Only'}
                                                    </SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </TableCell>
                                    </TableRow>
                                    );
                                })
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            {/* 3. Payment Attempts & Events Monitor */}
            <Card className="bg-white">
                <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Activity className="h-4 w-4 text-primary" />
                            {isAr ? 'مراقب محاولات الدفع والأحداث' : 'Payment Attempts & Gateway Events Monitor'}
                        </CardTitle>
                        <CardDescription>
                            {isAr
                                ? 'متابعة العمليات الناجحة والفاشلة والمعلقة مع سبب الرفض وإعادة التحقق المباشر من البوابة.'
                                : 'Inspect succeeded, failed, cancelled, and pending/stuck attempts with failure reasons and server-side re-verification.'}
                        </CardDescription>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Select value={statusFilter} onValueChange={setStatusFilter}>
                            <SelectTrigger className="w-40"><SelectValue /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{isAr ? 'كل الحالات' : 'All Statuses'}</SelectItem>
                                <SelectItem value="succeeded">{isAr ? 'ناجحة' : 'Succeeded'}</SelectItem>
                                <SelectItem value="pending">{isAr ? 'معلقة' : 'Pending / Stuck'}</SelectItem>
                                <SelectItem value="failed">{isAr ? 'فاشلة' : 'Failed'}</SelectItem>
                                <SelectItem value="cancelled">{isAr ? 'ملغاة' : 'Cancelled'}</SelectItem>
                            </SelectContent>
                        </Select>
                        <Select value={channelFilter} onValueChange={setChannelFilter}>
                            <SelectTrigger className="w-48"><SelectValue /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{isAr ? 'كل قنوات الدفع' : 'All Channels'}</SelectItem>
                                <SelectItem value="parent_portal_card">{isAr ? 'بوابة ولي الأمر — بطاقة' : 'Parent Portal — Card'}</SelectItem>
                                <SelectItem value="parent_portal_wallet">{isAr ? 'بوابة ولي الأمر — محفظة' : 'Parent Portal — Wallet'}</SelectItem>
                                <SelectItem value="cash_at_school">{isAr ? 'نقدي في المدرسة' : 'Cash at School'}</SelectItem>
                                <SelectItem value="pos_visa_at_school">{isAr ? 'فيزا POS بالمدرسة' : 'POS Visa at School'}</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'المرجع / الطالب' : 'Reference & Student'}</TableHead>
                                    <TableHead>{isAr ? 'المبلغ' : 'Amount'}</TableHead>
                                    <TableHead>{isAr ? 'البوابة والقناة' : 'Gateway & Channel'}</TableHead>
                                    <TableHead>{isAr ? 'الحالة وسبب الفشل' : 'Status & Failure Reason'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'إجراءات' : 'Actions'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {filteredAttempts.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={5} className="py-10 text-center text-sm text-muted-foreground">
                                            {isAr ? 'لا توجد محاولات دفع مطابقة.' : 'No payment attempts recorded yet.'}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    filteredAttempts.map((a) => (
                                        <TableRow key={a.id}>
                                            <TableCell>
                                                <div className="font-mono text-xs font-semibold" dir="ltr">
                                                    {a.transaction?.reference ?? a.attempt_reference}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {a.initiator?.name ?? '—'}
                                                </div>
                                            </TableCell>
                                            <TableCell className="font-semibold" dir="ltr">
                                                {a.transaction ? `${a.transaction.amount} ${a.transaction.currency_code}` : '—'}
                                            </TableCell>
                                            <TableCell>
                                                <div className="text-sm font-medium uppercase">{a.gateway_code}</div>
                                                <div className="text-xs text-muted-foreground">{channelLabel(a.payment_channel)}</div>
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant={a.status === 'succeeded' ? 'default' : a.status === 'failed' ? 'destructive' : 'outline'}>
                                                    {a.status}
                                                </Badge>
                                                {a.failure_reason && (
                                                    <p className="mt-1 max-w-xs text-xs text-destructive">{a.failure_reason}</p>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-end">
                                                <div className="flex justify-end gap-1.5">
                                                    {a.status === 'pending' && (
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                router.post(`/finance/attempts/${a.id}/reverify`, {}, { preserveScroll: true })
                                                            }
                                                        >
                                                            <RefreshCw className="me-1 h-3.5 w-3.5" />
                                                            {isAr ? 'إعادة التحقق' : 'Re-verify'}
                                                        </Button>
                                                    )}
                                                    <Button size="sm" variant="ghost" onClick={() => setTimelineTarget(a)}>
                                                        {isAr ? 'سجل الأحداث' : 'Events'} ({a.events.length})
                                                    </Button>
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            {/* Configure Gateway Modal */}
            <Dialog open={editingGateway !== null} onOpenChange={(o) => !o && setEditingGateway(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <ShieldCheck className="h-5 w-5 text-primary" />
                            {editingGateway ? (isAr ? editingGateway.name_ar : editingGateway.name_en) : ''}
                        </DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitGateway} className="space-y-3">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <label className="flex items-center gap-2 rounded-lg border p-2.5 text-sm">
                                <input
                                    type="checkbox"
                                    checked={gwForm.data.is_active}
                                    onChange={(e) => gwForm.setData('is_active', e.target.checked)}
                                />
                                <span>{isAr ? 'تفعيل البوابة' : 'Gateway Active'}</span>
                            </label>
                            <label className="flex items-center gap-2 rounded-lg border p-2.5 text-sm">
                                <input
                                    type="checkbox"
                                    checked={gwForm.data.is_default}
                                    onChange={(e) => gwForm.setData('is_default', e.target.checked)}
                                />
                                <span>{isAr ? 'البوابة الافتراضية' : 'Default Gateway'}</span>
                            </label>
                        </div>

                        <div className="space-y-1">
                            <Label>{isAr ? 'وسائل الدفع المسموحة' : 'Allowed Payment Methods'}</Label>
                            <Select
                                value={gwForm.data.allowed_methods}
                                onValueChange={(v) => gwForm.setData('allowed_methods', v)}
                            >
                                <SelectTrigger><SelectValue /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="card_and_wallet">{isAr ? 'بطاقة بنكية ومحفظة إلكترونية' : 'Card & Wallet'}</SelectItem>
                                    <SelectItem value="card_only">{isAr ? 'بطاقة بنكية فقط' : 'Card Only'}</SelectItem>
                                    <SelectItem value="wallet_only">{isAr ? 'محفظة إلكترونية فقط' : 'Wallet Only'}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        {editingGateway?.provider_type === 'online' && (
                            <div className="space-y-2.5 rounded-lg border bg-muted/20 p-3">
                                <p className="text-xs font-medium text-muted-foreground">
                                    {isAr
                                        ? 'المفاتيح مشفرة عند الحفظ. اترك الحقل كما هو للاحتفاظ بالقيمة الحالية.'
                                        : 'Encrypted credentials. Leave unchanged (`••••`) or empty to preserve existing secrets.'}
                                </p>
                                {(['api_key', 'secret_key', 'hmac_secret', 'merchant_code'] as const).map((field) => (
                                    <div key={field} className="space-y-1">
                                        <Label className="text-xs uppercase">{field.replace('_', ' ')}</Label>
                                        <Input
                                            dir="ltr"
                                            value={gwForm.data.credentials[field]}
                                            onChange={(e) =>
                                                gwForm.setData('credentials', {
                                                    ...gwForm.data.credentials,
                                                    [field]: e.target.value,
                                                })
                                            }
                                            placeholder="••••"
                                        />
                                    </div>
                                ))}
                            </div>
                        )}

                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setEditingGateway(null)}>
                                {isAr ? 'إلغاء' : 'Cancel'}
                            </Button>
                            <Button type="submit" disabled={gwForm.processing}>
                                {isAr ? 'حفظ الإعدادات' : 'Save Settings'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Event Timeline Modal */}
            <Dialog open={timelineTarget !== null} onOpenChange={(o) => !o && setTimelineTarget(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {isAr ? 'سجل أحداث المحاولة' : 'Attempt Event Timeline'} — {timelineTarget?.attempt_reference}
                        </DialogTitle>
                    </DialogHeader>
                    <div className="max-h-80 space-y-2 overflow-y-auto">
                        {timelineTarget?.events.map((ev) => (
                            <div key={ev.id} className="rounded-lg border p-3 text-xs">
                                <div className="flex items-center justify-between">
                                    <span className="font-mono font-semibold">{ev.event_type}</span>
                                    {ev.signature_verified ? (
                                        <span className="inline-flex items-center gap-1 text-emerald-700">
                                            <CheckCircle2 className="h-3.5 w-3.5" /> Verified
                                        </span>
                                    ) : (
                                        <span className="inline-flex items-center gap-1 text-destructive">
                                            <XCircle className="h-3.5 w-3.5" /> Unverified
                                        </span>
                                    )}
                                </div>
                                {ev.processed_at && (
                                    <p className="mt-1 text-muted-foreground" dir="ltr">{ev.processed_at}</p>
                                )}
                            </div>
                        ))}
                    </div>
                </DialogContent>
            </Dialog>
        </div>
    );
}
