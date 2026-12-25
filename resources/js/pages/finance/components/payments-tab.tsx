import { router, useForm } from '@inertiajs/react';
import { Check, FileText, FlaskConical, Lock, Plus, RefreshCw, Split, Wallet } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useLocale } from '@/lib/i18n';
import type {
    CashDrawerSessionRow,
    ChargeRow,
    FinanceLookups,
    Paginated,
    PaymentTransactionRow,
} from '../types';
import { studentDisplayName } from '../types';

type Props = {
    payments: Paginated<PaymentTransactionRow>;
    cashDrawers: CashDrawerSessionRow[];
    charges: Paginated<ChargeRow>;
    lookups: FinanceLookups;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

function csrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

export function PaymentsTab({ payments, cashDrawers, charges, lookups }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    const [manualOpen, setManualOpen] = useState(false);
    const [drawerOpen, setDrawerOpen] = useState(false);
    const [sandboxOpen, setSandboxOpen] = useState(false);
    const [allocateTarget, setAllocateTarget] = useState<PaymentTransactionRow | null>(null);
    const [closeDrawerTarget, setCloseDrawerTarget] = useState<CashDrawerSessionRow | null>(null);

    const [simTxId, setSimTxId] = useState<string>(String(payments.data[0]?.id ?? ''));
    const [simScenario, setSimScenario] = useState<string>(lookups.sandbox_scenarios[0] ?? 'success');
    const [simResult, setSimResult] = useState<string | null>(null);
    const [simLoading, setSimLoading] = useState(false);

    const manualForm = useForm({
        branch_id: String(lookups.branches[0]?.id ?? ''),
        payment_method_id: String(lookups.payment_methods[0]?.id ?? ''),
        amount: '',
        currency_code: 'USD',
        external_bank_reference: '',
    });

    const drawerForm = useForm({
        branch_id: String(lookups.branches[0]?.id ?? ''),
        opening_float: '0.00',
        currency_code: 'USD',
    });

    const sandboxForm = useForm({
        branch_id: String(lookups.branches[0]?.id ?? ''),
        payment_method_id: String(lookups.payment_methods[0]?.id ?? ''),
        amount: '100.00',
        currency_code: 'USD',
        scenario: lookups.sandbox_scenarios[0] ?? 'success',
    });

    const allocateForm = useForm({
        charge_id: String(charges.data[0]?.id ?? ''),
        amount: '',
    });

    const handleSandboxInitiate = async (e: React.FormEvent) => {
        e.preventDefault();
        setSimLoading(true);
        try {
            const res = await fetch('/finance/sandbox/initiate', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify(sandboxForm.data),
            });
            const json = await res.json();
            setSimResult(JSON.stringify(json));
            setSandboxOpen(false);
            router.reload({ only: ['payments', 'metrics'] });
        } finally {
            setSimLoading(false);
        }
    };

    const handleSimulateWebhook = async () => {
        if (!simTxId) {
            return;
        }
        setSimLoading(true);
        try {
            const res = await fetch(`/finance/sandbox/${simTxId}/simulate-webhook`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify({ scenario: simScenario }),
            });
            const json = await res.json();
            setSimResult(JSON.stringify(json));
            router.reload({ only: ['payments', 'metrics'] });
        } finally {
            setSimLoading(false);
        }
    };

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap gap-2">
                <Button size="sm" onClick={() => setManualOpen(true)}>
                    <Plus className="me-1.5 size-4" />
                    {t('finance.payments.record_manual')}
                </Button>
                <Button size="sm" variant="outline" onClick={() => setDrawerOpen(true)}>
                    <Wallet className="me-1.5 size-4" />
                    {t('finance.payments.open_drawer')}
                </Button>
                <Button size="sm" variant="secondary" onClick={() => setSandboxOpen(true)}>
                    <FlaskConical className="me-1.5 size-4" />
                    {t('finance.sandbox.initiate')}
                </Button>
            </div>

            {/* Payments Ledger */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('finance.payments.title')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="rounded-md border overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('finance.payments.reference')}</TableHead>
                                    <TableHead>{t('finance.common.student')}</TableHead>
                                    <TableHead>{t('finance.payments.method')}</TableHead>
                                    <TableHead>{t('finance.common.amount')}</TableHead>
                                    <TableHead>{t('finance.common.status')}</TableHead>
                                    <TableHead className="text-end">{t('finance.common.actions')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {payments.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={6} className="py-6 text-center text-muted-foreground">
                                            {t('finance.common.no_records')}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    payments.data.map((p) => (
                                        <TableRow key={p.id}>
                                            <TableCell className="font-mono text-xs">{p.reference}</TableCell>
                                            <TableCell>
                                                {studentDisplayName(p.financial_account?.student, isAr)}
                                            </TableCell>
                                            <TableCell>
                                                {p.payment_method
                                                    ? isAr
                                                        ? p.payment_method.name_ar
                                                        : p.payment_method.name_en
                                                    : '—'}
                                            </TableCell>
                                            <TableCell>
                                                {p.amount} {p.currency_code}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant={p.status === 'succeeded' ? 'default' : 'secondary'}>
                                                    {p.status}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-end space-x-1.5">
                                                {p.status === 'pending_verification' && (
                                                    <Button
                                                        size="sm"
                                                        onClick={() =>
                                                            router.post(
                                                                `/finance/payments/${p.id}/verify`,
                                                                { approve: true },
                                                                { preserveScroll: true },
                                                            )
                                                        }
                                                    >
                                                        <Check className="me-1 size-3.5" />
                                                        {t('finance.payments.verify')}
                                                    </Button>
                                                )}
                                                {p.status === 'succeeded' && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => {
                                                            allocateForm.setData('amount', p.amount);
                                                            setAllocateTarget(p);
                                                        }}
                                                    >
                                                        <Split className="me-1 size-3.5" />
                                                        {t('finance.payments.allocate')}
                                                    </Button>
                                                )}
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        router.post(
                                                            `/finance/payments/${p.id}/reconcile`,
                                                            {},
                                                            { preserveScroll: true },
                                                        )
                                                    }
                                                >
                                                    <RefreshCw className="me-1 size-3.5" />
                                                    {t('finance.payments.reconcile')}
                                                </Button>
                                                <Button size="sm" variant="outline" asChild>
                                                    <a
                                                        href={`/finance/payments/${p.id}/receipt.pdf`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                    >
                                                        <FileText className="me-1 size-3.5" />
                                                        {t('finance.payments.receipt_pdf')}
                                                    </a>
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            {/* Cash Drawer Sessions */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('finance.payments.cash_drawers')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="rounded-md border overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('finance.payments.cashier')}</TableHead>
                                    <TableHead>{t('finance.payments.opening_float')}</TableHead>
                                    <TableHead>{t('finance.payments.expected_cash')}</TableHead>
                                    <TableHead>{t('finance.common.status')}</TableHead>
                                    <TableHead className="text-end">{t('finance.common.actions')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {cashDrawers.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={5} className="py-6 text-center text-muted-foreground">
                                            {t('finance.common.no_records')}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    cashDrawers.map((d) => (
                                        <TableRow key={d.id}>
                                            <TableCell>{d.cashier?.name ?? `#${d.cashier_id}`}</TableCell>
                                            <TableCell>
                                                {d.opening_float} {d.currency_code}
                                            </TableCell>
                                            <TableCell>{d.expected_cash_total ?? d.opening_float}</TableCell>
                                            <TableCell>
                                                <Badge variant={d.status === 'open' ? 'default' : 'secondary'}>
                                                    {d.status}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-end">
                                                {d.status === 'open' && (
                                                    <Button
                                                        size="sm"
                                                        variant="destructive"
                                                        onClick={() => setCloseDrawerTarget(d)}
                                                    >
                                                        <Lock className="me-1 size-3.5" />
                                                        {t('finance.payments.close_drawer')}
                                                    </Button>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            {/* Fake Sandbox Gateway Webhook Simulator */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('finance.sandbox.title')}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    <div className="grid gap-3 sm:grid-cols-3">
                        <select
                            className={SELECT_CLASS}
                            value={simTxId}
                            onChange={(e) => setSimTxId(e.target.value)}
                        >
                            <option value="">{t('finance.refunds.payment_transaction')}</option>
                            {payments.data.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {p.reference} ({p.status})
                                </option>
                            ))}
                        </select>
                        <select
                            className={SELECT_CLASS}
                            value={simScenario}
                            onChange={(e) => setSimScenario(e.target.value)}
                        >
                            {lookups.sandbox_scenarios.map((sc) => (
                                <option key={sc} value={sc}>
                                    {t(`finance.sandbox.scenarios.${sc}`)}
                                </option>
                            ))}
                        </select>
                        <Button
                            type="button"
                            disabled={simLoading || !simTxId}
                            onClick={handleSimulateWebhook}
                        >
                            <FlaskConical className="me-1.5 size-4" />
                            {t('finance.sandbox.simulate_webhook')}
                        </Button>
                    </div>
                    {simResult && (
                        <pre className="overflow-x-auto rounded-md border bg-muted/40 p-3 text-xs">
                            {simResult}
                        </pre>
                    )}
                </CardContent>
            </Card>

            {/* Record Manual Payment FormDialog */}
            <FormDialog
                open={manualOpen}
                onOpenChange={setManualOpen}
                title={t('finance.payments.record_manual')}
                processing={manualForm.processing}
                isDirty={manualForm.isDirty}
                onReset={() => manualForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    manualForm.post('/finance/payments/manual', {
                        preserveScroll: true,
                        onSuccess: () => {
                            manualForm.reset();
                            setManualOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label>{t('finance.common.branch')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={manualForm.data.branch_id}
                            onChange={(e) => manualForm.setData('branch_id', e.target.value)}
                            required
                        >
                            {lookups.branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {isAr ? b.name_ar : b.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label>{t('finance.payments.method')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={manualForm.data.payment_method_id}
                            onChange={(e) => manualForm.setData('payment_method_id', e.target.value)}
                            required
                        >
                            {lookups.payment_methods.map((m) => (
                                <option key={m.id} value={m.id}>
                                    {isAr ? m.name_ar : m.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <Label>{t('finance.common.amount')}</Label>
                            <Input
                                type="number"
                                step="0.01"
                                min="0.01"
                                value={manualForm.data.amount}
                                onChange={(e) => manualForm.setData('amount', e.target.value)}
                                required
                            />
                        </div>
                        <div>
                            <Label>{t('finance.common.currency')}</Label>
                            <Input
                                value={manualForm.data.currency_code}
                                onChange={(e) => manualForm.setData('currency_code', e.target.value)}
                                maxLength={3}
                            />
                        </div>
                    </div>
                    <div>
                        <Label>{t('finance.payments.bank_reference')}</Label>
                        <Input
                            value={manualForm.data.external_bank_reference}
                            onChange={(e) => manualForm.setData('external_bank_reference', e.target.value)}
                        />
                    </div>
                </div>
            </FormDialog>

            {/* Open Cash Drawer FormDialog */}
            <FormDialog
                open={drawerOpen}
                onOpenChange={setDrawerOpen}
                title={t('finance.payments.open_drawer')}
                processing={drawerForm.processing}
                isDirty={drawerForm.isDirty}
                onReset={() => drawerForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    drawerForm.post('/finance/cash-drawers/open', {
                        preserveScroll: true,
                        onSuccess: () => {
                            drawerForm.reset();
                            setDrawerOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label>{t('finance.common.branch')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={drawerForm.data.branch_id}
                            onChange={(e) => drawerForm.setData('branch_id', e.target.value)}
                            required
                        >
                            {lookups.branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {isAr ? b.name_ar : b.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label>{t('finance.payments.opening_float')}</Label>
                        <Input
                            type="number"
                            step="0.01"
                            min="0"
                            value={drawerForm.data.opening_float}
                            onChange={(e) => drawerForm.setData('opening_float', e.target.value)}
                        />
                    </div>
                </div>
            </FormDialog>

            {/* Initiate Sandbox Payment FormDialog */}
            <FormDialog
                open={sandboxOpen}
                onOpenChange={setSandboxOpen}
                title={t('finance.sandbox.initiate')}
                processing={simLoading}
                onSubmit={handleSandboxInitiate}
            >
                <div className="space-y-3">
                    <div>
                        <Label>{t('finance.common.branch')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={sandboxForm.data.branch_id}
                            onChange={(e) => sandboxForm.setData('branch_id', e.target.value)}
                            required
                        >
                            {lookups.branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {isAr ? b.name_ar : b.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label>{t('finance.payments.method')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={sandboxForm.data.payment_method_id}
                            onChange={(e) => sandboxForm.setData('payment_method_id', e.target.value)}
                            required
                        >
                            {lookups.payment_methods.map((m) => (
                                <option key={m.id} value={m.id}>
                                    {isAr ? m.name_ar : m.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <Label>{t('finance.common.amount')}</Label>
                            <Input
                                type="number"
                                step="0.01"
                                min="0.01"
                                value={sandboxForm.data.amount}
                                onChange={(e) => sandboxForm.setData('amount', e.target.value)}
                                required
                            />
                        </div>
                        <div>
                            <Label>{t('finance.sandbox.scenario')}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={sandboxForm.data.scenario}
                                onChange={(e) => sandboxForm.setData('scenario', e.target.value)}
                            >
                                {lookups.sandbox_scenarios.map((sc) => (
                                    <option key={sc} value={sc}>
                                        {t(`finance.sandbox.scenarios.${sc}`)}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>
                </div>
            </FormDialog>

            {/* Allocate Payment FormDialog */}
            <FormDialog
                open={allocateTarget !== null}
                onOpenChange={(open) => !open && setAllocateTarget(null)}
                title={t('finance.payments.allocate')}
                processing={allocateForm.processing}
                isDirty={allocateForm.isDirty}
                onReset={() => allocateForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!allocateTarget) {
                        return;
                    }
                    router.post(
                        `/finance/payments/${allocateTarget.id}/allocate`,
                        {
                            allocations: [
                                {
                                    charge_id: Number(allocateForm.data.charge_id),
                                    amount: allocateForm.data.amount,
                                },
                            ],
                        },
                        {
                            preserveScroll: true,
                            onSuccess: () => {
                                allocateForm.reset();
                                setAllocateTarget(null);
                            },
                        },
                    );
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label>{t('finance.billing.charges')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={allocateForm.data.charge_id}
                            onChange={(e) => allocateForm.setData('charge_id', e.target.value)}
                            required
                        >
                            {charges.data.map((ch) => (
                                <option key={ch.id} value={ch.id}>
                                    {ch.charge_number} ({ch.balance_amount} {ch.currency_code})
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label>{t('finance.common.amount')}</Label>
                        <Input
                            type="number"
                            step="0.01"
                            min="0.01"
                            value={allocateForm.data.amount}
                            onChange={(e) => allocateForm.setData('amount', e.target.value)}
                            required
                        />
                    </div>
                </div>
            </FormDialog>

            {/* Close Cash Drawer ConfirmDialog */}
            <ConfirmDialog
                open={closeDrawerTarget !== null}
                onOpenChange={(open) => !open && setCloseDrawerTarget(null)}
                title={t('finance.payments.close_drawer_title')}
                description={t('finance.payments.close_drawer_desc')}
                destructive
                onConfirm={() => {
                    if (!closeDrawerTarget) {
                        return;
                    }
                    router.post(
                        `/finance/cash-drawers/${closeDrawerTarget.id}/close`,
                        {
                            counted_cash_total:
                                closeDrawerTarget.expected_cash_total ?? closeDrawerTarget.opening_float,
                        },
                        {
                            preserveScroll: true,
                            onFinish: () => setCloseDrawerTarget(null),
                        },
                    );
                }}
            />
        </div>
    );
}
