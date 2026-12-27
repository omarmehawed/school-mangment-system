import { Head, Link, router } from '@inertiajs/react';
import {
    Activity,
    ArrowLeft,
    ArrowRight,
    Check,
    Copy,
    Eye,
    RefreshCw,
    Search,
} from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { PaginationBar, type LaravelPaginatorLike } from '@/components/shared/pagination-bar';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type AttemptEvent = {
    id: number;
    event_type: string;
    external_event_id: string | null;
    signature_verified: boolean;
    payload: Record<string, unknown> | null;
    processed_at: string | null;
    created_at: string | null;
};

type AttemptRow = {
    id: number;
    attempt_reference: string;
    transaction_reference: string;
    provider_reference: string | null;
    status: string;
    gateway_code: string;
    gateway_name_en: string;
    gateway_name_ar: string;
    payment_channel: string;
    online_method: 'card' | 'wallet';
    amount: string;
    currency_code: string;
    target_type: string;
    target_en: string;
    target_ar: string;
    student_id: number | null;
    student_name_en: string;
    student_name_ar: string;
    student_number: string;
    student_avatar_url: string | null;
    grade_en: string;
    grade_ar: string;
    initiated_by: string | null;
    failure_reason: string | null;
    safe_metadata: Record<string, unknown>;
    created_at: string | null;
    completed_at: string | null;
    events: AttemptEvent[];
};

