import { Head, router, useForm } from '@inertiajs/react';
import { AlertTriangle, Calendar, CalendarClock, CheckCircle2, Clock, MapPin } from 'lucide-react';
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
import { Textarea } from '@/components/ui/textarea';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { ChildSwitcherBar } from './components/child-switcher-bar';
import type { ParentPortalBaseProps } from './types';
import { formatDateTime, formatShortDate, withChildQuery } from './types';

type SummonsItem = {
    id: number;
    summons_number: string;
    reason: string;
    priority: string;
    scheduled_date: string;
    scheduled_time: string | null;
    location: string | null;
    instructions: string | null;
    status: string;
    acknowledged_at: string | null;
    is_overdue: boolean;
    can_acknowledge: boolean;
    can_reschedule: boolean;
};

type Props = ParentPortalBaseProps & {
    summons: SummonsItem[];
    reschedule_allowed: boolean;
};

export default function ParentSummonsPage({
    children,
    selectedChild,
    selected_child_id,
    summons,
    reschedule_allowed,
}: Props) {
    const { t, locale } = useLocale();
    const [rescheduleTarget, setRescheduleTarget] = useState<SummonsItem | null>(null);
    const [acknowledgingId, setAcknowledgingId] = useState<number | null>(null);

    const rescheduleForm = useForm({
        reason: '',
    });

    useBreadcrumbs([
        { title: t('portal.parent.title'), href: withChildQuery('/portal/parent', selected_child_id) },
        {
            title: t('portal.parent.summons_title'),
            href: withChildQuery('/portal/parent/summons', selected_child_id),
        },
    ]);

    const handleAcknowledge = (item: SummonsItem) => {
        setAcknowledgingId(item.id);
        router.post(
            `/portal/parent/summons/${item.id}/acknowledge`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setAcknowledgingId(null),
            },
        );
    };

    const handleRescheduleSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (!rescheduleTarget) return;
        rescheduleForm.post(`/portal/parent/summons/${rescheduleTarget.id}/reschedule`, {
            preserveScroll: true,
            onSuccess: () => {
                rescheduleForm.reset();
                setRescheduleTarget(null);
            },
        });
    };

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.summons_title')} />

            <PageHeader
                title={t('portal.parent.summons_title')}
                description={t('portal.parent.summons_subtitle')}
            />

            <ChildSwitcherBar childrenList={children} selectedChild={selectedChild} />

            {summons.length === 0 ? (
                <EmptyState
                    icon={CalendarClock}
                    title={t('portal.parent.no_summons_title')}
                    description={t('portal.parent.no_summons_desc')}
                />
            ) : (
                <div className="space-y-4">
                    {summons.map((item) => (
                        <Card
                            key={item.id}
                            className={item.is_overdue ? 'border-rose-200 bg-rose-50/20' : undefined}
                        >
                            <CardHeader className="pb-2">
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <div className="space-y-1">
                                        <CardTitle className="flex flex-wrap items-center gap-2 text-base">
                                            <span className="font-mono">{item.summons_number}</span>
                                            <Badge variant="secondary">{item.status}</Badge>
                                            {item.is_overdue && (
                                                <Badge variant="destructive" className="gap-1">
                                                    <AlertTriangle className="size-3" />
                                                    {t('portal.parent.overdue_label')}
                                                </Badge>
                                            )}
                                        </CardTitle>
                                        <div className="flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                                            <span className="inline-flex items-center gap-1">
                                                <Calendar className="size-3.5" />
                                                {formatShortDate(item.scheduled_date, locale)}
                                            </span>
                                            {item.scheduled_time && (
                                                <span className="inline-flex items-center gap-1">
                                                    <Clock className="size-3.5" />
                                                    {item.scheduled_time}
                                                </span>
                                            )}
                                            {item.location && (
                                                <span className="inline-flex items-center gap-1">
                                                    <MapPin className="size-3.5" />
                                                    {item.location}
                                                </span>
                                            )}
                                        </div>
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2">
                                        {item.can_acknowledge && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                disabled={acknowledgingId === item.id}
                                                onClick={() => handleAcknowledge(item)}
                                            >
                                                <CheckCircle2 className="me-1.5 size-4" />
                                                {t('portal.parent.acknowledge_btn')}
                                            </Button>
                                        )}
                                        {reschedule_allowed && item.can_reschedule && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() => {
                                                    rescheduleForm.reset();
                                                    setRescheduleTarget(item);
                                                }}
                                            >
                                                {t('portal.parent.request_reschedule_btn')}
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            </CardHeader>
                            <CardContent className="space-y-2 text-sm">
                                <p>{item.reason}</p>
                                {item.instructions && (
                                    <p className="rounded-lg border bg-muted/30 p-3 text-xs text-muted-foreground">
                                        <span className="font-semibold">{t('portal.parent.instructions_label')}: </span>
                                        {item.instructions}
                                    </p>
                                )}
                                {item.acknowledged_at && (
                                    <p className="text-xs text-emerald-700">
                                        {t('portal.parent.acknowledged_at_label')}:{' '}
                                        {formatDateTime(item.acknowledged_at, locale)}
                                    </p>
                                )}
                            </CardContent>
                        </Card>
                    ))}
                </div>
            )}

            {/* Request Reschedule FormDialog */}
            <FormDialog
                open={rescheduleTarget !== null}
                onOpenChange={(open) => {
                    if (!open) setRescheduleTarget(null);
                }}
                title={t('portal.parent.request_reschedule_btn')}
                description={rescheduleTarget ? rescheduleTarget.summons_number : undefined}
                processing={rescheduleForm.processing}
                isDirty={rescheduleForm.isDirty}
                onSubmit={handleRescheduleSubmit}
                onReset={() => rescheduleForm.reset()}
            >
                <div className="space-y-2">
                    <Label htmlFor="reschedule-reason">{t('portal.parent.reason_label')}</Label>
                    <Textarea
                        id="reschedule-reason"
                        rows={4}
                        value={rescheduleForm.data.reason}
                        onChange={(e) => rescheduleForm.setData('reason', e.target.value)}
                    />
                    <InputError message={rescheduleForm.errors.reason} />
                </div>
            </FormDialog>
        </div>
    );
}
