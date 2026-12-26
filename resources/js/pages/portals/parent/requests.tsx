import { Head, useForm } from '@inertiajs/react';
import { MessageSquare, Plus, Send } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
import { FormDialog } from '@/components/forms/form-dialog';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { ChildSwitcherBar } from './components/child-switcher-bar';
import type { ParentPortalBaseProps } from './types';
import { formatDateTime, formatShortDate, pickLocale, withChildQuery } from './types';

type RequestReply = {
    id: number;
    user_id: number;
    user_name: string;
    body: string;
    created_at: string | null;
};

type UnifiedRequestItem = {
    type: 'student_request' | 'excuse' | 'early_departure' | 'grade_appeal' | string;
    id: number;
    reference: string;
    student_id: number;
    student_name_en: string;
    student_name_ar: string;
    title_en: string;
    title_ar: string;
    description: string;
    status: string;
    priority: string;
    resolution: string | null;
    created_at: string | null;
    replies: RequestReply[];
};

type RequestTypeOption = {
    id: number;
    name_en: string;
    name_ar: string;
};

type DailyAttendanceOption = {
    id: number;
    date: string;
    status: string;
    remarks: string | null;
};

type Props = ParentPortalBaseProps & {
    requests: UnifiedRequestItem[];
    request_types: RequestTypeOption[];
    attendance_records: DailyAttendanceOption[];
};

