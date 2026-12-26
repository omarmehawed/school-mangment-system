import { Head, useForm } from '@inertiajs/react';
import { ArrowLeftRight, Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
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
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';
import type { StudentProfile } from './types';
import { formatDateTime, pickLocale } from './types';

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

type Props = {
    student: StudentProfile;
    current_class: ClassOption | null;
    available_classes: ClassOption[];
    requests: TransferRequestItem[];
};

export default function StudentTransfersPage({ current_class, available_classes, requests }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [dialogOpen, setDialogOpen] = useState(false);

    const form = useForm({
        requested_school_class_id: '',
        reason: '',
    });

    useBreadcrumbs([
        { title: t('student_portal.title'), href: '/portal/student' },
        { title: t('student_portal.transfers_title'), href: '/portal/student/transfers' },
    ]);

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/portal/student/transfers', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setDialogOpen(false);
            },
        });
    };

    const statusKey = (status: string): TranslationKey => {
        if (status === 'approved') return 'student_portal.status_approved';
        if (status === 'rejected') return 'student_portal.status_rejected';
        return 'student_portal.status_pending';
    };

    const statusVariant = (status: string): 'default' | 'destructive' | 'secondary' => {
        if (status === 'approved') return 'default';
        if (status === 'rejected') return 'destructive';
        return 'secondary';
    };

    const hasPending = requests.some((r) => r.status === 'pending');

    return (
        <div className="space-y-6">
            <Head title={t('student_portal.transfers_title')} />

            <PageHeader
                title={t('student_portal.transfers_title')}
                description={t('student_portal.transfers_subtitle')}
                actions={
                    <Button
                        type="button"
                        onClick={() => setDialogOpen(true)}
                        disabled={available_classes.length === 0 || hasPending}
                    >
                        <Plus className="me-1.5 size-4" />
                        {t('student_portal.new_transfer_request')}
                    </Button>
                }
            />

            {/* Current Class Info */}
            <Card>
                <CardContent className="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div>
                        <p className="text-xs text-muted-foreground">{t('student_portal.current_class')}</p>
                        <p className="mt-0.5 text-base font-semibold">
                            {current_class ? pickLocale(isAr, current_class.name_en, current_class.name_ar) : '—'}
                        </p>
                    </div>
                    {available_classes.length === 0 && (
                        <p className="text-xs text-muted-foreground">{t('student_portal.no_eligible_classes')}</p>
                    )}
                </CardContent>
            </Card>

            {/* Request History */}
            <Card>
                <CardHeader className="pb-3">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <ArrowLeftRight className="size-4 text-primary" />
                        {t('student_portal.request_history')}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    {requests.length === 0 ? (
                        <p className="py-8 text-center text-sm text-muted-foreground">
                            {t('student_portal.no_transfer_requests')}
                        </p>
                    ) : (
                        <div className="space-y-3">
                            {requests.map((req) => (
                                <div key={req.id} className="space-y-2 rounded-lg border p-4">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="font-medium">
                                            {pickLocale(isAr, req.from_class_en, req.from_class_ar)} →{' '}
                                            {pickLocale(isAr, req.requested_class_en, req.requested_class_ar)}
                                        </div>
                                        <Badge variant={statusVariant(req.status)}>{t(statusKey(req.status))}</Badge>
                                    </div>
                                    <p className="text-sm text-muted-foreground">{req.reason}</p>
                                    {req.review_note && (
                                        <p className="rounded-md bg-muted/50 p-2.5 text-xs text-muted-foreground">
                                            <span className="font-semibold">{t('student_portal.review_note')}:</span>{' '}
                                            {req.review_note}
                                        </p>
                                    )}
                                    {req.created_at && (
                                        <p className="text-xs text-muted-foreground">
                                            {formatDateTime(req.created_at, locale)}
                                        </p>
                                    )}
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialogOpen}
                onOpenChange={setDialogOpen}
                title={t('student_portal.transfer_dialog_title')}
                description={t('student_portal.transfer_dialog_desc')}
                submitLabel={t('student_portal.submit_request')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={handleSubmit}
                onReset={() => form.reset()}
            >
                <div className="space-y-4">
                    <div className="space-y-2">
                        <Label htmlFor="requested_school_class_id">{t('student_portal.target_class')}</Label>
                        <Select
                            value={form.data.requested_school_class_id}
                            onValueChange={(value) => form.setData('requested_school_class_id', value)}
                        >
                            <SelectTrigger id="requested_school_class_id">
                                <SelectValue placeholder={t('student_portal.select_target_class')} />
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
                        <Label htmlFor="transfer_reason">{t('student_portal.transfer_reason')}</Label>
                        <Textarea
                            id="transfer_reason"
                            rows={4}
                            value={form.data.reason}
                            onChange={(e) => form.setData('reason', e.target.value)}
                            placeholder={t('student_portal.transfer_reason_placeholder')}
                        />
                        <InputError message={form.errors.reason} />
                    </div>
                </div>
            </FormDialog>
        </div>
    );
}
