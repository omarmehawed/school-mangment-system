import { Head, useForm } from '@inertiajs/react';
import { ArrowLeftRight, Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
import { FormDialog } from '@/components/forms/form-dialog';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { ChildSwitcherBar } from './components/child-switcher-bar';
import type { ParentPortalBaseProps } from './types';
import { formatDateTime, pickLocale, withChildQuery } from './types';

type ClassOption = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string | null;
};

type TransferRequestItem = {
    id: number;
    from_class_en: string;
    from_class_ar: string;
    requested_class_en: string;
    requested_class_ar: string;
    reason: string;
    status: string;
    review_note: string | null;
    reviewed_at: string | null;
    created_at: string | null;
};

type Props = ParentPortalBaseProps & {
    current_class: ClassOption | null;
    available_classes: ClassOption[];
    requests: TransferRequestItem[];
};

export default function ParentTransfersPage({
    children,
    selectedChild,
    selected_child_id,
    current_class,
    available_classes,
    requests,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [dialogOpen, setDialogOpen] = useState(false);

    const form = useForm({
        student_id: selected_child_id ? String(selected_child_id) : '',
        requested_school_class_id: '',
        reason: '',
    });

    useBreadcrumbs([
        { title: t('portal.parent.title'), href: withChildQuery('/portal/parent', selected_child_id) },
        {
            title: t('portal.parent.transfers_title'),
            href: withChildQuery('/portal/parent/transfers', selected_child_id),
        },
    ]);

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/portal/parent/transfers', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('requested_school_class_id', 'reason');
                setDialogOpen(false);
            },
        });
    };

    const statusVariant = (status: string): 'default' | 'destructive' | 'secondary' => {
        if (status === 'approved') return 'default';
        if (status === 'rejected') return 'destructive';
        return 'secondary';
    };

    const hasPending = requests.some((r) => r.status === 'pending');

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.transfers_title')} />

            <PageHeader
                title={t('portal.parent.transfers_title')}
                description={t('portal.parent.transfers_subtitle')}
                actions={
                    selected_child_id ? (
                        <Button
                            type="button"
                            onClick={() => {
                                form.setData('student_id', String(selected_child_id));
                                setDialogOpen(true);
                            }}
                            disabled={available_classes.length === 0 || hasPending}
                        >
                            <Plus className="me-1.5 size-4" />
                            {t('portal.parent.request_transfer_btn')}
                        </Button>
                    ) : undefined
                }
            />

            <ChildSwitcherBar childrenList={children} selectedChild={selectedChild} />

            {/* Current Class Card */}
            <Card>
                <CardContent className="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div>
                        <p className="text-xs text-muted-foreground">{t('portal.parent.current_class')}</p>
                        <p className="mt-0.5 text-base font-semibold">
                            {current_class ? pickLocale(isAr, current_class.name_en, current_class.name_ar) : '—'}
                        </p>
                    </div>
                    {available_classes.length === 0 && (
                        <p className="text-xs text-muted-foreground">{t('portal.parent.no_eligible_classes')}</p>
                    )}
                </CardContent>
            </Card>

            {/* Transfer Requests History */}
            <Card>
                <CardHeader className="pb-3">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <ArrowLeftRight className="size-4 text-primary" />
                        {t('portal.parent.transfer_history_section')}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    {requests.length === 0 ? (
                        <EmptyState icon={ArrowLeftRight} title={t('portal.parent.no_transfer_requests')} />
                    ) : (
                        <div className="space-y-3">
                            {requests.map((req) => (
                                <div key={req.id} className="space-y-2 rounded-lg border p-3.5">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <p className="font-semibold">
                                            {pickLocale(isAr, req.from_class_en, req.from_class_ar)} →{' '}
                                            {pickLocale(isAr, req.requested_class_en, req.requested_class_ar)}
                                        </p>
                                        <Badge variant={statusVariant(req.status)}>{req.status}</Badge>
                                    </div>
                                    <p className="text-sm text-muted-foreground">{req.reason}</p>
                                    {req.review_note && (
                                        <p className="rounded bg-muted/40 px-2.5 py-1.5 text-xs text-muted-foreground">
                                            {t('portal.parent.review_note')}: {req.review_note}
                                        </p>
                                    )}
                                    {req.created_at && (
                                        <p className="text-[11px] text-muted-foreground">
                                            {formatDateTime(req.created_at, locale)}
                                        </p>
                                    )}
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Request Class Transfer FormDialog */}
            <FormDialog
                open={dialogOpen}
                onOpenChange={setDialogOpen}
                title={t('portal.parent.request_transfer_btn')}
                description={t('portal.parent.request_transfer_desc')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={handleSubmit}
                onReset={() => form.reset()}
            >
                <div className="space-y-2">
                    <Label htmlFor="target-class">{t('portal.parent.requested_class_label')}</Label>
                    <Select
                        value={form.data.requested_school_class_id}
                        onValueChange={(val) => form.setData('requested_school_class_id', val)}
                    >
                        <SelectTrigger id="target-class">
                            <SelectValue placeholder={t('portal.parent.select_target_class')} />
                        </SelectTrigger>
                        <SelectContent>
                            {available_classes.map((cls) => (
                                <SelectItem key={cls.id} value={String(cls.id)}>
                                    {pickLocale(isAr, cls.name_en, cls.name_ar)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={form.errors.requested_school_class_id} />
                </div>

                <div className="space-y-2">
                    <Label htmlFor="transfer-reason">{t('portal.parent.reason_label')}</Label>
                    <Textarea
                        id="transfer-reason"
                        rows={4}
                        value={form.data.reason}
                        onChange={(e) => form.setData('reason', e.target.value)}
                    />
                    <InputError message={form.errors.reason} />
                </div>
            </FormDialog>
        </div>
    );
}
