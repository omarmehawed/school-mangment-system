import { Head, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Calendar as CalendarIcon,
    CheckCircle2,
    Clock,
    Edit,
    ListTodo,
    Plus,
    Trash2,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { EmptyState } from '@/components/feedback/empty-state';
import { FormDialog } from '@/components/forms/form-dialog';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useLocale } from '@/lib/i18n';
import { PaginationBar } from '@/components/shared/pagination-bar';
import type { CalendarEventItem, TeacherCalendarProps, TeacherTaskItem } from './types';
import { priorityBadgeClass, statusBadgeClass } from './types';

function eventSourceBadgeClass(source: CalendarEventItem['source']): string {
    switch (source) {
        case 'timetable':
            return 'border-transparent bg-blue-100 text-blue-700';
        case 'exam':
            return 'border-transparent bg-purple-100 text-purple-700';
        case 'homework':
            return 'border-transparent bg-amber-100 text-amber-800';
        default:
            return 'border-transparent bg-emerald-100 text-emerald-800';
    }
}

export default function TeacherCalendar({ filters, events, tasks, summary, options }: TeacherCalendarProps) {
    const { t, formatDate } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.nav_calendar'), href: '/teacher/calendar' },
    ]);

    const [month, setMonth] = useState(filters.month);
    const [statusFilter, setStatusFilter] = useState(filters.status ?? '');
    const [priorityFilter, setPriorityFilter] = useState(filters.priority ?? '');

    useInstantSearch('/teacher/calendar', {
        month,
        status: statusFilter || undefined,
        priority: priorityFilter || undefined,
    });

    const [dialogOpen, setDialogOpen] = useState(false);
    const [editingTask, setEditingTask] = useState<TeacherTaskItem | null>(null);
    const [deleteTarget, setDeleteTarget] = useState<TeacherTaskItem | null>(null);
    const [deleting, setDeleting] = useState(false);

    const form = useForm({
        title: '',
        description: '',
        due_date: '',
        priority: 'medium',
        status: 'pending',
        related_class_id: '',
        related_subject_id: '',
    });

    const openCreate = () => {
        setEditingTask(null);
        form.reset();
        form.setData({
            title: '',
            description: '',
            due_date: '',
            priority: 'medium',
            status: 'pending',
            related_class_id: '',
            related_subject_id: '',
        });
        setDialogOpen(true);
    };

    const openEdit = (task: TeacherTaskItem) => {
        setEditingTask(task);
        form.setData({
            title: task.title,
            description: task.description ?? '',
            due_date: task.due_date ?? '',
            priority: task.priority,
            status: task.status,
            related_class_id: task.related_class_id ? String(task.related_class_id) : '',
            related_subject_id: task.related_subject_id ? String(task.related_subject_id) : '',
        });
        setDialogOpen(true);
    };

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        const payload = {
            title: form.data.title,
            description: form.data.description || null,
            due_date: form.data.due_date || null,
            priority: form.data.priority,
            status: form.data.status,
            related_class_id: form.data.related_class_id ? Number(form.data.related_class_id) : null,
            related_subject_id: form.data.related_subject_id ? Number(form.data.related_subject_id) : null,
        };

        if (editingTask) {
            router.patch(`/teacher/tasks/${editingTask.id}`, payload, {
                preserveScroll: true,
                onSuccess: () => {
                    setDialogOpen(false);
                    setEditingTask(null);
                },
            });
        } else {
            router.post('/teacher/tasks', payload, {
                preserveScroll: true,
                onSuccess: () => {
                    setDialogOpen(false);
                    form.reset();
                },
            });
        }
    };

    const handleDelete = () => {
        if (!deleteTarget) {
            return;
        }
        setDeleting(true);
        router.delete(`/teacher/tasks/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => {
                setDeleting(false);
                setDeleteTarget(null);
            },
        });
    };

    const handlePageChange = (page: number) => {
        router.get(
            '/teacher/calendar',
            {
                month,
                status: statusFilter || undefined,
                priority: priorityFilter || undefined,
                page,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const taskPriorities = options.task_priorities ?? ['low', 'medium', 'high'];
    const taskStatuses = options.task_statuses ?? ['pending', 'in_progress', 'completed'];

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.nav_calendar')} />

            <PageHeader
                title={t('teacher_portal.calendar_title')}
                description={t('teacher_portal.calendar_desc')}
                actions={
                    <Button type="button" onClick={openCreate}>
                        <Plus className="me-1.5 size-4" />
                        {t('teacher_portal.new_task')}
                    </Button>
                }
            />

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <StatCard label={t('teacher_portal.kpi_month_events')} value={summary.upcoming_events_count} icon={CalendarIcon} />
                <StatCard label={t('teacher_portal.kpi_total_tasks')} value={summary.total_tasks} icon={ListTodo} />
                <StatCard label={t('teacher_portal.kpi_pending_tasks')} value={summary.pending_tasks + summary.in_progress_tasks} icon={Clock} />
                <StatCard label={t('teacher_portal.kpi_completed_tasks')} value={summary.completed_tasks} icon={CheckCircle2} />
                <StatCard label={t('teacher_portal.kpi_overdue_tasks')} value={summary.overdue_tasks} icon={AlertTriangle} />
            </div>

            {/* Filters */}
            <Card>
                <CardContent className="flex flex-col gap-3 pt-6 sm:flex-row sm:items-center">
                    <div className="w-full sm:w-48">
                        <Input
                            type="month"
                            value={month}
                            onChange={(e) => setMonth(e.target.value)}
                            aria-label={t('teacher_portal.filter_month')}
                        />
                    </div>
                    <Select value={statusFilter || 'all'} onValueChange={(v) => setStatusFilter(v === 'all' ? '' : v)}>
                        <SelectTrigger className="w-full sm:w-48">
                            <SelectValue placeholder={t('teacher_portal.filter_all_statuses')} />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{t('teacher_portal.filter_all_statuses')}</SelectItem>
                            {taskStatuses.map((s) => (
                                <SelectItem key={s} value={s}>
                                    {t(`teacher_portal.task_status_${s}`)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Select value={priorityFilter || 'all'} onValueChange={(v) => setPriorityFilter(v === 'all' ? '' : v)}>
                        <SelectTrigger className="w-full sm:w-48">
                            <SelectValue placeholder={t('teacher_portal.filter_all_priorities')} />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{t('teacher_portal.filter_all_priorities')}</SelectItem>
                            {taskPriorities.map((p) => (
                                <SelectItem key={p} value={p}>
                                    {t(`teacher_portal.priority_${p}`)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </CardContent>
            </Card>

            {/* Unified Calendar Events + Tasks Table */}
            <div className="grid gap-6 xl:grid-cols-3">
                <Card className="xl:col-span-1">
                    <CardHeader>
                        <CardTitle className="text-base">{t('teacher_portal.calendar_events_title')}</CardTitle>
                        <CardDescription>{t('teacher_portal.calendar_events_desc')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {events.length === 0 ? (
                            <EmptyState
                                title={t('teacher_portal.no_calendar_events')}
                                description={t('teacher_portal.no_calendar_events_desc')}
                                icon={CalendarIcon}
                            />
                        ) : (
                            <div className="max-h-[32rem] space-y-2.5 overflow-y-auto pe-1">
                                {events.slice(0, 60).map((ev) => (
                                    <div key={ev.id} className="rounded-lg border p-3">
                                        <div className="flex items-start justify-between gap-2">
                                            <p className="text-sm font-medium">{ev.title}</p>
                                            <Badge className={eventSourceBadgeClass(ev.source)}>
                                                {t(`teacher_portal.event_source_${ev.source}`)}
                                            </Badge>
                                        </div>
                                        <p className="mt-1 text-xs text-muted-foreground tabular-nums">
                                            {ev.date ? formatDate(ev.date) : '—'}
                                            {ev.start_time ? ` · ${ev.start_time.slice(0, 5)}` : ''}
                                            {ev.end_time ? ` – ${ev.end_time.slice(0, 5)}` : ''}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card className="xl:col-span-2">
                    <CardHeader>
                        <CardTitle className="text-base">{t('teacher_portal.tasks_list_title')}</CardTitle>
                        <CardDescription>{t('teacher_portal.tasks_list_desc')}</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {tasks.data.length === 0 ? (
                            <EmptyState
                                title={t('teacher_portal.tasks_empty_title')}
                                description={t('teacher_portal.tasks_empty_desc')}
                                icon={ListTodo}
                                action={
                                    <Button type="button" size="sm" onClick={openCreate}>
                                        <Plus className="me-1.5 size-4" />
                                        {t('teacher_portal.new_task')}
                                    </Button>
                                }
                            />
                        ) : (
                            <>
                                <div className="overflow-x-auto rounded-md border">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead className="text-start">{t('teacher_portal.col_title')}</TableHead>
                                                <TableHead className="text-start">{t('teacher_portal.col_due_date')}</TableHead>
                                                <TableHead className="text-start">{t('teacher_portal.col_priority')}</TableHead>
                                                <TableHead className="text-start">{t('teacher_portal.col_status')}</TableHead>
                                                <TableHead className="text-end">{t('teacher_portal.col_actions')}</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {tasks.data.map((task) => (
                                                <TableRow key={task.id}>
                                                    <TableCell>
                                                        <p className="font-medium">{task.title}</p>
                                                        {(task.related_class_name || task.related_subject_name) && (
                                                            <p className="text-xs text-muted-foreground">
                                                                {[task.related_class_name, task.related_subject_name]
                                                                    .filter(Boolean)
                                                                    .join(' · ')}
                                                            </p>
                                                        )}
                                                    </TableCell>
                                                    <TableCell className="tabular-nums text-sm">
                                                        {task.due_date ? formatDate(task.due_date) : '—'}
                                                    </TableCell>
                                                    <TableCell>
                                                        <Badge className={priorityBadgeClass(task.priority)}>
                                                            {t(`teacher_portal.priority_${task.priority}`)}
                                                        </Badge>
                                                    </TableCell>
                                                    <TableCell>
                                                        <Badge className={statusBadgeClass(task.status)}>
                                                            {t(`teacher_portal.task_status_${task.status}`)}
                                                        </Badge>
                                                    </TableCell>
                                                    <TableCell className="text-end">
                                                        <div className="flex items-center justify-end gap-1">
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="icon"
                                                                onClick={() => openEdit(task)}
                                                                aria-label={t('teacher_portal.edit_task')}
                                                            >
                                                                <Edit className="size-4" />
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="icon"
                                                                onClick={() => setDeleteTarget(task)}
                                                                aria-label={t('teacher_portal.delete_task')}
                                                            >
                                                                <Trash2 className="size-4 text-destructive" />
                                                            </Button>
                                                        </div>
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </div>

                                <PaginationBar
                                    currentPage={tasks.current_page}
                                    lastPage={tasks.last_page}
                                    total={tasks.total}
                                    onPageChange={handlePageChange}
                                />
                            </>
                        )}
                    </CardContent>
                </Card>
            </div>

            <FormDialog
                open={dialogOpen}
                onOpenChange={setDialogOpen}
                title={editingTask ? t('teacher_portal.edit_task') : t('teacher_portal.new_task')}
                description={t('teacher_portal.task_dialog_desc')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={handleSubmit}
                onReset={() => form.reset()}
            >
                <div className="space-y-4">
                    <div className="space-y-1.5">
                        <Label htmlFor="task-title">{t('teacher_portal.field_title')}</Label>
                        <Input
                            id="task-title"
                            required
                            value={form.data.title}
                            onChange={(e) => form.setData('title', e.target.value)}
                            placeholder={t('teacher_portal.task_title_placeholder')}
                        />
                    </div>
                    <div className="space-y-1.5">
                        <Label htmlFor="task-desc">{t('teacher_portal.field_description')}</Label>
                        <Textarea
                            id="task-desc"
                            rows={3}
                            value={form.data.description}
                            onChange={(e) => form.setData('description', e.target.value)}
                            placeholder={t('teacher_portal.optional_placeholder')}
                        />
                    </div>
                    <div className="grid gap-3 sm:grid-cols-3">
                        <div className="space-y-1.5">
                            <Label htmlFor="task-due">{t('teacher_portal.col_due_date')}</Label>
                            <Input
                                id="task-due"
                                type="date"
                                value={form.data.due_date}
                                onChange={(e) => form.setData('due_date', e.target.value)}
                            />
                        </div>
                        <div className="space-y-1.5">
                            <Label>{t('teacher_portal.field_priority')}</Label>
                            <Select value={form.data.priority} onValueChange={(v) => form.setData('priority', v)}>
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {taskPriorities.map((p) => (
                                        <SelectItem key={p} value={p}>
                                            {t(`teacher_portal.priority_${p}`)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="space-y-1.5">
                            <Label>{t('teacher_portal.col_status')}</Label>
                            <Select value={form.data.status} onValueChange={(v) => form.setData('status', v)}>
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {taskStatuses.map((s) => (
                                        <SelectItem key={s} value={s}>
                                            {t(`teacher_portal.task_status_${s}`)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                    <div className="grid gap-3 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label>{t('teacher_portal.field_class')}</Label>
                            <Select
                                value={form.data.related_class_id || 'none'}
                                onValueChange={(v) => form.setData('related_class_id', v === 'none' ? '' : v)}
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder={t('teacher_portal.optional_none')} />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">{t('teacher_portal.optional_none')}</SelectItem>
                                    {options.classes.map((cls) => (
                                        <SelectItem key={cls.id} value={String(cls.id)}>
                                            {cls.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="space-y-1.5">
                            <Label>{t('teacher_portal.field_subject')}</Label>
                            <Select
                                value={form.data.related_subject_id || 'none'}
                                onValueChange={(v) => form.setData('related_subject_id', v === 'none' ? '' : v)}
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder={t('teacher_portal.optional_none')} />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">{t('teacher_portal.optional_none')}</SelectItem>
                                    {options.subjects.map((sub) => (
                                        <SelectItem key={sub.id} value={String(sub.id)}>
                                            {sub.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                </div>
            </FormDialog>

            <ConfirmDialog
                open={Boolean(deleteTarget)}
                onOpenChange={(open) => !open && setDeleteTarget(null)}
                title={t('teacher_portal.delete_task_title')}
                description={t('teacher_portal.delete_task_desc')}
                destructive
                loading={deleting}
                onConfirm={handleDelete}
            />
        </div>
    );
}
