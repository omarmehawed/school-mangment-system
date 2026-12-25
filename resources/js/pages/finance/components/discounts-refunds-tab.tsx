import { router, useForm } from '@inertiajs/react';
import { Check, FileText, Plus, X } from 'lucide-react';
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
    ChargeDiscountRow,
    Paginated,
    PaymentTransactionRow,
    RefundRow,
} from '../types';
import { studentDisplayName } from '../types';

type Props = {
    chargeDiscounts: Paginated<ChargeDiscountRow>;
    refunds: Paginated<RefundRow>;
    payments: Paginated<PaymentTransactionRow>;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export function DiscountsRefundsTab({ chargeDiscounts, refunds, payments }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    const [discountOpen, setDiscountOpen] = useState(false);
    const [refundOpen, setRefundOpen] = useState(false);
    const [rejectTarget, setRejectTarget] = useState<ChargeDiscountRow | null>(null);

    const discountForm = useForm({
        code: '',
        name_en: '',
        name_ar: '',
        discount_type: 'percentage',
        value: '',
        max_amount: '',
        requires_approval: true,
    });

    const refundForm = useForm({
        payment_transaction_id: String(payments.data[0]?.id ?? ''),
        amount: '',
        reason: '',
        refund_method: 'original_gateway',
    });

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap gap-2">
                <Button size="sm" onClick={() => setDiscountOpen(true)}>
                    <Plus className="me-1.5 size-4" />
                    {t('finance.discounts.create_discount')}
                </Button>
                <Button size="sm" variant="outline" onClick={() => setRefundOpen(true)}>
                    <Plus className="me-1.5 size-4" />
                    {t('finance.refunds.request_refund')}
                </Button>
            </div>

            {/* Charge Discounts (SoD Approve / Reject) */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('finance.discounts.title')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="rounded-md border overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('finance.common.student')}</TableHead>
                                    <TableHead>{t('finance.discounts.rule')}</TableHead>
                                    <TableHead>{t('finance.common.amount')}</TableHead>
                                    <TableHead>{t('finance.common.status')}</TableHead>
                                    <TableHead className="text-end">{t('finance.common.actions')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {chargeDiscounts.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={5} className="py-6 text-center text-muted-foreground">
                                            {t('finance.common.no_records')}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    chargeDiscounts.data.map((cd) => (
                                        <TableRow key={cd.id}>
                                            <TableCell>{studentDisplayName(cd.charge?.student, isAr)}</TableCell>
                                            <TableCell>
                                                {cd.discount
                                                    ? isAr
                                                        ? cd.discount.name_ar
                                                        : cd.discount.name_en
                                                    : '—'}
                                            </TableCell>
                                            <TableCell>{cd.computed_amount}</TableCell>
                                            <TableCell>
                                                <Badge variant={cd.status === 'approved' ? 'default' : 'secondary'}>
                                                    {cd.status}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-end space-x-2">
                                                {cd.status === 'pending_approval' && (
                                                    <>
                                                        <Button
                                                            size="sm"
                                                            onClick={() =>
                                                                router.post(`/finance/charge-discounts/${cd.id}/approve`, {}, { preserveScroll: true })
                                                            }
                                                        >
                                                            <Check className="me-1 size-3.5" />
                                                            {t('finance.actions.approve')}
                                                        </Button>
                                                        <Button
                                                            size="sm"
                                                            variant="destructive"
                                                            onClick={() => setRejectTarget(cd)}
                                                        >
                                                            <X className="me-1 size-3.5" />
                                                            {t('finance.actions.reject')}
                                                        </Button>
                                                    </>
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

            {/* Refunds */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('finance.refunds.title')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="rounded-md border overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('finance.common.student')}</TableHead>
                                    <TableHead>{t('finance.common.amount')}</TableHead>
                                    <TableHead>{t('finance.refunds.reason')}</TableHead>
                                    <TableHead>{t('finance.common.status')}</TableHead>
                                    <TableHead className="text-end">{t('finance.common.actions')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {refunds.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={5} className="py-6 text-center text-muted-foreground">
                                            {t('finance.common.no_records')}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    refunds.data.map((r) => (
                                        <TableRow key={r.id}>
                                            <TableCell>
                                                {studentDisplayName(r.financial_account?.student, isAr)}
                                            </TableCell>
                                            <TableCell>
                                                {r.amount} {r.currency_code}
                                            </TableCell>
                                            <TableCell>{r.reason}</TableCell>
                                            <TableCell>
                                                <Badge variant={r.status === 'processed' ? 'default' : 'secondary'}>
                                                    {r.status}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-end space-x-2">
                                                {r.status === 'pending_approval' && (
                                                    <Button
                                                        size="sm"
                                                        onClick={() =>
                                                            router.post(`/finance/refunds/${r.id}/approve`, {}, { preserveScroll: true })
                                                        }
                                                    >
                                                        <Check className="me-1 size-3.5" />
                                                        {t('finance.actions.approve')}
                                                    </Button>
                                                )}
                                                <Button size="sm" variant="outline" asChild>
                                                    <a
                                                        href={`/finance/refunds/${r.id}/refund-note.pdf`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                    >
                                                        <FileText className="me-1 size-3.5" />
                                                        {t('finance.refunds.refund_note_pdf')}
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

            {/* Create Discount Dialog */}
            <FormDialog
                open={discountOpen}
                onOpenChange={setDiscountOpen}
                title={t('finance.discounts.create_discount')}
                processing={discountForm.processing}
                isDirty={discountForm.isDirty}
                onReset={() => discountForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    discountForm.post('/finance/discounts', {
                        preserveScroll: true,
                        onSuccess: () => {
                            discountForm.reset();
                            setDiscountOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label>{t('finance.common.code')}</Label>
                        <Input
                            value={discountForm.data.code}
                            onChange={(e) => discountForm.setData('code', e.target.value)}
                            required
                        />
                    </div>
                    <div>
                        <Label>{t('finance.common.name_en')}</Label>
                        <Input
                            value={discountForm.data.name_en}
                            onChange={(e) => discountForm.setData('name_en', e.target.value)}
                            required
                        />
                    </div>
                    <div>
                        <Label>{t('finance.common.name_ar')}</Label>
                        <Input
                            value={discountForm.data.name_ar}
                            onChange={(e) => discountForm.setData('name_ar', e.target.value)}
                            required
                        />
                    </div>
                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <Label>{t('finance.common.type')}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={discountForm.data.discount_type}
                                onChange={(e) => discountForm.setData('discount_type', e.target.value)}
                            >
                                <option value="percentage">{t('finance.discounts.percentage')}</option>
                                <option value="fixed">{t('finance.discounts.fixed')}</option>
                            </select>
                        </div>
                        <div>
                            <Label>{t('finance.discounts.value')}</Label>
                            <Input
                                type="number"
                                step="0.01"
                                min="0.01"
                                value={discountForm.data.value}
                                onChange={(e) => discountForm.setData('value', e.target.value)}
                                required
                            />
                        </div>
                    </div>
                </div>
            </FormDialog>

            {/* Request Refund Dialog */}
            <FormDialog
                open={refundOpen}
                onOpenChange={setRefundOpen}
                title={t('finance.refunds.request_refund')}
                processing={refundForm.processing}
                isDirty={refundForm.isDirty}
                onReset={() => refundForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!refundForm.data.payment_transaction_id) {
                        return;
                    }
                    refundForm.post(`/finance/payments/${refundForm.data.payment_transaction_id}/refunds`, {
                        preserveScroll: true,
                        onSuccess: () => {
                            refundForm.reset();
                            setRefundOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label>{t('finance.refunds.payment_transaction')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={refundForm.data.payment_transaction_id}
                            onChange={(e) => refundForm.setData('payment_transaction_id', e.target.value)}
                            required
                        >
                            {payments.data.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {p.reference} — {p.amount} {p.currency_code}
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
                            value={refundForm.data.amount}
                            onChange={(e) => refundForm.setData('amount', e.target.value)}
                            required
                        />
                    </div>
                    <div>
                        <Label>{t('finance.refunds.reason')}</Label>
                        <Input
                            value={refundForm.data.reason}
                            onChange={(e) => refundForm.setData('reason', e.target.value)}
                            required
                        />
                    </div>
                </div>
            </FormDialog>

            {/* Reject Discount ConfirmDialog */}
            <ConfirmDialog
                open={rejectTarget !== null}
                onOpenChange={(open) => !open && setRejectTarget(null)}
                title={t('finance.discounts.reject_title')}
                description={t('finance.discounts.reject_desc')}
                destructive
                onConfirm={() => {
                    if (!rejectTarget) {
                        return;
                    }
                    router.post(
                        `/finance/charge-discounts/${rejectTarget.id}/reject`,
                        {},
                        {
                            preserveScroll: true,
                            onFinish: () => setRejectTarget(null),
                        },
                    );
                }}
            />
        </div>
    );
}