export default function ParentRequestsPage({
    children,
    selectedChild,
    selected_child_id,
    requests,
    request_types,
    attendance_records,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [createOpen, setCreateOpen] = useState(false);
    const [replyTarget, setReplyTarget] = useState<UnifiedRequestItem | null>(null);

    const createForm = useForm({
        type: 'student_request',
        student_id: selected_child_id ? String(selected_child_id) : '',
        request_type_id: request_types[0] ? String(request_types[0].id) : '',
        description: '',
        priority: 'normal',
        attendance_record_id: attendance_records[0] ? String(attendance_records[0].id) : '',
        reason: '',
        request_date: '',
        expected_exit_time: '12:00',
    });

    const replyForm = useForm({
        body: '',
    });

    useBreadcrumbs([
        { title: t('portal.parent.title'), href: withChildQuery('/portal/parent', selected_child_id) },
        {
            title: t('portal.parent.requests_title'),
            href: withChildQuery('/portal/parent/requests', selected_child_id),
        },
    ]);

    const handleCreateSubmit = (e: FormEvent) => {
        e.preventDefault();
        createForm.post('/portal/parent/requests', {
            preserveScroll: true,
            onSuccess: () => {
                createForm.reset('description', 'reason', 'request_date');
                setCreateOpen(false);
            },
        });
    };

    const handleReplySubmit = (e: FormEvent) => {
        e.preventDefault();
        if (!replyTarget) return;
        replyForm.post(`/portal/parent/requests/${replyTarget.id}/reply`, {
            preserveScroll: true,
            onSuccess: () => {
                replyForm.reset();
                setReplyTarget(null);
            },
        });
    };

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.requests_title')} />

            <PageHeader
                title={t('portal.parent.requests_title')}
                description={t('portal.parent.requests_subtitle')}
                actions={
                    selected_child_id ? (
                        <Button
                            type="button"
                            onClick={() => {
                                createForm.setData('student_id', String(selected_child_id));
                                setCreateOpen(true);
                            }}
                        >
                            <Plus className="me-1.5 size-4" />
                            {t('portal.parent.new_request_btn')}
                        </Button>
                    ) : undefined
                }
            />

            <ChildSwitcherBar childrenList={children} selectedChild={selectedChild} />

            {requests.length === 0 ? (
                <EmptyState
                    icon={MessageSquare}
                    title={t('portal.parent.no_requests_title')}
                    description={t('portal.parent.no_requests_desc')}
                />
            ) : (
                <div className="space-y-4">
                    {requests.map((req) => (
                        <Card key={`${req.type}-${req.id}`}>
                            <CardHeader className="pb-2">
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <div className="space-y-0.5">
                                        <CardTitle className="flex flex-wrap items-center gap-2 text-base">
                                            <span>{pickLocale(isAr, req.title_en, req.title_ar)}</span>
                                            <Badge variant="outline" className="font-mono text-xs">
                                                {req.reference}
                                            </Badge>
                                        </CardTitle>
                                        <p className="text-xs text-muted-foreground">
                                            {pickLocale(isAr, req.student_name_en, req.student_name_ar)}
                                            {req.created_at ? ` • ${formatDateTime(req.created_at, locale)}` : ''}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Badge variant="secondary">{req.status}</Badge>
                                        {req.type === 'student_request' && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() => {
                                                    replyForm.reset();
                                                    setReplyTarget(req);
                                                }}
                                            >
                                                <Send className="me-1.5 size-3.5" />
                                                {t('portal.parent.reply_btn')}
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                <p className="text-sm text-muted-foreground">{req.description}</p>

                                {req.resolution && (
                                    <div className="rounded-lg border bg-muted/30 p-3 text-xs">
                                        <span className="font-semibold">{t('portal.parent.resolution_label')}: </span>
                                        {req.resolution}
                                    </div>
                                )}

                                {req.replies.length > 0 && (
                                    <div className="space-y-2 border-t pt-3">
                                        <p className="text-xs font-semibold text-muted-foreground">
                                            {t('portal.parent.replies_heading')} ({req.replies.length})
                                        </p>
                                        {req.replies.map((reply) => (
                                            <div key={reply.id} className="rounded-lg border bg-muted/20 p-2.5 text-xs">
                                                <div className="flex items-center justify-between gap-2">
                                                    <span className="font-semibold">{reply.user_name}</span>
                                                    <span className="text-muted-foreground">
                                                        {formatDateTime(reply.created_at, locale)}
                                                    </span>
                                                </div>
                                                <p className="mt-1 text-muted-foreground">{reply.body}</p>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    ))}
                </div>
            )}

            {/* New Request FormDialog */}
            <FormDialog
                open={createOpen}
                onOpenChange={setCreateOpen}
                title={t('portal.parent.new_request_btn')}
                description={t('portal.parent.new_request_desc')}
                processing={createForm.processing}
                isDirty={createForm.isDirty}
                onSubmit={handleCreateSubmit}
                onReset={() => createForm.reset()}
            >
                <div className="space-y-2">
                    <Label htmlFor="req-category">{t('portal.parent.request_category')}</Label>
                    <Select
                        value={createForm.data.type}
                        onValueChange={(val) => createForm.setData('type', val)}
                    >
                        <SelectTrigger id="req-category">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="student_request">
                                {t('portal.parent.req_type_general')}
                            </SelectItem>
                            <SelectItem value="early_departure">
                                {t('portal.parent.req_type_early_departure')}
                            </SelectItem>
                            {attendance_records.length > 0 && (
                                <SelectItem value="excuse">{t('portal.parent.req_type_excuse')}</SelectItem>
                            )}
                        </SelectContent>
                    </Select>
                    <InputError message={createForm.errors.type} />
                </div>

                {createForm.data.type === 'student_request' && (
                    <>
                        <div className="space-y-2">
                            <Label htmlFor="req-type">{t('portal.parent.request_type_label')}</Label>
                            <Select
                                value={createForm.data.request_type_id}
                                onValueChange={(val) => createForm.setData('request_type_id', val)}
                            >
                                <SelectTrigger id="req-type">
                                    <SelectValue placeholder={t('portal.parent.select_request_type')} />
                                </SelectTrigger>
                                <SelectContent>
                                    {request_types.map((rt) => (
                                        <SelectItem key={rt.id} value={String(rt.id)}>
                                            {pickLocale(isAr, rt.name_en, rt.name_ar)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={createForm.errors.request_type_id} />
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="req-priority">{t('portal.parent.priority_label')}</Label>
                            <Select
                                value={createForm.data.priority}
                                onValueChange={(val) => createForm.setData('priority', val)}
                            >
                                <SelectTrigger id="req-priority">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="low">{t('portal.parent.priority_low')}</SelectItem>
                                    <SelectItem value="normal">{t('portal.parent.priority_normal')}</SelectItem>
                                    <SelectItem value="high">{t('portal.parent.priority_high')}</SelectItem>
                                    <SelectItem value="urgent">{t('portal.parent.priority_urgent')}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="req-desc">{t('portal.parent.description_col')}</Label>
                            <Textarea
                                id="req-desc"
                                rows={4}
                                value={createForm.data.description}
                                onChange={(e) => createForm.setData('description', e.target.value)}
                            />
                            <InputError message={createForm.errors.description} />
                        </div>
                    </>
                )}

                {createForm.data.type === 'early_departure' && (
                    <>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-2">
                                <Label htmlFor="dep-date">{t('portal.parent.departure_date')}</Label>
                                <Input
                                    id="dep-date"
                                    type="date"
                                    value={createForm.data.request_date}
                                    onChange={(e) => createForm.setData('request_date', e.target.value)}
                                />
                                <InputError message={createForm.errors.request_date} />
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="dep-time">{t('portal.parent.expected_exit_time')}</Label>
                                <Input
                                    id="dep-time"
                                    type="time"
                                    value={createForm.data.expected_exit_time}
                                    onChange={(e) => createForm.setData('expected_exit_time', e.target.value)}
                                />
                                <InputError message={createForm.errors.expected_exit_time} />
                            </div>
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="dep-reason">{t('portal.parent.reason_label')}</Label>
                            <Textarea
                                id="dep-reason"
                                rows={4}
                                value={createForm.data.reason}
                                onChange={(e) => createForm.setData('reason', e.target.value)}
                            />
                            <InputError message={createForm.errors.reason} />
                        </div>
                    </>
                )}

                {createForm.data.type === 'excuse' && (
                    <>
                        <div className="space-y-2">
                            <Label htmlFor="req-excuse-record">{t('portal.parent.absence_date')}</Label>
                            <Select
                                value={createForm.data.attendance_record_id}
                                onValueChange={(val) => createForm.setData('attendance_record_id', val)}
                            >
                                <SelectTrigger id="req-excuse-record">
                                    <SelectValue placeholder={t('portal.parent.select_absence_record')} />
                                </SelectTrigger>
                                <SelectContent>
                                    {attendance_records.map((rec) => (
                                        <SelectItem key={rec.id} value={String(rec.id)}>
                                            {formatShortDate(rec.date, locale)} — {rec.status}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={createForm.errors.attendance_record_id} />
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="req-excuse-reason">{t('portal.parent.reason_label')}</Label>
                            <Textarea
                                id="req-excuse-reason"
                                rows={4}
                                value={createForm.data.reason}
                                onChange={(e) => createForm.setData('reason', e.target.value)}
                            />
                            <InputError message={createForm.errors.reason} />
                        </div>
                    </>
                )}
            </FormDialog>

            {/* Reply FormDialog */}
            <FormDialog
                open={replyTarget !== null}
                onOpenChange={(open) => {
                    if (!open) setReplyTarget(null);
                }}
                title={t('portal.parent.reply_dialog_title')}
                description={replyTarget ? replyTarget.reference : undefined}
                processing={replyForm.processing}
                isDirty={replyForm.isDirty}
                onSubmit={handleReplySubmit}
                onReset={() => replyForm.reset()}
            >
                <div className="space-y-2">
                    <Label htmlFor="reply-body">{t('portal.parent.reply_message_label')}</Label>
                    <Textarea
                        id="reply-body"
                        rows={4}
                        value={replyForm.data.body}
                        onChange={(e) => replyForm.setData('body', e.target.value)}
                    />
                    <InputError message={replyForm.errors.body} />
                </div>
            </FormDialog>
        </div>
    );
}
