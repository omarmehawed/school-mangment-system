import { Head, router, useForm } from '@inertiajs/react';
import { CheckCircle2, Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type StudentOption = {
    id: number;
    student_number: string;
    first_name_en: string | null;
    last_name_en: string | null;
    first_name_ar: string | null;
    last_name_ar: string | null;
};
type UserOption = { id: number; name: string; username: string | null };
type FollowUpRow = {
    id: number;
    title: string;
    description: string | null;
    due_date: string | null;
    priority: 'low' | 'normal' | 'high' | 'urgent';
    status: 'open' | 'in_progress' | 'completed' | 'cancelled';
    is_overdue: boolean;
    completion_note: string | null;
    student?: StudentOption | null;
    assignee?: UserOption | null;
};

type Props = {
    actions: { data: FollowUpRow[]; total: number };
    students: StudentOption[];
    users: UserOption[];
    scope: string;
};

export default function FollowUpActionsPage({ actions, students, users, scope }: Props) {
    const { locale, t, formatDate, formatNumber } = useLocale();
    const createDialog = useResourceDialog<FollowUpRow>();
    const [completingItem, setCompletingItem] = useState<FollowUpRow | null>(null);

    const form = useForm({
        student_id: String(students[0]?.id ?? ''),
        title: '',
        description: '',
        assigned_to_user_id: String(users[0]?.id ?? ''),
        due_date: new Date().toISOString().slice(0, 10),
        priority: 'normal' as 'low' | 'normal' | 'high' | 'urgent',
    });

    const completeForm = useForm({
        completion_note: '',
    });

    useBreadcrumbs([
        { title: t('sa.section'), href: '/student-affairs/dashboard' },
        { title: t('navigation.sa_follow_ups'), href: '/student-affairs/follow-ups' },
    ]);

    const personName = (p?: StudentOption | null): string => {
        if (!p) return '—';
        const ar = `${p.first_name_ar ?? ''} ${p.last_name_ar ?? ''}`.trim();
        const en = `${p.first_name_en ?? ''} ${p.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const priorityLabel = (priority: FollowUpRow['priority']): string => {
        const map = {
            low: t('sa.follow_ups.priority_low'),
            normal: t('sa.follow_ups.priority_normal'),
            high: t('sa.follow_ups.priority_high'),
            urgent: t('sa.follow_ups.priority_urgent'),
        };
        return map[priority];
    };

    const statusLabel = (status: FollowUpRow['status']): string => {
        const map = {
            open: t('sa.follow_ups.status_open'),
            in_progress: t('sa.follow_ups.status_in_progress'),
            completed: t('sa.follow_ups.status_completed'),
            cancelled: t('sa.follow_ups.status_cancelled'),
        };
        return map[status];
    };

    const submitCreate = (e: FormEvent) => {
        e.preventDefault();
        form.post('/student-affairs/follow-ups', {
            onSuccess: () => {
                form.reset('title', 'description');
                createDialog.close();
            },
        });
    };

    const submitComplete = (e: FormEvent) => {
        e.preventDefault();
        if (!completingItem) return;
        completeForm.patch(`/student-affairs/follow-ups/${completingItem.id}/complete`, {
            onSuccess: () => {
                completeForm.reset();
                setCompletingItem(null);
            },
        });
    };

    return (
        <>
            <Head title={t('navigation.sa_follow_ups')} />
            <PageHeader
                title={t('navigation.sa_follow_ups')}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button
                            variant={scope === 'all' ? 'secondary' : 'outline'}
                            size="sm"
                            onClick={() => router.get('/student-affairs/follow-ups', { scope: 'all' }, { preserveState: true })}
                        >
                            {t('sa.follow_ups.scope_all')}
                        </Button>
                        <Button
                            variant={scope === 'mine' ? 'secondary' : 'outline'}
                            size="sm"
                            onClick={() => router.get('/student-affairs/follow-ups', { scope: 'mine' }, { preserveState: true })}
                        >
                            {t('sa.follow_ups.scope_mine')}
                        </Button>
                        <Button onClick={() => createDialog.openCreate()}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('sa.follow_ups.create')}
                        </Button>
                    </div>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('navigation.sa_follow_ups')} ({formatNumber(actions.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {actions.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        actions.data.map((item) => (
                            <div key={item.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <span>{item.title}</span>
                                        <Badge variant="outline">{statusLabel(item.status)}</Badge>
                                        <Badge variant="secondary">{priorityLabel(item.priority)}</Badge>
                                        {item.is_overdue && <Badge variant="destructive">{t('sa.follow_ups.overdue')}</Badge>}
                                    </div>
                                    <p className="text-xs text-muted-foreground">
                                        {personName(item.student)}
                                        {item.assignee ? ` • ${t('sa.follow_ups.assignee')}: ${item.assignee.name}` : ''}
                                        {item.due_date ? ` • ${t('sa.follow_ups.due_date')}: ${formatDate(item.due_date)}` : ''}
                                    </p>
                                    {item.completion_note && (
                                        <p className="text-xs text-muted-foreground">{item.completion_note}</p>
                                    )}
                                </div>
                                {(item.status === 'open' || item.status === 'in_progress') && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => {
                                            completeForm.reset();
                                            setCompletingItem(item);
                                        }}
                                    >
                                        <CheckCircle2 className="me-1.5 h-4 w-4" />
                                        {t('sa.follow_ups.mark_completed')}
                                    </Button>
                                )}
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={createDialog.isOpen}
                onOpenChange={(open) => !open && createDialog.close()}
                title={t('sa.follow_ups.create')}
                submitLabel={t('actions.save')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submitCreate}
                size="lg"
            >
                <div className="grid gap-3 md:grid-cols-2">
                    <FormField id="fu_student" label={t('navigation.students_directory')} required error={form.errors.student_id}>
                        <select
                            id="fu_student"
                            className="h-9 w-full rounded-md border bg-background px-2 text-sm"
                            value={form.data.student_id}
                            onChange={(e) => form.setData('student_id', e.target.value)}
                        >
                            {students.map((s) => (
                                <option key={s.id} value={s.id}>
                                    {personName(s)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField id="fu_assignee" label={t('sa.follow_ups.assignee')} error={form.errors.assigned_to_user_id}>
                        <select
                            id="fu_assignee"
                            className="h-9 w-full rounded-md border bg-background px-2 text-sm"
                            value={form.data.assigned_to_user_id}
                            onChange={(e) => form.setData('assigned_to_user_id', e.target.value)}
                        >
                            {users.map((u) => (
                                <option key={u.id} value={u.id}>
                                    {u.name}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField id="fu_title" label={t('common.title')} required error={form.errors.title}>
                        <Input id="fu_title" value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} />
                    </FormField>
                    <FormField id="fu_priority" label={t('sa.follow_ups.priority')} required error={form.errors.priority}>
                        <select
                            id="fu_priority"
                            className="h-9 w-full rounded-md border bg-background px-2 text-sm"
                            value={form.data.priority}
                            onChange={(e) => form.setData('priority', e.target.value as FollowUpRow['priority'])}
                        >
                            <option value="low">{t('sa.follow_ups.priority_low')}</option>
                            <option value="normal">{t('sa.follow_ups.priority_normal')}</option>
                            <option value="high">{t('sa.follow_ups.priority_high')}</option>
                            <option value="urgent">{t('sa.follow_ups.priority_urgent')}</option>
                        </select>
                    </FormField>
                    <FormField id="fu_due_date" label={t('sa.follow_ups.due_date')} error={form.errors.due_date}>
                        <Input
                            id="fu_due_date"
                            type="date"
                            value={form.data.due_date}
                            onChange={(e) => form.setData('due_date', e.target.value)}
                        />
                    </FormField>
                    <FormField id="fu_description" label={t('common.description')} error={form.errors.description}>
                        <Input
                            id="fu_description"
                            value={form.data.description}
                            onChange={(e) => form.setData('description', e.target.value)}
                        />
                    </FormField>
                </div>
            </FormDialog>

            <FormDialog
                open={completingItem !== null}
                onOpenChange={(open) => !open && setCompletingItem(null)}
                title={t('sa.follow_ups.mark_completed')}
                submitLabel={t('actions.save')}
                processing={completeForm.processing}
                isDirty={completeForm.isDirty}
                onSubmit={submitComplete}
            >
                <FormField
                    id="fu_completion_note"
                    label={t('sa.follow_ups.completion_note')}
                    required
                    error={completeForm.errors.completion_note}
                >
                    <Input
                        id="fu_completion_note"
                        value={completeForm.data.completion_note}
                        onChange={(e) => completeForm.setData('completion_note', e.target.value)}
                    />
                </FormField>
            </FormDialog>
        </>
    );
}
