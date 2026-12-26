import { Head, Link, router, useForm } from '@inertiajs/react';
import { CalendarClock, CheckCircle2, UserPlus } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type ChildRef = {
    id: number;
    student_number: string;
    first_name_en: string | null;
    last_name_en: string | null;
    first_name_ar: string | null;
    last_name_ar: string | null;
};

type GuardianSummonsItem = {
    id: number;
    summons_number: string;
    student?: ChildRef | null;
    summons_reason: string;
    instructions_to_guardian: string | null;
    scheduled_date: string;
    scheduled_time: string;
    location: string;
    summons_status: string;
    acknowledged_at: string | null;
    is_overdue: boolean;
};

type Props = {
    summons: GuardianSummonsItem[];
    rescheduleAllowed: boolean;
};

export default function GuardianSummonsPage({ summons, rescheduleAllowed }: Props) {
    const { locale, t, enumLabel, formatDate } = useLocale();
    const [rescheduling, setRescheduling] = useState<GuardianSummonsItem | null>(null);
    const rescheduleForm = useForm({ reason: '' });

    useBreadcrumbs([{ title: t('guardian.summons.title'), href: '/guardian/summons' }]);

    const childName = (c?: ChildRef | null): string => {
        if (!c) return '—';
        const ar = `${c.first_name_ar ?? ''} ${c.last_name_ar ?? ''}`.trim();
        const en = `${c.first_name_en ?? ''} ${c.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const submitReschedule = (e: FormEvent) => {
        e.preventDefault();
        if (!rescheduling) return;
        rescheduleForm.patch(`/guardian/summons/${rescheduling.id}/reschedule`, {
            onSuccess: () => {
                rescheduleForm.reset();
                setRescheduling(null);
            },
        });
    };

    return (
        <>
            <Head title={t('guardian.summons.title')} />
            <PageHeader
                title={t('guardian.summons.title')}
                description={t('guardian.summons.description')}
                actions={
                    <Button asChild size="sm">
                        <Link href="/apply">
                            <UserPlus className="me-1.5 h-4 w-4" />
                            {locale === 'ar' ? 'التقديم لشقيق / ابن جديد' : 'Apply for Another Child (Sibling)'}
                        </Link>
                    </Button>
                }
            />

            <p className="mb-4 rounded-md border bg-muted/40 p-3 text-xs text-muted-foreground">
                {t('guardian.summons.acknowledge_disclaimer')}
            </p>

            {summons.length === 0 ? (
                <Card>
                    <CardContent className="py-8 text-center text-sm text-muted-foreground">
                        {t('guardian.summons.empty')}
                    </CardContent>
                </Card>
            ) : (
                <div className="space-y-4">
                    {summons.map((item) => {
                        const canAcknowledge = item.summons_status === 'scheduled' || item.summons_status === 'sent';
                        const canReschedule =
                            rescheduleAllowed &&
                            ['scheduled', 'sent', 'acknowledged'].includes(item.summons_status);

                        return (
                            <Card key={item.id}>
                                <CardHeader className="pb-2">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <CardTitle className="flex flex-wrap items-center gap-2 text-base">
                                            <LtrText className="font-mono text-xs">{item.summons_number}</LtrText>
                                            <span>{childName(item.student)}</span>
                                        </CardTitle>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Badge variant="outline">{enumLabel('summons_status', item.summons_status)}</Badge>
                                            {item.is_overdue && <Badge variant="destructive">{t('sa.follow_ups.overdue')}</Badge>}
                                        </div>
                                    </div>
                                </CardHeader>
                                <CardContent className="space-y-3 text-sm">
                                    <p className="font-medium">{item.summons_reason}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {formatDate(item.scheduled_date)} • <LtrText>{item.scheduled_time}</LtrText> • {item.location}
                                    </p>
                                    {item.instructions_to_guardian && (
                                        <div className="rounded bg-muted/50 p-2.5 text-xs">
                                            <span className="font-medium">{t('guardian.summons.instructions')}: </span>
                                            <span>{item.instructions_to_guardian}</span>
                                        </div>
                                    )}
                                    {item.acknowledged_at && (
                                        <p className="text-xs text-muted-foreground">
                                            {t('guardian.summons.acknowledged_label')}: {formatDate(item.acknowledged_at)}
                                        </p>
                                    )}
                                    <div className="flex flex-wrap gap-2 pt-1">
                                        {canAcknowledge && (
                                            <Button
                                                size="sm"
                                                onClick={() => router.patch(`/guardian/summons/${item.id}/acknowledge`)}
                                            >
                                                <CheckCircle2 className="me-1.5 h-4 w-4" />
                                                {t('guardian.summons.acknowledge_receipt')}
                                            </Button>
                                        )}
                                        {canReschedule && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() => {
                                                    rescheduleForm.reset();
                                                    setRescheduling(item);
                                                }}
                                            >
                                                <CalendarClock className="me-1.5 h-4 w-4" />
                                                {t('guardian.summons.request_reschedule')}
                                            </Button>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>
            )}

            <FormDialog
                open={rescheduling !== null}
                onOpenChange={(open) => !open && setRescheduling(null)}
                title={t('guardian.summons.request_reschedule')}
                submitLabel={t('actions.save')}
                processing={rescheduleForm.processing}
                isDirty={rescheduleForm.isDirty}
                onSubmit={submitReschedule}
            >
                <FormField
                    id="reschedule_reason"
                    label={t('guardian.summons.reschedule_reason')}
                    required
                    error={rescheduleForm.errors.reason}
                >
                    <Input
                        id="reschedule_reason"
                        value={rescheduleForm.data.reason}
                        onChange={(e) => rescheduleForm.setData('reason', e.target.value)}
                    />
                </FormField>
            </FormDialog>
        </>
    );
}