type Props = {
    currencyCode: string;
    attempts: LaravelPaginatorLike & {
        data: AttemptRow[];
    };
    onlineGateways: Array<{ id: number; code: string; name_en: string; name_ar: string }>;
    otherFees: Array<{ id: number; name_en: string; name_ar: string }>;
    filters: {
        search: string;
        target_type: string;
        other_fee_id: string;
        status: string;
        gateway_code: string;
        online_method: string;
        from_date: string;
        to_date: string;
    };
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export default function FinancePaymentAttemptsPage({
    currencyCode,
    attempts,
    onlineGateways,
    otherFees,
    filters,
}: Props) {
    const { locale, formatDateTime } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'الشؤون المالية' : 'Finance', href: '/finance' },
        { title: isAr ? 'بوابات الدفع' : 'Payment Gateways', href: '/finance/gateways' },
        { title: isAr ? 'مراقب محاولات الدفع' : 'Payment Attempts Monitor', href: '/finance/gateways/attempts' },
    ]);

    const [state, setState] = useState(filters);
    const [detailRow, setDetailRow] = useState<AttemptRow | null>(null);
    const [copiedRef, setCopiedRef] = useState<string | null>(null);
    const [reverifyingId, setReverifyingId] = useState<number | null>(null);

    const applyFilters = (patch?: Partial<typeof state>) => {
        const next = { ...state, ...(patch ?? {}) };
        setState(next);
        router.get('/finance/gateways/attempts', next, { preserveState: true, preserveScroll: true, replace: true });
    };

    const copyText = (text: string) => {
        if (navigator.clipboard) {
            void navigator.clipboard.writeText(text);
        }
        setCopiedRef(text);
        setTimeout(() => setCopiedRef(null), 1500);
    };

    const reverify = (attemptId: number) => {
        setReverifyingId(attemptId);
        router.post(`/finance/attempts/${attemptId}/reverify`, {}, {
            preserveScroll: true,
            onFinish: () => setReverifyingId(null),
        });
    };

    const statusBadge = (s: string) => {
        if (s === 'completed' || s === 'succeeded') {
            return <Badge className="bg-emerald-600 text-white">{isAr ? 'ناجحة' : 'Completed'}</Badge>;
        }
        if (s === 'failed' || s === 'cancelled') {
            return <Badge variant="destructive">{isAr ? 'فاشلة' : 'Failed'}</Badge>;
        }
        return <Badge variant="secondary">{isAr ? 'معلقة' : 'Pending'}</Badge>;
    };

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={isAr ? 'مراقب محاولات الدفع' : 'Payment Attempts Monitor'} />

            <PageHeader
                title={isAr ? 'مراقب محاولات الدفع الإلكتروني' : 'Payment Attempts Monitor'}
                description={
                    isAr
                        ? 'تتبّع كامل لجميع محاولات الدفع الإلكتروني مع أرقام عمليات البوابة وبيانات الويب هوك وإعادة التحقق الفوري.'
                        : 'Full audit trail of online payment attempts with gateway transaction IDs, webhook timelines, and active re-verification.'
                }
                actions={
                    <Button asChild variant="outline" size="sm">
                        <Link href="/finance/gateways">
                            {isAr ? <ArrowRight className="me-1.5 size-4" /> : <ArrowLeft className="me-1.5 size-4" />}
                            {isAr ? 'العودة لبوابات الدفع' : 'Back to Gateways'}
                        </Link>
                    </Button>
                }
            />

            {/* Comprehensive Filter Bar */}
            <Card className="bg-white">
                <CardContent className="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div className="relative lg:col-span-2">
                        <Search className="pointer-events-none absolute start-3 top-2.5 size-4 text-muted-foreground" />
                        <Input
                            className="ps-9"
                            placeholder={isAr ? 'بحث برقم الطالب (STU-...) أو الاسم أو رقم عملية البوابة...' : 'Search Student # (STU-...), name, or Gateway Tx ID...'}
                            value={state.search}
                            onChange={(e) => setState({ ...state, search: e.target.value })}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                        />
                    </div>
                    <select
                        className={SELECT_CLASS}
                        value={state.target_type}
                        onChange={(e) => applyFilters({ target_type: e.target.value, other_fee_id: '' })}
                    >
                        <option value="all">{isAr ? 'كل أنواع المصروفات' : 'All Fee Types'}</option>
                        <option value="tuition">{isAr ? 'مصاريف دراسية' : 'Tuition Fees'}</option>
                        <option value="installment">{isAr ? 'قسط' : 'Installment'}</option>
                        <option value="other_fee">{isAr ? 'مصروفات أخرى' : 'Other Fees'}</option>
                    </select>
                    {state.target_type === 'other_fee' ? (
                        <select
                            className={SELECT_CLASS}
                            value={state.other_fee_id}
                            onChange={(e) => applyFilters({ other_fee_id: e.target.value })}
                        >
                            <option value="">{isAr ? 'كل المصروفات الأخرى' : 'All Other Fees'}</option>
                            {otherFees.map((f) => (
                                <option key={f.id} value={String(f.id)}>{isAr ? f.name_ar : f.name_en}</option>
                            ))}
                        </select>
                    ) : (
                        <select
                            className={SELECT_CLASS}
                            value={state.status}
                            onChange={(e) => applyFilters({ status: e.target.value })}
                        >
                            <option value="all">{isAr ? 'كل الحالات' : 'All Statuses'}</option>
                            <option value="completed">{isAr ? 'ناجحة' : 'Completed'}</option>
                            <option value="failed">{isAr ? 'فاشلة' : 'Failed'}</option>
                            <option value="pending">{isAr ? 'معلقة' : 'Pending / Initiated'}</option>
                        </select>
                    )}

                    <select
                        className={SELECT_CLASS}
                        value={state.gateway_code}
                        onChange={(e) => applyFilters({ gateway_code: e.target.value })}
                    >
                        <option value="all">{isAr ? 'كل بوابات الدفع' : 'All Gateways'}</option>
                        {onlineGateways.map((g) => (
                            <option key={g.code} value={g.code}>{isAr ? g.name_ar : g.name_en}</option>
                        ))}
                    </select>
                    <select
                        className={SELECT_CLASS}
                        value={state.online_method}
                        onChange={(e) => applyFilters({ online_method: e.target.value })}
                    >
                        <option value="all">{isAr ? 'كل وسائل الدفع' : 'All Methods'}</option>
                        <option value="card">{isAr ? 'بطاقة بنكية' : 'Bank Card'}</option>
                        <option value="wallet">{isAr ? 'محفظة إلكترونية' : 'Mobile Wallet'}</option>
                    </select>
                    <Input
                        type="date"
                        value={state.from_date}
                        onChange={(e) => applyFilters({ from_date: e.target.value })}
                    />
                    <Input
                        type="date"
                        value={state.to_date}
                        onChange={(e) => applyFilters({ to_date: e.target.value })}
                    />
                </CardContent>
            </Card>

            {/* Attempts Table */}
            <Card className="bg-white">
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'الطالب' : 'Student'}</TableHead>
                                    <TableHead>{isAr ? 'البند المدفوع' : 'Payment Target'}</TableHead>
                                    <TableHead>{isAr ? 'المبلغ' : 'Amount'}</TableHead>
                                    <TableHead>{isAr ? 'البوابة والوسيلة' : 'Gateway & Method'}</TableHead>
                                    <TableHead>{isAr ? 'الحالة وسبب الفشل' : 'Status & Reason'}</TableHead>
                                    <TableHead>{isAr ? 'رقم العملية والمرجع' : 'Gateway Tx ID & Ref'}</TableHead>
                                    <TableHead>{isAr ? 'التاريخ والساعة' : 'Date & Time'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'إجراءات' : 'Actions'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {attempts.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={8} className="py-10 text-center text-sm text-muted-foreground">
                                            {isAr ? 'لا توجد محاولات دفع مطابقة للفلاتر.' : 'No matching payment attempts.'}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    attempts.data.map((row) => (
                                        <TableRow key={row.id}>
                                            <TableCell>
                                                <div className="flex items-center gap-2.5">
                                                    <UserAvatar src={row.student_avatar_url} name={isAr ? row.student_name_ar : row.student_name_en} size="sm" />
                                                    <div>
                                                        <p className="text-sm font-medium">{isAr ? row.student_name_ar : row.student_name_en}</p>
                                                        <p className="text-xs text-muted-foreground">
                                                            <span className="font-mono">{row.student_number}</span> · {isAr ? row.grade_ar : row.grade_en}
                                                        </p>
                                                    </div>
                                                </div>
                                            </TableCell>
                                            <TableCell className="text-xs font-medium">
                                                {isAr ? row.target_ar : row.target_en}
                                            </TableCell>
                                            <TableCell className="font-bold" dir="ltr">
                                                {row.amount} {row.currency_code || currencyCode}
                                            </TableCell>
                                            <TableCell className="text-xs">
                                                <div className="font-medium">{isAr ? row.gateway_name_ar : row.gateway_name_en}</div>
                                                <Badge variant="outline" className="mt-1 text-[10px]">
                                                    {row.online_method === 'wallet'
                                                        ? (isAr ? 'محفظة إلكترونية' : 'Wallet')
                                                        : (isAr ? 'بطاقة بنكية' : 'Card')}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="max-w-[200px]">
                                                {statusBadge(row.status)}
                                                {row.failure_reason && (
                                                    <p className="mt-1 truncate text-[11px] text-rose-600" title={row.failure_reason}>
                                                        {row.failure_reason}
                                                    </p>
                                                )}
                                            </TableCell>
                                            <TableCell className="font-mono text-[11px]">
                                                {row.provider_reference && (
                                                    <div className="flex items-center gap-1">
                                                        <span className="font-semibold text-slate-900">{row.provider_reference}</span>
                                                        <button
                                                            type="button"
                                                            onClick={() => copyText(row.provider_reference!)}
                                                            className="text-muted-foreground hover:text-foreground"
                                                        >
                                                            {copiedRef === row.provider_reference ? <Check className="size-3 text-emerald-600" /> : <Copy className="size-3" />}
                                                        </button>
                                                    </div>
                                                )}
                                                <div className="flex items-center gap-1 text-muted-foreground">
                                                    <span>{row.attempt_reference}</span>
                                                    <button
                                                        type="button"
                                                        onClick={() => copyText(row.attempt_reference)}
                                                        className="hover:text-foreground"
                                                    >
                                                        {copiedRef === row.attempt_reference ? <Check className="size-3 text-emerald-600" /> : <Copy className="size-3" />}
                                                    </button>
                                                </div>
                                            </TableCell>
                                            <TableCell className="text-xs" dir="ltr">
                                                {row.created_at ? formatDateTime(row.created_at) : '—'}
                                            </TableCell>
                                            <TableCell className="text-end">
                                                <div className="flex items-center justify-end gap-1">
                                                    <Button size="sm" variant="outline" onClick={() => setDetailRow(row)}>
                                                        <Eye className="me-1 size-3.5" />
                                                        {isAr ? 'تفاصيل البوابة' : 'Details'}
                                                    </Button>
                                                    <Button
                                                        size="icon"
                                                        variant="ghost"
                                                        disabled={reverifyingId === row.id}
                                                        onClick={() => reverify(row.id)}
                                                        title={isAr ? 'إعادة التحقق' : 'Re-verify'}
                                                    >
                                                        <RefreshCw className={`size-4 ${reverifyingId === row.id ? 'animate-spin' : ''}`} />
                                                    </Button>
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                    <div className="p-4">
                        <PaginationBar paginator={attempts} />
                    </div>
                </CardContent>
            </Card>

            {/* Gateway Details & Webhook Timeline Modal */}
            <Dialog open={detailRow !== null} onOpenChange={(open) => !open && setDetailRow(null)}>
                <DialogContent className="max-h-[90dvh] max-w-2xl overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <Activity className="size-5 text-primary" />
                            {isAr ? 'تفاصيل محاولة الدفع وسجل الويب هوك' : 'Gateway Attempt & Webhook Timeline'}
                        </DialogTitle>
                    </DialogHeader>
                    {detailRow && (
                        <div className="space-y-4 text-xs">
                            <div className="grid grid-cols-2 gap-3 rounded-lg border bg-slate-50 p-3">
                                <div><span className="text-muted-foreground">{isAr ? 'الطالب:' : 'Student:'}</span> <strong>{isAr ? detailRow.student_name_ar : detailRow.student_name_en}</strong> ({detailRow.student_number})</div>
                                <div><span className="text-muted-foreground">{isAr ? 'المبلغ:' : 'Amount:'}</span> <strong dir="ltr">{detailRow.amount} {detailRow.currency_code}</strong></div>
                                <div><span className="text-muted-foreground">{isAr ? 'مرجع البوابة:' : 'Provider Ref:'}</span> <span className="font-mono">{detailRow.provider_reference ?? '—'}</span></div>
                                <div><span className="text-muted-foreground">{isAr ? 'المرجع الداخلي:' : 'Internal Ref:'}</span> <span className="font-mono">{detailRow.attempt_reference}</span></div>
                            </div>

                            {detailRow.failure_reason && (
                                <div className="rounded-lg border border-rose-200 bg-rose-50 p-3 text-rose-800">
                                    <strong>{isAr ? 'سبب الفشل:' : 'Failure Reason:'}</strong> {detailRow.failure_reason}
                                </div>
                            )}

                            <div>
                                <h4 className="mb-2 font-semibold">{isAr ? 'سجل أحداث الويب هوك (PaymentEvents)' : 'Webhook & Verification Timeline'}</h4>
                                {detailRow.events.length === 0 ? (
                                    <p className="rounded-md border p-3 text-muted-foreground">{isAr ? 'لم تصل أحداث ويب هوك بعد.' : 'No webhook events recorded yet.'}</p>
                                ) : (
                                    <div className="space-y-2">
                                        {detailRow.events.map((ev) => (
                                            <div key={ev.id} className="rounded-md border p-2.5">
                                                <div className="flex items-center justify-between">
                                                    <Badge variant="outline" className="font-mono">{ev.event_type}</Badge>
                                                    <span className="text-muted-foreground" dir="ltr">{ev.created_at ? formatDateTime(ev.created_at) : ''}</span>
                                                </div>
                                                {ev.payload && (
                                                    <pre className="mt-2 max-h-36 overflow-auto rounded bg-slate-900 p-2 text-[11px] text-slate-100" dir="ltr">
                                                        {JSON.stringify(ev.payload, null, 2)}
                                                    </pre>
                                                )}
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>

                            <div className="flex justify-end gap-2 pt-2">
                                <Button
                                    size="sm"
                                    disabled={reverifyingId === detailRow.id}
                                    onClick={() => reverify(detailRow.id)}
                                >
                                    <RefreshCw className={`me-1.5 size-4 ${reverifyingId === detailRow.id ? 'animate-spin' : ''}`} />
                                    {isAr ? 'إعادة التحقق مع البوابة' : 'Re-verify with Gateway'}
                                </Button>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </div>
    );
}
